<?php
require_once __DIR__ . '/../src/Auth.php';
require_once __DIR__ . '/../src/models/UserModel.php';
require_once __DIR__ . '/../src/models/CardModel.php';
require_once __DIR__ . '/../src/models/CategoryModel.php';
require_once __DIR__ . '/../src/models/ExpenseModel.php';
require_once __DIR__ . '/../src/models/RecurringModel.php';
require_once __DIR__ . '/../src/models/BudgetModel.php';

Auth::start();

$route = $_GET['route'] ?? 'dashboard';
$method = $_SERVER['REQUEST_METHOD'];
$userModel = new UserModel();
$cardModel = new CardModel();
$catModel = new CategoryModel();
$expModel = new ExpenseModel();
$recModel = new RecurringModel();
$budgetModel = new BudgetModel();

// Simple helper to render views
function view($name, $data = []){
    extract($data);
    require __DIR__ . '/../views/layout.php';
}

// Routes
if ($route === 'setup') {
    if ($method === 'POST') {
        $name = $_POST['nome'] ?? '';
        $email = $_POST['email'] ?? '';
        $pass = $_POST['senha'] ?? '';
        if ($name && $email && $pass) {
            $userModel->create($name, $email, $pass, true);
            header('Location: /?route=login');
            exit;
        }
    }
    view('setup');
    exit;
}

if ($route === 'login') {
    if ($method === 'POST') {
        $email = $_POST['email'] ?? '';
        $pass = $_POST['senha'] ?? '';
        if (Auth::login($email, $pass)) {
            header('Location: /');
            exit;
        } else {
            $error = 'Credenciais inválidas';
            view('login', compact('error'));
            exit;
        }
    }
    view('login');
    exit;
}

if ($route === 'logout') {
    Auth::logout();
    header('Location: /?route=login');
    exit;
}

// Protect everything else
Auth::requireAuth();
$uid = Auth::userId();

if ($route === 'dashboard') {
    // simple metrics
    $start = date('Y-m-01');
    $end = date('Y-m-t');
    $totals = $expModel->all($uid, ['start' => $start, 'end' => $end]);
    $cards = $cardModel->all($uid);
    $cats = $catModel->all($uid);
    // budgets and alerts
    $year = date('Y'); $month = date('m');
    $spentByCat = $expModel->sumByCategory($uid, $year, $month);
    $budgets = $budgetModel->getMonthlyForUser($uid, $year, $month);
    $alerts = [];
    foreach ($budgets as $cid => $b) {
        $spent = $spentByCat[$cid] ?? 0;
        if ($spent >= $b['valor']) $alerts[] = ['categoria_id'=>$cid,'spent'=>$spent,'limit'=>$b['valor']];
    }
    // totals amounts
    $totalAmount = 0; foreach($totals as $t) $totalAmount += $t['valor'];
    // previous month comparison
    $prevStart = date('Y-m-01', strtotime('-1 month'));
    $prevEnd = date('Y-m-t', strtotime('-1 month'));
    $prevRows = $expModel->all($uid, ['start'=>$prevStart,'end'=>$prevEnd]);
    $prevAmount = 0; foreach($prevRows as $r) $prevAmount += $r['valor'];
    view('dashboard', compact('totals','cards','cats','alerts','spentByCat','budgets','totalAmount','prevAmount'));
    exit;
}

// Admin: users management
if ($route === 'users') {
    if (!Auth::isAdmin()) { header('Location: /'); exit; }
    if ($method === 'POST' && !empty($_POST['toggle_id'])) {
        $target = (int)$_POST['toggle_id'];
        $u = $userModel->findById($target);
        if ($u) $userModel->setAdmin($target, !$u['is_admin']);
        header('Location: /?route=users'); exit;
    }
    $users = $userModel->all();
    view('users', compact('users'));
    exit;
}

// Budgets per category
if ($route === 'budgets') {
    if ($method === 'POST') {
        $year = (int)$_POST['ano']; $month = (int)$_POST['mes']; $categoria_id = (int)$_POST['categoria_id']; $valor = floatval($_POST['valor']);
        $budgetModel->set(['usuario_id'=>$uid,'categoria_id'=>$categoria_id,'ano'=>$year,'mes'=>$month,'valor'=>$valor]);
        header('Location: /?route=budgets'); exit;
    }
    $cats = $catModel->all($uid);
    $year = date('Y'); $month = date('m');
    $current = $budgetModel->getMonthlyForUser($uid, $year, $month);
    view('budgets', compact('cats','current','year','month'));
    exit;
}

if ($route === 'cards') {
    if ($method === 'POST') {
        if (!empty($_POST['id'])) {
            $cardModel->update($_POST['id'], $uid, [
                'nome'=>$_POST['nome'],'bandeira'=>$_POST['bandeira'],'limite'=>$_POST['limite'],'dia_fechamento'=>$_POST['dia_fechamento'],'dia_vencimento'=>$_POST['dia_vencimento']
            ]);
        } else {
            $cardModel->create(['usuario_id'=>$uid,'nome'=>$_POST['nome'],'bandeira'=>$_POST['bandeira'],'limite'=>$_POST['limite'],'dia_fechamento'=>$_POST['dia_fechamento'],'dia_vencimento'=>$_POST['dia_vencimento']]);
        }
        header('Location: /?route=cards'); exit;
    }
    if (isset($_GET['delete'])) {
        $cardModel->delete((int)$_GET['delete'], $uid);
        header('Location: /?route=cards'); exit;
    }
    $cards = $cardModel->all($uid);
    view('cards', compact('cards'));
    exit;
}

if ($route === 'categories') {
    if ($method === 'POST') {
        if (!empty($_POST['id'])) {
            $catModel->update($_POST['id'], $uid, ['nome'=>$_POST['nome'],'cor'=>$_POST['cor'],'descricao'=>$_POST['descricao']]);
        } else {
            $catModel->create(['usuario_id'=>$uid,'nome'=>$_POST['nome'],'cor'=>$_POST['cor'],'descricao'=>$_POST['descricao']]);
        }
        header('Location: /?route=categories'); exit;
    }
    if (isset($_GET['delete'])) {
        $catModel->delete((int)$_GET['delete'], $uid);
        header('Location: /?route=categories'); exit;
    }
    $cats = $catModel->all($uid);
    view('categories', compact('cats'));
    exit;
}

if ($route === 'expenses') {
    if ($method === 'POST') {
        $data = [
            'usuario_id'=>$uid,
            'descricao'=>$_POST['descricao'],
            'valor'=>$_POST['valor'],
            'data'=>$_POST['data'],
            'categoria_id'=>$_POST['categoria_id']?:null,
            'cartao_id'=>$_POST['cartao_id']?:null,
            'observacao'=>$_POST['observacao']?:null,
            'pago'=>isset($_POST['pago'])?1:0,
            'recorrente_id'=>null
        ];
        if (!empty($_POST['recorrente']) && $_POST['recorrente']=='1') {
            // create recurring and generate next 12 months
            $meses = 12;
            $rid = $recModel->create(['usuario_id'=>$uid,'descricao'=>$data['descricao'],'valor'=>$data['valor'],'dia'=>date('d', strtotime($data['data'])),'categoria_id'=>$data['categoria_id'],'cartao_id'=>$data['cartao_id'],'observacao'=>$data['observacao'],'meses'=>$meses]);
            $data['recorrente_id'] = $rid;
            // generate occurrences
            $date = new DateTime($data['data']);
            for ($i=0;$i<$meses;$i++){
                $d = clone $date;
                $d->modify("+$i months");
                $data['data'] = $d->format('Y-m-d');
                $expModel->create($data);
            }
        } else {
            $expModel->create($data);
        }
        header('Location: /?route=expenses'); exit;
    }
    if (isset($_GET['delete'])) {
        $expModel->delete((int)$_GET['delete'], $uid);
        header('Location: /?route=expenses'); exit;
    }
    if (isset($_GET['toggle_paid'])) {
        $expModel->togglePaid((int)$_GET['toggle_paid'], $uid);
        header('Location: /?route=expenses'); exit;
    }
    // filters
    $filters = [];
    if (!empty($_GET['start'])) $filters['start'] = $_GET['start'];
    if (!empty($_GET['end'])) $filters['end'] = $_GET['end'];
    if (!empty($_GET['categoria_id'])) $filters['categoria_id'] = $_GET['categoria_id'];
    if (!empty($_GET['cartao_id'])) $filters['cartao_id'] = $_GET['cartao_id'];

    $expenses = $expModel->all($uid, $filters);
    $cards = $cardModel->all($uid);
    $cats = $catModel->all($uid);
    view('expenses', compact('expenses','cards','cats'));
    exit;
}

if ($route === 'search') {
    $q = $_GET['q'] ?? '';
    $results = [];
    if ($q) $results = $expModel->search($uid, $q);
    view('search', compact('results','q'));
    exit;
}

if ($route === 'recurring_delete') {
    // delete full series
    $rid = (int)($_GET['rid'] ?? 0);
    if ($rid) {
        $recModel->deleteSeries($rid, $uid);
    }
    header('Location: /?route=expenses'); exit;
}

if ($route === 'recurring_edit') {
    // edit series: expects POST with rid and scope (all)
    if ($method === 'POST') {
        $rid = (int)($_POST['rid'] ?? 0);
        $scope = $_POST['scope'] ?? 'all';
        if ($rid && $scope === 'all') {
            $recModel->updateSeries($rid, $uid, ['descricao'=>$_POST['descricao'],'valor'=>$_POST['valor'],'dia'=>$_POST['dia'],'categoria_id'=>$_POST['categoria_id'],'cartao_id'=>$_POST['cartao_id'],'observacao'=>$_POST['observacao'],'meses'=>$_POST['meses']]);
            // update future despesas
            $stmt = Database::getInstance()->prepare('UPDATE despesas SET descricao=:descricao, valor=:valor, categoria_id=:categoria_id, cartao_id=:cartao_id, observacao=:observacao WHERE recorrente_id = :rid AND usuario_id = :uid AND data >= :date');
            $stmt->execute(['descricao'=>$_POST['descricao'],'valor'=>$_POST['valor'],'categoria_id'=>$_POST['categoria_id'],'cartao_id'=>$_POST['cartao_id'],'observacao'=>$_POST['observacao'],'rid'=>$rid,'uid'=>$uid,'date'=>$_POST['from_date']]);
        }
    }
    header('Location: /?route=expenses'); exit;
}

if ($route === 'report_print') {
    // printable report for current month
    $start = date('Y-m-01'); $end = date('Y-m-t');
    $rows = $expModel->all($uid, ['start'=>$start,'end'=>$end]);
    $title = 'Relatório de Despesas - '.date('m/Y');
    include __DIR__ . '/../views/print_report.php';
    exit;
}

if ($route === 'import_csv') {
    if ($method === 'POST' && isset($_FILES['csv'])) {
        $tmp = $_FILES['csv']['tmp_name'];
        if (($handle = fopen($tmp, 'r')) !== false) {
            $header = fgetcsv($handle, 1000, ',');
            while (($row = fgetcsv($handle, 1000, ',')) !== false) {
                $data = array_combine($header, $row);
                // expected columns: descricao,valor,data,categoria,cartao,observacao,pago
                $catId = null; $cardId = null;
                if (!empty($data['categoria'])) {
                    // find category by name
                    $stmt = Database::getInstance()->prepare('SELECT id FROM categorias WHERE usuario_id = :uid AND nome = :nome LIMIT 1');
                    $stmt->execute(['uid'=>$uid,'nome'=>$data['categoria']]);
                    $r = $stmt->fetch(); if ($r) $catId = $r['id'];
                }
                if (!empty($data['cartao'])) {
                    $stmt = Database::getInstance()->prepare('SELECT id FROM cartoes WHERE usuario_id = :uid AND nome = :nome LIMIT 1');
                    $stmt->execute(['uid'=>$uid,'nome'=>$data['cartao']]);
                    $r = $stmt->fetch(); if ($r) $cardId = $r['id'];
                }
                $expModel->create(['usuario_id'=>$uid,'descricao'=>$data['descricao'],'valor'=>floatval(str_replace(',','.',$data['valor'])),'data'=>$data['data'],'categoria_id'=>$catId,'cartao_id'=>$cardId,'observacao'=>$data['observacao'],'pago'=>(!empty($data['pago'])?1:0),'recorrente_id'=>null]);
            }
            fclose($handle);
        }
        header('Location: /?route=expenses'); exit;
    }
    view('import'); exit;
}

if ($route === 'export_csv') {
    // simple export of current month
    $start = date('Y-m-01'); $end = date('Y-m-t');
    $rows = $expModel->all($uid, ['start'=>$start,'end'=>$end]);
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="despesas_export.csv"');
    $out = fopen('php://output','w');
    fputcsv($out,['descricao','valor','data','categoria','cartao','observacao','pago']);
    foreach ($rows as $r) {
        fputcsv($out, [$r['descricao'], $r['valor'], $r['data'], $r['categoria_id'], $r['cartao_id'], $r['observacao'], $r['pago']]);
    }
    fclose($out); exit;
}

// default
view('dashboard');
