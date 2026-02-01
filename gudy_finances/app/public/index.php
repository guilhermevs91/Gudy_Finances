<?php
/**
 * Front Controller - index.php
 * Ponto de entrada da aplicação
 * 
 * Requisitos:
 * - PHP 7.4+
 * - PostgreSQL 12+
 * - Extensão PDO para PostgreSQL
 */

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Inicialização
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../src/Auth.php';

// Modelos
require_once __DIR__ . '/../src/models/UserModel.php';
require_once __DIR__ . '/../src/models/CardModel.php';
require_once __DIR__ . '/../src/models/CardInvoiceModel.php';
require_once __DIR__ . '/../src/models/CategoryModel.php';
require_once __DIR__ . '/../src/models/ExpenseModel.php';
require_once __DIR__ . '/../src/models/RecurringModel.php';
require_once __DIR__ . '/../src/models/BudgetModel.php';
require_once __DIR__ . '/../src/models/ReceiveModel.php';
require_once __DIR__ . '/../src/models/ReceiveRecurringModel.php';

// Iniciar sessão
Auth::start();

// Variáveis globais
$route = $_GET['route'] ?? 'dashboard';
$method = $_SERVER['REQUEST_METHOD'];

// Instanciar modelos
$userModel = new UserModel();
$cardModel = new CardModel();
$cardInvoiceModel = new CardInvoiceModel();
$catModel = new CategoryModel();
$expModel = new ExpenseModel();
$recModel = new RecurringModel();
$budgetModel = new BudgetModel();
$receiveModel = new ReceiveModel();
$receiveRecModel = new ReceiveRecurringModel();
$catReceiveModel = new CategoryModel(); // Reutilizar para receitas

/**
 * Helper para renderizar views
 */
function view($name, $data = [])
{
    extract($data);
    $name = basename($name); // Segurança
    require __DIR__ . '/../views/layout.php';
}

/**
 * Helper para redirect
 */
function redirect($url)
{
    header('Location: ' . $url);
    exit;
}

/**
 * Helper para validar CSRF (simplificado)
 */
function csrf_token()
{
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Helper para validar token CSRF
 */
function verify_csrf()
{
    return !empty($_POST['csrf_token']) && 
           $_POST['csrf_token'] === ($_SESSION['csrf_token'] ?? '');
}

// ============================================================================
// ROTAS PÚBLICAS (sem autenticação)
// ============================================================================

if ($route === 'setup') {
    // Página inicial de setup
    if ($method === 'POST' && verify_csrf()) {
        $name = trim($_POST['nome'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $pass = $_POST['senha'] ?? '';
        $passConfirm = $_POST['senha_confirmacao'] ?? '';

        if ($name && $email && $pass && $pass === $passConfirm && strlen($pass) >= 6) {
            // Verificar se usuário já existe
            if ($userModel->findByEmail($email)) {
                $error = 'Email já cadastrado';
            } else {
                $userModel->create($name, $email, $pass, true);
                $_SESSION['success'] = 'Usuário criado com sucesso! Faça login.';
                redirect('/?route=login');
            }
        } else {
            $error = 'Dados inválidos. Senha deve ter pelo menos 6 caracteres.';
        }
    }
    view('setup', ['csrf' => csrf_token(), 'error' => $error ?? null]);
    exit;
}

if ($route === 'login') {
    if ($method === 'POST' && verify_csrf()) {
        $email = trim($_POST['email'] ?? '');
        $pass = $_POST['senha'] ?? '';

        if (Auth::login($email, $pass)) {
            redirect('/?route=dashboard');
        } else {
            $error = 'Credenciais inválidas';
        }
    }
    $success = $_SESSION['success'] ?? null;
    unset($_SESSION['success']);
    view('login', ['csrf' => csrf_token(), 'error' => $error ?? null, 'success' => $success]);
    exit;
}

if ($route === 'logout') {
    Auth::logout();
    redirect('/?route=login');
}

// ============================================================================
// ROTAS PROTEGIDAS (requer autenticação)
// ============================================================================

Auth::requireAuth();
$userId = Auth::userId();

if ($route === 'dashboard') {
    // Mês de referência (pode vir da querystring ou da última seleção salva em sessão)
    $monthParam = $_GET['month'] ?? null;

    if ($monthParam && preg_match('/^\d{4}-\d{2}$/', $monthParam)) {
        // Sempre que o usuário escolher um mês, guardar na sessão
        $_SESSION['dashboard_month'] = $monthParam;
        $refDate = DateTime::createFromFormat('Y-m-d', $monthParam . '-01') ?: new DateTime();
    } else {
        // Sem parâmetro explícito: tentar usar o último mês escolhido
        $storedMonth = $_SESSION['dashboard_month'] ?? null;
        if ($storedMonth && preg_match('/^\d{4}-\d{2}$/', $storedMonth)) {
            $refDate = DateTime::createFromFormat('Y-m-d', $storedMonth . '-01') ?: new DateTime();
        } else {
            // Fallback: mês atual
            $refDate = new DateTime();
        }
    }

    $start = $refDate->format('Y-m-01');
    $end = $refDate->format('Y-m-t');
    
    // Despesas (lista detalhada ainda usa data da despesa para o grid/últimas despesas)
    $expenses = $expModel->all($userId, ['start' => $start, 'end' => $end]);
    // Para o total do mês na dashboard, usar regra especial:
    // - Sem cartão: mês da data
    // - Com cartão + fatura: mês do vencimento
    $totalAmount = $expModel->getTotalForDashboard($userId, (int)$refDate->format('Y'), (int)$refDate->format('m'));
    
    // Receitas
    $receives = $receiveModel->all($userId, ['start' => $start, 'end' => $end]);
    $totalReceives = array_reduce($receives, fn($carry, $item) => $carry + $item['valor'], 0);
    $receivedAmount = array_reduce(array_filter($receives, fn($r) => $r['recebido']), fn($carry, $item) => $carry + $item['valor'], 0);
    $pendingAmount = array_reduce(array_filter($receives, fn($r) => !$r['recebido']), fn($carry, $item) => $carry + $item['valor'], 0);
    
    $cards = $cardModel->all($userId);
    $categories = $catModel->all($userId);
    
    // Gastos por categoria (mesma regra do total: cartão conta no mês do vencimento)
    $spentByCategory = $expModel->sumByCategoryForDashboard($userId, (int)$refDate->format('Y'), (int)$refDate->format('m'));

    // Projeção de gastos por mês (Cartões x Outros):
    // - Últimos 3 meses (apenas se tiverem lançamento)
    // - Mês atual
    // - Próximos 6 meses (baseado apenas nos lançamentos já existentes)
    // Cada mês também carrega o total de orçamento definido para permitir medir consumo.
    $projectionMonths = [];

    // Últimos 3 meses com dados
    for ($i = 3; $i >= 1; $i--) {
        $m = (clone $refDate)->modify("-{$i} month");
        $yInt = (int)$m->format('Y');
        $mInt = (int)$m->format('m');
        $totals = $expModel->getTotalsByTypeForDashboard($userId, $yInt, $mInt);

        // Orçamento total desse mês (soma de todos os orçamentos por categoria)
        $monthBudgets = $budgetModel->getMonthlyForUser($userId, $yInt, $mInt);
        $budgetTotal = 0;
        foreach ($monthBudgets as $b) {
            $budgetTotal += (float)$b['valor'];
        }

        if ($totals['cards'] > 0 || $totals['others'] > 0) {
            $item = [
                'label' => $m->format('m/Y'),
                'year' => $yInt,
                'month' => $mInt,
                'cards' => $totals['cards'],
                'others' => $totals['others'],
                'budget_total' => $budgetTotal,
                'is_future' => false,
            ];
            $projectionMonths[] = $item;
        }
    }

    // Mês atual (sempre aparece)
    $currYear = (int)$refDate->format('Y');
    $currMonth = (int)$refDate->format('m');
    $currTotals = $expModel->getTotalsByTypeForDashboard($userId, $currYear, $currMonth);
    $currMonthBudgets = $budgetModel->getMonthlyForUser($userId, $currYear, $currMonth);
    $currBudgetTotal = 0;
    foreach ($currMonthBudgets as $b) {
        $currBudgetTotal += (float)$b['valor'];
    }
    $currentItem = [
        'label' => $refDate->format('m/Y'),
        'year' => $currYear,
        'month' => $currMonth,
        'cards' => $currTotals['cards'],
        'others' => $currTotals['others'],
        'budget_total' => $currBudgetTotal,
        'is_future' => false,
    ];
    $projectionMonths[] = $currentItem;

    // Próximos 6 meses (lançamentos já existentes)
    for ($i = 1; $i <= 6; $i++) {
        $m = (clone $refDate)->modify("+{$i} month");
        $yInt = (int)$m->format('Y');
        $mInt = (int)$m->format('m');

        // Totais reais já lançados para esses meses futuros
        $futureTotals = $expModel->getTotalsByTypeForDashboard($userId, $yInt, $mInt);

        // Orçamento já planejado para esse mês futuro (se existir)
        $futureBudgets = $budgetModel->getMonthlyForUser($userId, $yInt, $mInt);
        $futureBudgetTotal = 0;
        foreach ($futureBudgets as $b) {
            $futureBudgetTotal += (float)$b['valor'];
        }

        $projectionMonths[] = [
            'label' => $m->format('m/Y'),
            'year' => $yInt,
            'month' => $mInt,
            'cards' => $futureTotals['cards'],
            'others' => $futureTotals['others'],
            'budget_total' => $futureBudgetTotal,
            'is_future' => true,
        ];
    }
    
    // Orçamentos
    $budgets = $budgetModel->getMonthlyForUser($userId, $refDate->format('Y'), $refDate->format('m'));
    $budgetAlerts = $budgetModel->getAlerts($userId, $refDate->format('Y'), $refDate->format('m'));
    
    // Comparação com mês anterior (usar clone para não modificar $refDate)
    $prevNow = (clone $refDate)->modify('-1 month');
    $prevAmount = $expModel->getTotalForDashboard($userId, (int)$prevNow->format('Y'), (int)$prevNow->format('m'));

    // Saldo do mês anterior (Recebido - Gastos) para possível carry-over positivo
    $prevStart = $prevNow->format('Y-m-01');
    $prevEnd = $prevNow->format('Y-m-t');
    $prevReceives = $receiveModel->all($userId, ['start' => $prevStart, 'end' => $prevEnd]);
    $prevReceivedAmount = array_reduce(
        array_filter($prevReceives, fn($r) => $r['recebido']),
        fn($carry, $item) => $carry + $item['valor'],
        0
    );
    $prevNet = $prevReceivedAmount - $prevAmount;
    $carryOverBalance = $prevNet > 0 ? $prevNet : 0;

    // Valor atual do mês selecionado para preencher o input month na view
    $selectedMonth = $refDate->format('Y-m');
    
    $csrf = csrf_token();
    
    view('dashboard', compact(
        'expenses', 'totalAmount', 'receives', 'totalReceives', 'receivedAmount', 'pendingAmount',
        'cards', 'categories',
        'spentByCategory', 'budgets', 'budgetAlerts',
        'prevAmount', 'carryOverBalance', 'projectionMonths', 'csrf', 'selectedMonth'
    ));
    exit;
}

if ($route === 'cards') {
    if ($method === 'POST' && verify_csrf()) {
        // Deletar cartão
        if (isset($_POST['delete'])) {
            $deleted = $cardModel->delete((int)$_POST['delete'], $userId);
            if (!$deleted) {
                $_SESSION['error'] = 'Não foi possível apagar o cartão.';
            }
            redirect('/?route=cards');
        }
        
        // Validar campo final
        $final = $_POST['final'] ?? '';
        if ($final && !preg_match('/^\d{4}$/', $final)) {
            $_SESSION['error'] = 'O campo Final deve conter exatamente 4 dígitos.';
            redirect('/?route=cards');
        }
        
        // Atualizar cartão
        if (!empty($_POST['id'])) {
            $cartaoAdicionalId = null;
            if (!empty($_POST['cartao_adicional_id'])) {
                $cartaoAdicionalId = intval($_POST['cartao_adicional_id']);
                // Validar que o cartão adicional pertence ao usuário
                $validCard = $cardModel->findById($cartaoAdicionalId, $userId);
                if (!$validCard) {
                    $cartaoAdicionalId = null;
                }
            }
            
            $cardModel->update($_POST['id'], $userId, [
                'nome' => $_POST['nome'],
                'final' => $final,
                'bandeira' => $_POST['bandeira'] ?? '',
                'limite' => floatval($_POST['limite'] ?? 0),
                'dia_fechamento' => intval($_POST['dia_fechamento'] ?? 0) ?: null,
                'dia_vencimento' => intval($_POST['dia_vencimento'] ?? 0) ?: null,
                'cartao_adicional_id' => $cartaoAdicionalId
            ]);
        } else {
            // Criar novo cartão
            if (isset($_POST['nome']) && trim($_POST['nome']) !== '') {
                $cartaoAdicionalId = null;
                if (!empty($_POST['cartao_adicional_id'])) {
                    $cartaoAdicionalId = intval($_POST['cartao_adicional_id']);
                    // Validar que o cartão adicional pertence ao usuário
                    $validCard = $cardModel->findById($cartaoAdicionalId, $userId);
                    if (!$validCard) {
                        $cartaoAdicionalId = null;
                    }
                }
                
                $cardModel->create([
                    'usuario_id' => $userId,
                    'nome' => $_POST['nome'],
                    'final' => $final,
                    'bandeira' => $_POST['bandeira'] ?? '',
                    'limite' => floatval($_POST['limite'] ?? 0),
                    'dia_fechamento' => intval($_POST['dia_fechamento'] ?? 0) ?: null,
                    'dia_vencimento' => intval($_POST['dia_vencimento'] ?? 0) ?: null,
                    'cartao_adicional_id' => $cartaoAdicionalId
                ]);
            }
        }
        redirect('/?route=cards');
    }

    $cards = $cardModel->all($userId);
    $csrf = csrf_token();
    view('cards', compact('cards', 'csrf'));
    exit;
}

if ($route === 'categories') {
    // Filtro de período
    $year = isset($_GET['year']) ? (int)$_GET['year'] : date('Y');
    $month = isset($_GET['month']) ? (int)$_GET['month'] : date('n');
    
    // Processar delete PRIMEIRO (antes de verificar outros campos POST)
    if (isset($_POST['delete']) && verify_csrf()) {
        $catModel->delete((int)$_POST['delete'], $userId);
        redirect('/?route=categories&year=' . $year . '&month=' . $month);
    }
    
    if ($method === 'POST' && verify_csrf()) {
        if (!empty($_POST['id'])) {
            // Atualizar categoria existente
            // Verificar se já existe outra categoria com o mesmo nome
            if ($catModel->existsByName($userId, $_POST['nome'], $_POST['id'])) {
                $_SESSION['error'] = 'Já existe uma categoria com este nome!';
                redirect('/?route=categories&year=' . $year . '&month=' . $month);
            }
            
            $catModel->update($_POST['id'], $userId, [
                'nome' => $_POST['nome'],
                'cor' => $_POST['cor'] ?? '',
                'descricao' => $_POST['descricao'] ?? '',
                'tipo' => $_POST['tipo'] ?? 'Despesas'
            ]);
            $categoryId = $_POST['id'];
        } else {
            // Criar nova categoria
            // Verificar se já existe uma categoria com o mesmo nome
            if ($catModel->existsByName($userId, $_POST['nome'])) {
                $_SESSION['error'] = 'Já existe uma categoria com este nome!';
                redirect('/?route=categories&year=' . $year . '&month=' . $month);
            }
            
            $categoryId = $catModel->create([
                'usuario_id' => $userId,
                'nome' => $_POST['nome'],
                'cor' => $_POST['cor'] ?? '',
                'descricao' => $_POST['descricao'] ?? '',
                'tipo' => $_POST['tipo'] ?? 'Despesas'
            ]);
        }
        
        // Se forneceu valor de orçamento, criar/atualizar orçamento
        if (!empty($_POST['orcamento_valor']) && $categoryId) {
            $ano = (int)($_POST['orcamento_ano'] ?? date('Y'));
            $mes = (int)($_POST['orcamento_mes'] ?? date('n'));
            $valor = (float)$_POST['orcamento_valor'];
            
            // Verificar se deve aplicar para múltiplos meses
            if (!empty($_POST['projetar_meses']) && !empty($_POST['num_meses'])) {
                $numMeses = (int)$_POST['num_meses'];
                $budgetModel->setMultipleMonths([
                    'usuario_id' => $userId,
                    'categoria_id' => $categoryId,
                    'ano' => $ano,
                    'mes' => $mes,
                    'valor' => $valor
                ], $numMeses);
            } else {
                // Usar método set() que faz INSERT ... ON CONFLICT UPDATE
                $budgetModel->set([
                    'usuario_id' => $userId,
                    'categoria_id' => $categoryId,
                    'ano' => $ano,
                    'mes' => $mes,
                    'valor' => $valor
                ]);
            }
        }
        
        redirect('/?route=categories&year=' . $year . '&month=' . $month);
    }

    // Filtro de tipo
    $tipo = isset($_GET['tipo']) && !empty($_GET['tipo']) ? $_GET['tipo'] : null;

    $categories = $catModel->all($userId);
    
    // Filtrar categorias por tipo se selecionado
    if ($tipo) {
        $categories = array_filter($categories, fn($cat) => $cat['tipo'] === $tipo);
    }
    
    // Buscar orçamentos do período selecionado
    $budgets = $budgetModel->getMonthlyForUser($userId, $year, $month);
    $csrf = csrf_token();
    view('categories', compact('categories', 'budgets', 'year', 'month', 'csrf'));
    exit;
}

if ($route === 'expenses') {
    // AÇÕES EM LOTE
    if (!empty($_POST['bulk_action']) && !empty($_POST['bulk_ids']) && verify_csrf()) {
        $ids = array_filter(array_map('intval', explode(',', $_POST['bulk_ids'] ?? '')));
        if ($ids) {
            if ($_POST['bulk_action'] === 'delete') {
                foreach ($ids as $expenseId) {
                    $expense = $expModel->getById($expenseId, $userId);
                    if (!$expense) continue;

                    if ($expense['cartao_id'] && !$expense['pago']) {
                        $cardModel->releaseLimit($expense['cartao_id'], $userId, $expense['valor']);
                    }

                    $expModel->deleteWithRecurring($expenseId, $userId, false);
                }
            } elseif ($_POST['bulk_action'] === 'mark_paid') {
                foreach ($ids as $expenseId) {
                    $expense = $expModel->getById($expenseId, $userId);
                    if (!$expense || $expense['pago']) continue;

                    if ($expense['cartao_id']) {
                        $cardModel->releaseLimit($expense['cartao_id'], $userId, $expense['valor']);
                    }
                    $expModel->setPaidStatus($expenseId, $userId, 1);
                }
            } elseif ($_POST['bulk_action'] === 'edit_category' && !empty($_POST['bulk_category_id'])) {
                $newCategoryId = (int)$_POST['bulk_category_id'];
                foreach ($ids as $expenseId) {
                    $expModel->update($expenseId, $userId, ['categoria_id' => $newCategoryId]);
                }
            }
        }
        redirect('/?route=expenses');
    }

    if (isset($_POST['delete']) && verify_csrf()) {
        $expenseId = intval($_POST['delete']);
        $expense = $expModel->getById($expenseId, $userId);
        
        if ($expense && $expense['recorrente_id'] && empty($_POST['delete_confirmed'])) {
            // Despesa recorrente - mostrar modal de confirmação
            $_SESSION['delete_pending'] = [
                'id' => $expenseId,
                'recorrente_id' => $expense['recorrente_id']
            ];
            redirect('/?route=expenses&delete_confirm=true');
        } else {
            // Liberar limite do cartão se despesa foi deletada
            if ($expense && $expense['cartao_id'] && !$expense['pago']) {
                $cardModel->releaseLimit($expense['cartao_id'], $userId, $expense['valor']);
            }
            
            // Deletar sem confirmação ou já confirmado
            $deleteFuture = !empty($_POST['delete_future']) || !empty($_POST['delete_all']);
            $expModel->deleteWithRecurring($expenseId, $userId, $deleteFuture);
            unset($_SESSION['delete_pending']);
            redirect('/?route=expenses');
        }
    }

    if (isset($_POST['toggle_paid']) && verify_csrf()) {
        $expenseId = intval($_POST['toggle_paid']);
        $expense = $expModel->getById($expenseId, $userId);

        $success = false;
        $newStatus = null;

        if ($expense) {
            // Se tem cartão associado, ajusta limite
            if ($expense['cartao_id']) {
                if ($expense['pago']) {
                    // Estava pago, agora ficará pendente - consume limite
                    $cardModel->consumeLimit($expense['cartao_id'], $userId, $expense['valor']);
                } else {
                    // Estava pendente, agora ficará pago - libera limite
                    $cardModel->releaseLimit($expense['cartao_id'], $userId, $expense['valor']);
                }
            }

            // Novo status será o inverso do atual
            $newStatus = $expense['pago'] ? 0 : 1;
            $expModel->togglePaid($expenseId, $userId);
            $success = true;
        }

        // Se for requisição AJAX, responde JSON e não redireciona
        $isAjax = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
        if ($isAjax) {
            header('Content-Type: application/json');
            echo json_encode([
                'success' => $success,
                'id' => $expenseId,
                'paid' => $newStatus
            ]);
            exit;
        }

        // Fallback normal: redireciona de volta ancorando na linha da despesa
        redirect('/?route=expenses#exp-' . $expenseId);
    }

    // EDITAR (deve vir ANTES de criar novo!)
    if (isset($_POST['edit_id']) && verify_csrf()) {
        $expenseId = intval($_POST['edit_id']);
        $expense = $expModel->getById($expenseId, $userId);
        
        // Se for confirmação da modal, usar o pago que veio da modal, senão usar do formulário
        $pago = 0;
        if (!empty($_POST['update_confirmed'])) {
            // Vindo da modal - usar o value que foi passado (ou 0 se não enviado)
            $pago = !empty($_POST['pago']) ? 1 : 0;
        } else {
            // Vindo do formulário - usar se checkbox foi marcado
            $pago = isset($_POST['pago']) ? 1 : 0;
        }
        
        $updateData = [
            'descricao' => $_POST['descricao'],
            'valor' => floatval($_POST['valor']),
            'data' => $_POST['data'],
            'categoria_id' => !empty($_POST['categoria_id']) ? intval($_POST['categoria_id']) : null,
            'cartao_id' => !empty($_POST['cartao_id']) ? intval($_POST['cartao_id']) : null,
            'observacao' => $_POST['observacao'] ?? '',
            'pago' => $pago,
            'apply_same_category' => !empty($_POST['apply_same_category']) ? 1 : 0,
        ];
        
        // Atualizar (recorrente ou não). Se "update_future" vier marcado,
        // aplica também nas futuras ocorrências recorrentes.
        $updateFuture = !empty($_POST['update_future']);
        
        // Ajustar limite se cartão ou valor mudou
        if ($expense && $expense['cartao_id']) {
            // Se mudou o cartão ou valor
            if ($expense['cartao_id'] != $updateData['cartao_id'] || 
                $expense['valor'] != $updateData['valor']) {
                
                // Se despesa estava consumindo limite (cartão + não pago), libera
                if (!$expense['pago']) {
                    $cardModel->releaseLimit($expense['cartao_id'], $userId, $expense['valor']);
                }
                
                // Se nova despesa consome limite (novo cartão + não pago), consume
                if ($updateData['cartao_id'] && !$updateData['pago']) {
                    $cardModel->consumeLimit($updateData['cartao_id'], $userId, $updateData['valor']);
                }
            }
        } elseif ($updateData['cartao_id'] && !$updateData['pago']) {
            // Se não tinha cartão antes e agora tem, consume
            $cardModel->consumeLimit($updateData['cartao_id'], $userId, $updateData['valor']);
        }
        
        $expModel->updateWithRecurring($expenseId, $userId, $updateData, $updateFuture);

            // Após atualizar a despesa, recalcular o vínculo de fatura
            // para que a despesa (ou despesas futuras recorrentes) fiquem
            // associadas à fatura correta do cartão, de acordo com a data.
            $pdo = Database::getInstance();
            $rows = [];

            if ($updateFuture && $expense && !empty($expense['recorrente_id'])) {
                // Atualizou esta e todas as futuras recorrentes: recalcular para todas
                $stmtFat = $pdo->prepare(
                    'SELECT id, cartao_id, data
                     FROM despesas
                     WHERE usuario_id = :uid
                       AND recorrente_id = :rec_id
                       AND data >= :date'
                );
                $stmtFat->execute([
                    'uid' => $userId,
                    'rec_id' => $expense['recorrente_id'],
                    'date' => $expense['data']
                ]);
                $rows = $stmtFat->fetchAll();
            } else {
                // Apenas esta despesa
                $stmtFat = $pdo->prepare(
                    'SELECT id, cartao_id, data
                     FROM despesas
                     WHERE usuario_id = :uid AND id = :id'
                );
                $stmtFat->execute([
                    'uid' => $userId,
                    'id' => $expenseId
                ]);
                $rows = $stmtFat->fetchAll();
            }

            foreach ($rows as $row) {
                // Se não há cartão, remove qualquer vínculo de fatura
                if (empty($row['cartao_id'])) {
                    $upd = $pdo->prepare(
                        'UPDATE despesas
                         SET fatura_id = NULL
                         WHERE usuario_id = :uid AND id = :id'
                    );
                    $upd->execute([
                        'uid' => $userId,
                        'id' => $row['id']
                    ]);
                    continue;
                }

                // Busca fatura que cobre a data desta despesa
                $fat = $cardInvoiceModel->findByDate($userId, $row['cartao_id'], $row['data']);
                $faturaId = $fat ? $fat['id'] : null;

                $upd = $pdo->prepare(
                    'UPDATE despesas
                     SET fatura_id = :fid
                     WHERE usuario_id = :uid AND id = :id'
                );
                $upd->execute([
                    'fid' => $faturaId,
                    'uid' => $userId,
                    'id' => $row['id']
                ]);
            }

            // Aplicar mesma categoria para descrições iguais (inclui parcelas, independente do cartão)
            if (!empty($updateData['apply_same_category']) && !empty($updateData['categoria_id'])) {
                $expModel->updateCategoryByNormalizedDescription(
                    $userId,
                    $updateData['descricao'],
                    $updateData['categoria_id'],
                    null // aplica em todas as despesas com mesma descrição, qualquer cartão
                );
            }
        unset($_SESSION['update_pending']);
        redirect('/?route=expenses');
    }

    // CRIAR NOVO (deve vir DEPOIS de verificar se é edição!)
    if ($method === 'POST' && verify_csrf() && !isset($_POST['edit_id'])) {
        $isRecurring = !empty($_POST['recorrente']);
        $numParcelas = 1;
        
        // Verificar se está usando parcelamento
        if (!empty($_POST['usar_parcelamento']) && !empty($_POST['num_parcelas'])) {
            $numParcelas = intval($_POST['num_parcelas']);
            if ($numParcelas < 2) $numParcelas = 1;
            if ($numParcelas > 12) $numParcelas = 12;
        }
        
        $baseData = [
            'usuario_id' => $userId,
            'descricao' => $_POST['descricao'],
            'valor' => floatval($_POST['valor']),
            'data' => $_POST['data'],
            'categoria_id' => !empty($_POST['categoria_id']) ? intval($_POST['categoria_id']) : null,
            'cartao_id' => !empty($_POST['cartao_id']) ? intval($_POST['cartao_id']) : null,
            'observacao' => $_POST['observacao'] ?? '',
            'pago' => isset($_POST['pago']) ? 1 : 0,
            'recorrente_id' => null
        ];

        // Se houver cartão e já existir fatura deste cartão cobrindo esta data, vincular
        if (!empty($baseData['cartao_id'])) {
            $fatura = $cardInvoiceModel->findByDate($userId, $baseData['cartao_id'], $baseData['data']);
            if ($fatura) {
                $baseData['fatura_id'] = $fatura['id'];
            }
        }

        if ($isRecurring) {
            $months = intval($_POST['meses'] ?? 12);
            $day = date('d', strtotime($baseData['data']));
            
            $recurringId = $recModel->create([
                'usuario_id' => $userId,
                'descricao' => $baseData['descricao'],
                'valor' => $baseData['valor'],
                'dia' => $day,
                'categoria_id' => $baseData['categoria_id'],
                'cartao_id' => $baseData['cartao_id'],
                'observacao' => $baseData['observacao'],
                'meses' => $months
            ]);

            // Gerar ocorrências
            $date = new DateTime($baseData['data']);
            for ($i = 0; $i < $months; $i++) {
                $d = clone $date;
                $d->add(new DateInterval("P{$i}M"));
                $d->setDate($d->format('Y'), $d->format('m'), $day);
                
                $expData = $baseData;
                $expData['data'] = $d->format('Y-m-d');
                $expData['recorrente_id'] = $recurringId;
                if (!empty($expData['cartao_id'])) {
                    $fat = $cardInvoiceModel->findByDate($userId, $expData['cartao_id'], $expData['data']);
                    $expData['fatura_id'] = $fat ? $fat['id'] : ($expData['fatura_id'] ?? null);
                }
                
                if ($numParcelas > 1) {
                    // Criar com parcelamento
                    $expModel->createWithInstallments($expData, $numParcelas);
                } else {
                    $expModel->create($expData);
                }
                
                // Consumir limite do cartão se despesa não foi paga
                if ($expData['cartao_id'] && !$expData['pago']) {
                    // Com parcelamento, consome o valor total
                    $cardModel->consumeLimit($expData['cartao_id'], $userId, $expData['valor']);
                }
            }
        } else {
            if ($numParcelas > 1) {
                // Criar com parcelamento
                // Parcelas podem cair em faturas diferentes conforme a data
                if (!empty($baseData['cartao_id'])) {
                    // createWithInstallments ajusta as datas; vamos só passar fatura_id da primeira
                    $fat = $cardInvoiceModel->findByDate($userId, $baseData['cartao_id'], $baseData['data']);
                    if ($fat) {
                        $baseData['fatura_id'] = $fat['id'];
                    }
                }
                $expModel->createWithInstallments($baseData, $numParcelas);
            } else {
                $expModel->create($baseData);
            }
            
            // Consumir limite do cartão se despesa não foi paga
            if ($baseData['cartao_id'] && !$baseData['pago']) {
                $cardModel->consumeLimit($baseData['cartao_id'], $userId, $baseData['valor']);
            }
        }

        redirect('/?route=expenses');
    }

    $now = new DateTime();
    $monthStart = $now->format('Y-m-01');
    $monthEnd = $now->format('Y-m-t');

    // Verificar se o form de filtro foi submetido (tem 'route=expenses' em GET)
    $filterFormSubmitted = isset($_GET['start']) && isset($_GET['end']);

    $filterStart = null;
    $filterEnd = null;
    $filterCategoriaId = null;
    $filterCartaoId = null;
    $filterDateMode = null;

    if ($filterFormSubmitted) {
        // Form foi submetido - usar os valores do GET (mesmo que vazios)
        $filterStart = !empty($_GET['start']) ? $_GET['start'] : null;
        $filterEnd = !empty($_GET['end']) ? $_GET['end'] : null;

        // Categoria: permite também o valor especial 'none' para "Sem categoria"
        if (isset($_GET['categoria_id']) && $_GET['categoria_id'] !== '') {
            if ($_GET['categoria_id'] === 'none') {
                $filterCategoriaId = 'none';
            } else {
                $filterCategoriaId = (int)$_GET['categoria_id'];
            }
        } else {
            $filterCategoriaId = null;
        }

        // Cartão: permite também o valor especial 'others' para "sem cartão"
        if (isset($_GET['cartao_id']) && $_GET['cartao_id'] !== '') {
            if ($_GET['cartao_id'] === 'others') {
                $filterCartaoId = 'others';
            } else {
                $filterCartaoId = (int)$_GET['cartao_id'];
            }
        } else {
            $filterCartaoId = null;
        }

        // Guardar na sessão
        if (!empty($_GET['start'])) {
            $_SESSION['expenses_filter_start'] = $_GET['start'];
        } else {
            unset($_SESSION['expenses_filter_start']);
        }

        if (!empty($_GET['end'])) {
            $_SESSION['expenses_filter_end'] = $_GET['end'];
        } else {
            unset($_SESSION['expenses_filter_end']);
        }

        if (isset($_GET['categoria_id']) && $_GET['categoria_id'] !== '') {
            $_SESSION['expenses_filter_categoria_id'] = $_GET['categoria_id'];
        } else {
            unset($_SESSION['expenses_filter_categoria_id']);
        }

        if (isset($_GET['cartao_id']) && $_GET['cartao_id'] !== '') {
            $_SESSION['expenses_filter_cartao_id'] = $_GET['cartao_id'];
        } else {
            unset($_SESSION['expenses_filter_cartao_id']);
        }

        // Modo de data (padrão: data da despesa; opcional: mês da fatura do cartão)
        if (isset($_GET['date_mode']) && $_GET['date_mode'] !== '') {
            $filterDateMode = $_GET['date_mode'] === 'invoice' ? 'invoice' : null;
            if ($filterDateMode) {
                $_SESSION['expenses_filter_date_mode'] = $filterDateMode;
            } else {
                unset($_SESSION['expenses_filter_date_mode']);
            }
        } else {
            unset($_SESSION['expenses_filter_date_mode']);
        }
    } else {
        // Form não foi submetido - usar da sessão (se existir)
        $filterStart = $_SESSION['expenses_filter_start'] ?? null;
        $filterEnd = $_SESSION['expenses_filter_end'] ?? null;
        $filterCategoriaId = $_SESSION['expenses_filter_categoria_id'] ?? null;
        $filterCartaoId = $_SESSION['expenses_filter_cartao_id'] ?? null;
        $filterDateMode = $_SESSION['expenses_filter_date_mode'] ?? null;
    }

    $filters = [];
    if ($filterStart) $filters['start'] = $filterStart;
    if ($filterEnd) $filters['end'] = $filterEnd;
    if ($filterCategoriaId === 'none') {
        $filters['categoria_null'] = true;
    } elseif ($filterCategoriaId) {
        $filters['categoria_id'] = $filterCategoriaId;
    }
    if ($filterCartaoId === 'others') {
        $filters['cartao_null'] = true;
    } elseif ($filterCartaoId) {
        $filters['cartao_id'] = $filterCartaoId;
    }

    if ($filterDateMode === 'invoice') {
        $filters['date_mode'] = 'invoice';
    }

    $expenses = $expModel->all($userId, $filters);
    $cards = $cardModel->all($userId);
    $categories = $catModel->all($userId);
    $csrf = csrf_token();
    
    $editingExpense = null;
    if (!empty($_GET['edit'])) {
        $editId = intval($_GET['edit']);
        $editingExpense = $expModel->getById($editId, $userId);
    }

    view('expenses', compact('expenses', 'cards', 'categories', 'csrf', 'editingExpense', 'filterStart', 'filterEnd', 'filterCategoriaId', 'filterCartaoId', 'filterDateMode'));
    exit;
}

if ($route === 'budgets') {
    // Primeiro tratar exclusão para não conflitar com o handler de criação/edição
    if (isset($_POST['delete']) && verify_csrf()) {
        $budgetModel->delete(
            $userId,
            intval($_POST['delete'] ?? 0),
            intval($_POST['ano'] ?? 0),
            intval($_POST['mes'] ?? 0)
        );
        $redirectMonth = str_pad(intval($_POST['mes'] ?? date('m')), 2, '0', STR_PAD_LEFT);
        $redirectYear = intval($_POST['ano'] ?? date('Y'));
        redirect('/?route=budgets&month=' . $redirectMonth . '&year=' . $redirectYear);
    }

    // Criar ou atualizar orçamento (não processar se veio um delete)
    if ($method === 'POST' && verify_csrf() && !isset($_POST['delete'])) {
        $data = [
            'usuario_id' => $userId,
            'categoria_id' => intval($_POST['categoria_id'] ?? 0),
            'ano' => intval($_POST['ano'] ?? 0),
            'mes' => intval($_POST['mes'] ?? 0),
            'valor' => floatval($_POST['valor'] ?? 0)
        ];
        $numMeses = (isset($_POST['projetar_meses']) && intval($_POST['num_meses'] ?? 1) > 1) ? intval($_POST['num_meses']) : 1;
        if ($numMeses > 1) {
            $budgetModel->setMultipleMonths($data, $numMeses);
        } else {
            $budgetModel->set($data);
        }
        $redirectMonth = str_pad(intval($_POST['mes'] ?? date('m')), 2, '0', STR_PAD_LEFT);
        $redirectYear = intval($_POST['ano'] ?? date('Y'));
        redirect('/?route=budgets&month=' . $redirectMonth . '&year=' . $redirectYear);
    }

    // Permitir navegação por mês/ano
    $month = isset($_GET['month']) ? str_pad(intval($_GET['month']), 2, '0', STR_PAD_LEFT) : date('m');
    $year = isset($_GET['year']) ? intval($_GET['year']) : date('Y');
    $categories = $catModel->all($userId);
    $currentBudgets = $budgetModel->getMonthlyForUser($userId, $year, $month);
    $csrf = csrf_token();
    view('budgets', compact('categories', 'currentBudgets', 'year', 'month', 'csrf'));
    exit;
}

if ($route === 'search') {
    $q = trim($_GET['q'] ?? '');
    $results = [];
    
    if (strlen($q) >= 2) {
        $results = $expModel->search($userId, $q);
    }
    
    view('search', compact('results', 'q', 'csrf'));
    exit;
}

if ($route === 'import_card_txt') {
    if ($method === 'POST' && verify_csrf() && isset($_FILES['txt'])) {
        $file = $_FILES['txt'];
        $errors = [];
        $imported = [];

        if ($file['error'] === UPLOAD_ERR_OK) {
            $lines = file($file['tmp_name'], FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            $cartoes = [];
            $currentCard = null;
            $currentCardFinal = null;

            // Ano/mês de referência: compras do extrato nunca são futuras
            $today = new DateTime();
            $currentYear = (int)$today->format('Y');
            $currentMonth = (int)$today->format('m');

            foreach ($lines as $line) {
                $trimmed = trim($line);
                if (preg_match('/^([A-ZÇÉÃÕÍÓÚÊÂ\s]+?)\s{2,}(\d{4})$/u', $trimmed, $m)) {
                    $currentCard = trim($m[1]);
                    $currentCardFinal = $m[2];
                    $cartoes[$currentCardFinal] = [
                        'nome' => $currentCard,
                        'final' => $currentCardFinal,
                        'gastos' => []
                    ];
                    continue;
                }
                if ($currentCard && preg_match('/^(\d{2}\/\d{2})\s+(.+?)\s+(-?[\d.,]+)\s+(-?[\d.,]+)$/u', $trimmed, $m)) {
                    $data = $m[1];
                    $desc = trim($m[2]);

                    // Ignorar linhas de saldo anterior e pagamento por débito em conta
                    if ($desc === 'SALDO ANTERIOR' || $desc === 'PAGTO. POR DEB EM C/C') {
                        continue;
                    }

                    $valorStr = str_replace(['.'], ['',], $m[4]);
                    $valor = floatval(str_replace(',', '.', $valorStr));
                    $cartoes[$currentCardFinal]['gastos'][] = [
                        'data' => $data,
                        'descricao' => $desc,
                        'valor' => $valor
                    ];
                }
            }

            foreach ($cartoes as $final => $cartao) {
                // Primeiro tenta casar por nome + final
                $cartaoDb = $cardModel->findByNameAndFinal($cartao['nome'], $final, $userId);

                // Se não achar (nome diferente), tenta apenas pelo final
                if (!$cartaoDb) {
                    $cartaoDb = $cardModel->findByFinal($final, $userId);
                }

                // Se ainda assim não existir, cria um novo cartão
                if (!$cartaoDb) {
                    $cardId = $cardModel->create([
                        'usuario_id' => $userId,
                        'nome' => $cartao['nome'],
                        'final' => $final,
                        'bandeira' => '',
                        'limite' => 0,
                        'dia_fechamento' => null,
                        'dia_vencimento' => null,
                        'cartao_adicional_id' => null
                    ]);
                } else {
                    $cardId = $cartaoDb['id'];
                }

                foreach ($cartao['gastos'] as $gasto) {
                    $dataParts = explode('/', $gasto['data']);
                    $dia = (int)$dataParts[0];
                    $mes = (int)$dataParts[1];

                    // Define o ano da compra garantindo que a data nunca fique no futuro
                    $anoCompra = $currentYear;
                    if ($mes > $currentMonth) {
                        // Mês maior que o mês atual -> considera ano anterior
                        $anoCompra--;
                    }

                    // Data da primeira parcela (compra)
                    $dataCompraBase = sprintf('%04d-%02d-%02d', $anoCompra, $mes, $dia);

                    // Detectar se é uma compra parcelada pela descrição (ex: "10/12")
                    $parcelaNumero = null;
                    $numParcelasTotal = null;
                    if (preg_match('/(\d{1,2})\/(\d{1,2})\b/u', $gasto['descricao'], $pm)) {
                        $parcelaNumero = (int)$pm[1];
                        $numParcelasTotal = (int)$pm[2];
                        if ($numParcelasTotal < 2 || $parcelaNumero < 1 || $parcelaNumero > $numParcelasTotal) {
                            $parcelaNumero = null;
                            $numParcelasTotal = null;
                        }
                    }

                    // Data real desta parcela: se for parcela 1, é a data da compra;
                    // se for parcela 2/4, 3/4 etc, soma meses a partir da compra.
                    $dataParcelaAtual = $dataCompraBase;
                    if ($parcelaNumero !== null && $numParcelasTotal !== null) {
                        $baseDate = new DateTime($dataCompraBase);
                        if ($parcelaNumero > 1) {
                            $baseDate->add(new DateInterval('P' . ($parcelaNumero - 1) . 'M'));
                        }
                        $dataParcelaAtual = $baseDate->format('Y-m-d');
                    }

                    // Ignorar duplicados (mesma data, valor, descrição e cartão)
                    $dupStmt = Database::getInstance()->prepare(
                        'SELECT 1 FROM despesas WHERE usuario_id = :uid AND descricao = :descricao AND valor = :valor AND data = :data AND cartao_id = :cartao_id LIMIT 1'
                    );
                    $dupStmt->execute([
                        'uid' => $userId,
                        'descricao' => $gasto['descricao'],
                        'valor' => $gasto['valor'],
                        'data' => $dataParcelaAtual,
                        'cartao_id' => $cardId
                    ]);
                    if ($dupStmt->fetchColumn()) {
                        continue;
                    }

                    $expData = [
                        'usuario_id' => $userId,
                        'descricao' => $gasto['descricao'],
                        'valor' => $gasto['valor'],
                        'data' => $dataParcelaAtual,
                        'categoria_id' => null,
                        'cartao_id' => $cardId,
                        'observacao' => '',
                        'pago' => 0,
                        'recorrente_id' => null
                    ];

                    // Tentar atribuir categoria automaticamente com base em lançamentos anteriores
                    $autoCatId = $expModel->findCategoryByNormalizedDescription($userId, $gasto['descricao']);
                    if ($autoCatId) {
                        $expData['categoria_id'] = $autoCatId;
                    }
                    $fatura = $cardInvoiceModel->findByDate($userId, $cardId, $dataParcelaAtual);
                    if ($fatura) {
                        $expData['fatura_id'] = $fatura['id'];
                    }

                    $expModel->create($expData);
                    $imported[] = [
                        'cartao' => $cartao['nome'],
                        'final' => $final,
                        'descricao' => $gasto['descricao'],
                        'valor' => $gasto['valor'],
                        'data' => $dataParcelaAtual
                    ];

                    // Se for compra parcelada e esta não for a última parcela,
                    // provisionar automaticamente as próximas parcelas futuras.
                    if ($parcelaNumero !== null && $numParcelasTotal !== null && $parcelaNumero < $numParcelasTotal) {
                        $baseDate = new DateTime($dataCompraBase);

                        for ($p = $parcelaNumero + 1; $p <= $numParcelasTotal; $p++) {
                            $dataParcela = clone $baseDate;
                            // Cada parcela futura ocorre mês a mês a partir da data da compra
                            $dataParcela->add(new DateInterval('P' . ($p - 1) . 'M'));
                            $dataParcelaStr = $dataParcela->format('Y-m-d');

                            // Ajusta a descrição para refletir o número da parcela (ex: "11/12")
                            $descricaoParcela = preg_replace('/(\d{1,2})\/(\d{1,2})\b/u', $p . '/' . $numParcelasTotal, $gasto['descricao'], 1);

                            // Evitar duplicados das parcelas futuras
                            $dupFuture = Database::getInstance()->prepare(
                                'SELECT 1 FROM despesas WHERE usuario_id = :uid AND descricao = :descricao AND valor = :valor AND data = :data AND cartao_id = :cartao_id LIMIT 1'
                            );
                            $dupFuture->execute([
                                'uid' => $userId,
                                'descricao' => $descricaoParcela,
                                'valor' => $gasto['valor'],
                                'data' => $dataParcelaStr,
                                'cartao_id' => $cardId
                            ]);
                            if ($dupFuture->fetchColumn()) {
                                continue;
                            }

                            $expFuture = [
                                'usuario_id' => $userId,
                                'descricao' => $descricaoParcela,
                                'valor' => $gasto['valor'],
                                'data' => $dataParcelaStr,
                                'categoria_id' => null,
                                'cartao_id' => $cardId,
                                'observacao' => '',
                                'pago' => 0,
                                'recorrente_id' => null
                            ];

                            // Tentar atribuir categoria automaticamente com base em lançamentos anteriores
                            $autoCatFutureId = $expModel->findCategoryByNormalizedDescription($userId, $descricaoParcela);
                            if ($autoCatFutureId) {
                                $expFuture['categoria_id'] = $autoCatFutureId;
                            }

                            $faturaFuture = $cardInvoiceModel->findByDate($userId, $cardId, $dataParcelaStr);
                            if ($faturaFuture) {
                                $expFuture['fatura_id'] = $faturaFuture['id'];
                            }

                            $expModel->create($expFuture);
                            $imported[] = [
                                'cartao' => $cartao['nome'],
                                'final' => $final,
                                'descricao' => $expFuture['descricao'],
                                'valor' => $expFuture['valor'],
                                'data' => $dataParcelaStr
                            ];
                        }
                    }
                }
            }
            if (empty($imported)) {
                $errors[] = 'Os lançamentos desse arquivo já existem no sistema.';
            }
        } else {
            $errors[] = 'Erro ao fazer upload do arquivo';
        }

        view('import_card_txt', [
            'csrf' => csrf_token(),
            'errors' => $errors,
            'imported' => $imported
        ]);
        exit;
    }

    view('import_card_txt', ['csrf' => csrf_token()]);
    exit;
}

if ($route === 'import_csv') {
    if ($method === 'POST' && verify_csrf() && isset($_FILES['csv'])) {
        $file = $_FILES['csv'];
        $errors = [];

        if ($file['error'] === UPLOAD_ERR_OK) {
            $handle = fopen($file['tmp_name'], 'r');
            $header = fgetcsv($handle, 0, ",", '"', "\\");

            if ($header === false) {
                $errors[] = 'Arquivo CSV vazio ou inválido';
            } else {
                $count = 0;
                while (($row = fgetcsv($handle, 0, ",", '"', "\\")) !== false) {
                    if (count($row) !== count($header)) continue;

                    $data = array_combine($header, $row);
                    $categoryId = null;
                    $cardId = null;

                    if (!empty($data['categoria'])) {
                        $stmt = Database::getInstance()->prepare(
                            'SELECT id FROM categorias WHERE usuario_id = :uid AND nome = :nome LIMIT 1'
                        );
                        $stmt->execute(['uid' => $userId, 'nome' => $data['categoria']]);
                        $cat = $stmt->fetch();
                        if ($cat) $categoryId = $cat['id'];
                    }

                    // Se não veio categoria no CSV, tentar descobrir automaticamente pelo histórico de despesas
                    if (empty($categoryId) && !empty($data['descricao'])) {
                        $autoCatId = $expModel->findCategoryByNormalizedDescription($userId, $data['descricao']);
                        if ($autoCatId) {
                            $categoryId = $autoCatId;
                        }
                    }

                    if (!empty($data['cartao'])) {
                        $stmt = Database::getInstance()->prepare(
                            'SELECT id FROM cartoes WHERE usuario_id = :uid AND nome = :nome LIMIT 1'
                        );
                        $stmt->execute(['uid' => $userId, 'nome' => $data['cartao']]);
                        $card = $stmt->fetch();
                        if ($card) $cardId = $card['id'];
                    }

                    $expData = [
                        'usuario_id' => $userId,
                        'descricao' => $data['descricao'] ?? '',
                        'valor' => floatval(str_replace(',', '.', $data['valor'] ?? 0)),
                        'data' => $data['data'] ?? date('Y-m-d'),
                        'categoria_id' => $categoryId,
                        'cartao_id' => $cardId,
                        'observacao' => $data['observacao'] ?? '',
                        'pago' => !empty($data['pago']) ? 1 : 0,
                        'recorrente_id' => null
                    ];
                    if ($cardId && !empty($expData['data'])) {
                        $fatura = $cardInvoiceModel->findByDate($userId, $cardId, $expData['data']);
                        if ($fatura) {
                            $expData['fatura_id'] = $fatura['id'];
                        }
                    }

                    $expModel->create($expData);
                    $count++;
                }
                $_SESSION['success'] = "Importados {$count} registros com sucesso!";
            }
            fclose($handle);
        } else {
            $errors[] = 'Erro ao fazer upload do arquivo';
        }

        if (!empty($errors)) {
            $_SESSION['error'] = implode(', ', $errors);
        }
        redirect('/?route=import_csv');
    }

    view('import_csv', ['csrf' => csrf_token()]);
    exit;
}

if ($route === 'card_invoices') {
    if ($method === 'POST' && verify_csrf()) {
        // Marcar fatura como paga
        if (!empty($_POST['pagar_fatura_id'])) {
            $faturaId = intval($_POST['pagar_fatura_id']);
            $fatura = $cardInvoiceModel->findById($faturaId, $userId);
            if ($fatura) {
                // Somar despesas não pagas da fatura para liberar limite
                $unpaidTotal = $expModel->sumUnpaidByInvoice($userId, $faturaId);
                if ($unpaidTotal > 0) {
                    $cardModel->releaseLimit($fatura['cartao_id'], $userId, $unpaidTotal);
                }

                // Marcar fatura e despesas como pagas
                $cardInvoiceModel->markPaid($faturaId, $userId);
                $expModel->markAllPaidByInvoice($userId, $faturaId);

                $_SESSION['success'] = 'Fatura marcada como paga e despesas quitadas.';
                redirect('/?route=card_invoices&cartao_id=' . $fatura['cartao_id']);
            }
        }

        // Reabrir fatura (marcar como não paga novamente)
        if (!empty($_POST['reabrir_fatura_id'])) {
            $faturaId = intval($_POST['reabrir_fatura_id']);
            $fatura = $cardInvoiceModel->findById($faturaId, $userId);
            if ($fatura && !empty($fatura['pago'])) {
                // Marcar fatura como em aberto e despesas como não pagas
                $cardInvoiceModel->markUnpaid($faturaId, $userId);
                $expModel->markAllUnpaidByInvoice($userId, $faturaId);

                $_SESSION['success'] = 'Fatura reaberta e despesas marcadas como em aberto.';
                redirect('/?route=card_invoices&cartao_id=' . $fatura['cartao_id']);
            }
        }

        // Excluir fatura (apenas se não estiver paga)
        if (!empty($_POST['delete_fatura_id'])) {
            $faturaId = intval($_POST['delete_fatura_id']);
            $fatura = $cardInvoiceModel->findById($faturaId, $userId);
            if ($fatura) {
                if (!empty($fatura['pago'])) {
                    $_SESSION['error'] = 'Não é possível excluir uma fatura já paga.';
                    redirect('/?route=card_invoices&cartao_id=' . $fatura['cartao_id']);
                }

                // Desvincula despesas desta fatura
                $pdo = Database::getInstance();
                $stmt = $pdo->prepare(
                    'UPDATE despesas SET fatura_id = NULL WHERE usuario_id = :uid AND fatura_id = :fid'
                );
                $stmt->execute(['uid' => $userId, 'fid' => $faturaId]);

                // Remove a fatura
                $cardInvoiceModel->delete($faturaId, $userId);

                $_SESSION['success'] = 'Fatura excluída com sucesso.';
                redirect('/?route=card_invoices&cartao_id=' . $fatura['cartao_id']);
            }
        }

        // Editar fatura (atualiza datas e descrição)
        if (!empty($_POST['editar_fatura_id'])) {
            $faturaId = intval($_POST['editar_fatura_id']);
            $fatura = $cardInvoiceModel->findById($faturaId, $userId);
            if ($fatura && empty($fatura['pago'])) {
                $novoPeriodoInicio = $_POST['periodo_inicio'];
                $novoPeriodoFim = $_POST['periodo_fim'];
                $novaDataVencimento = $_POST['data_vencimento'];
                $novaDescricao = $_POST['descricao'] ?? null;

                // Atualiza os dados básicos da fatura
                $cardInvoiceModel->update($faturaId, $userId, [
                    'periodo_inicio' => $novoPeriodoInicio,
                    'periodo_fim' => $novoPeriodoFim,
                    'data_vencimento' => $novaDataVencimento,
                    'descricao' => $novaDescricao,
                ]);

                // Recalcula o conjunto de despesas vinculadas à fatura
                // 1) Desvincula todas as despesas atualmente apontando para esta fatura
                $pdo = Database::getInstance();
                $stmtClear = $pdo->prepare(
                    'UPDATE despesas
                     SET fatura_id = NULL
                     WHERE usuario_id = :uid AND fatura_id = :fid'
                );
                $stmtClear->execute([
                    'uid' => $userId,
                    'fid' => $faturaId,
                ]);

                // 2) Vincula novamente todas as despesas deste cartão dentro do novo período,
                //    que ainda não estejam associadas a outra fatura.
                $stmtAssign = $pdo->prepare(
                    'UPDATE despesas
                     SET fatura_id = :fatura_id
                     WHERE usuario_id = :uid
                       AND cartao_id = :card_id
                       AND data BETWEEN :inicio AND :fim
                       AND fatura_id IS NULL'
                );
                $stmtAssign->execute([
                    'fatura_id' => $faturaId,
                    'uid' => $userId,
                    'card_id' => $fatura['cartao_id'],
                    'inicio' => $novoPeriodoInicio,
                    'fim' => $novoPeriodoFim,
                ]);

                $_SESSION['success'] = 'Fatura atualizada com sucesso.';
                redirect('/?route=card_invoices&cartao_id=' . $fatura['cartao_id']);
            }
        }

        // Criar novas faturas manualmente para um ou mais cartões selecionados
        if (!empty($_POST['cartoes_ids']) && is_array($_POST['cartoes_ids'])
            && !empty($_POST['periodo_inicio']) && !empty($_POST['periodo_fim']) && !empty($_POST['data_vencimento'])) {

            $periodoInicio = $_POST['periodo_inicio'];
            $periodoFim = $_POST['periodo_fim'];
            $dataVencimento = $_POST['data_vencimento'];
            $extraMonths = isset($_POST['extra_months']) ? max(0, (int)$_POST['extra_months']) : 0;

            $pdo = Database::getInstance();
            $stmt = $pdo->prepare(
                'UPDATE despesas
                 SET fatura_id = :fatura_id
                 WHERE usuario_id = :uid
                   AND cartao_id = :cartao_id
                   AND data BETWEEN :inicio AND :fim
                   AND fatura_id IS NULL'
            );

            foreach ($_POST['cartoes_ids'] as $cardIdRaw) {
                $cardId = (int)$cardIdRaw;
                if ($cardId <= 0) {
                    continue;
                }

                $card = $cardModel->findById($cardId, $userId);
                if (!$card) {
                    continue;
                }

                // Datas base para esta sequência de faturas do cartão
                try {
                    $inicioDate = new DateTime($periodoInicio);
                    $fimDate = new DateTime($periodoFim);
                    $vencDate = new DateTime($dataVencimento);
                } catch (Exception $e) {
                    continue;
                }

                // Cria a fatura base e, opcionalmente, as próximas mensalmente
                for ($i = 0; $i <= $extraMonths; $i++) {
                    $currInicio = $inicioDate->format('Y-m-d');
                    $currFim = $fimDate->format('Y-m-d');
                    $currVenc = $vencDate->format('Y-m-d');

                    $faturaId = $cardInvoiceModel->create([
                        'usuario_id' => $userId,
                        'cartao_id' => $cardId,
                        'periodo_inicio' => $currInicio,
                        'periodo_fim' => $currFim,
                        'data_vencimento' => $currVenc,
                        'descricao' => null,
                        'pago' => 0
                    ]);

                    // Vincula automaticamente à fatura todas as despesas já lançadas
                    // deste cartão, dentro do período, que ainda não possuam fatura associada.
                    $stmt->execute([
                        'fatura_id' => $faturaId,
                        'uid' => $userId,
                        'cartao_id' => $cardId,
                        'inicio' => $currInicio,
                        'fim' => $currFim
                    ]);

                    // Próximo mês
                    $inicioDate->modify('+1 month');
                    $fimDate->modify('+1 month');
                    $vencDate->modify('+1 month');
                }
            }

            $_SESSION['success'] = 'Faturas criadas para os cartões selecionados e despesas existentes vinculadas automaticamente.';
            redirect('/?route=card_invoices');
        }
    }

    $cards = $cardModel->all($userId);
    $cardParam = $_GET['cartao_id'] ?? '';
    $selectedCardId = ($cardParam !== '' ? intval($cardParam) : null);

    // Filtro de data de vencimento: padrão mês corrente, mas persiste o último usado
    $now = new DateTime();
    $defaultStart = $now->format('Y-m-01');
    $defaultEnd = $now->format('Y-m-t');

    $filterStart = null;
    $filterEnd = null;

    // Se veio algo em GET (form de filtro usado), atualiza sessão
    if (isset($_GET['start']) || isset($_GET['end'])) {
        $filterStart = !empty($_GET['start']) ? $_GET['start'] : null;
        $filterEnd = !empty($_GET['end']) ? $_GET['end'] : null;

        if (!empty($filterStart)) {
            $_SESSION['card_invoices_filter_start'] = $filterStart;
        } else {
            unset($_SESSION['card_invoices_filter_start']);
        }

        if (!empty($filterEnd)) {
            $_SESSION['card_invoices_filter_end'] = $filterEnd;
        } else {
            unset($_SESSION['card_invoices_filter_end']);
        }
    } else {
        // Senão, tentar reaproveitar da sessão
        $filterStart = $_SESSION['card_invoices_filter_start'] ?? null;
        $filterEnd = $_SESSION['card_invoices_filter_end'] ?? null;
    }

    // Se ainda não há filtro definido, usar mês corrente
    if (empty($filterStart) && empty($filterEnd)) {
        $filterStart = $defaultStart;
        $filterEnd = $defaultEnd;
    }

    $invoices = [];
    if ($selectedCardId) {
        // Busca faturas apenas deste cartão específico (principal ou adicional)
        $invoices = $cardInvoiceModel->getByCardWithTotals($userId, $selectedCardId, $filterStart, $filterEnd);
    } else {
        // Quando nenhum cartão é selecionado (Todos), lista faturas de todos os cartões do usuário
        $invoices = $cardInvoiceModel->getAllWithTotals($userId, $filterStart, $filterEnd);
    }
    $csrf = csrf_token();

    // Se houver parâmetro para edição, carrega a fatura correspondente
    $editInvoice = null;
    if (!empty($_GET['edit_fatura_id'])) {
        $editId = intval($_GET['edit_fatura_id']);
        $tmp = $cardInvoiceModel->findById($editId, $userId);
        if ($tmp && empty($tmp['pago'])) {
            $editInvoice = $tmp;
        }
    }

    view('card_invoices', compact('cards', 'selectedCardId', 'invoices', 'csrf', 'editInvoice', 'filterStart', 'filterEnd'));
    exit;
}

if ($route === 'export_csv') {
    $now = new DateTime();
    $start = $now->format('Y-m-01');
    $end = $now->format('Y-m-t');
    $expenses = $expModel->all($userId, ['start' => $start, 'end' => $end]);

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="despesas_' . date('Y-m-d') . '.csv"');

    $out = fopen('php://output', 'w');
    fputcsv($out, ['descricao', 'valor', 'data', 'categoria', 'cartao', 'observacao', 'pago']);

    foreach ($expenses as $exp) {
        fputcsv($out, [
            $exp['descricao'],
            number_format($exp['valor'], 2, '.', ''),
            $exp['data'],
            $exp['categoria_nome'] ?? '',
            $exp['cartao_nome'] ?? '',
            $exp['observacao'] ?? '',
            $exp['pago'] ? 'Sim' : 'Não'
        ]);
    }

    fclose($out);
    exit;
}

if ($route === 'report') {
    $now = new DateTime();
    $start = $now->format('Y-m-01');
    $end = $now->format('Y-m-t');
    $expenses = $expModel->all($userId, ['start' => $start, 'end' => $end]);
    $total = array_reduce($expenses, fn($c, $i) => $c + $i['valor'], 0);

    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="relatorio_' . date('Y-m-d') . '.pdf"');

    view('report', compact('expenses', 'total'));
    exit;
}

// RECEITAS
if ($route === 'receives') {
    // AÇÕES EM LOTE
    if (!empty($_POST['bulk_action']) && !empty($_POST['bulk_ids']) && verify_csrf()) {
        $ids = array_filter(array_map('intval', explode(',', $_POST['bulk_ids'] ?? '')));
        if ($ids) {
            if ($_POST['bulk_action'] === 'delete') {
                foreach ($ids as $receiveId) {
                    $receiveModel->deleteWithRecurring($receiveId, $userId, false);
                }
            } elseif ($_POST['bulk_action'] === 'mark_received') {
                foreach ($ids as $receiveId) {
                    $receive = $receiveModel->getById($receiveId, $userId);
                    if (!$receive || $receive['recebido']) continue;
                    $receiveModel->setReceivedStatus($receiveId, $userId, 1);
                }
            } elseif ($_POST['bulk_action'] === 'edit_category' && !empty($_POST['bulk_category_id'])) {
                $newCategoryId = (int)$_POST['bulk_category_id'];
                foreach ($ids as $receiveId) {
                    $receiveModel->update($receiveId, $userId, ['categoria_id' => $newCategoryId]);
                }
            }
        }
        redirect('/?route=receives');
    }

    if (isset($_POST['delete']) && verify_csrf()) {
        $receiveId = intval($_POST['delete']);
        $receive = $receiveModel->getById($receiveId, $userId);
        
        if ($receive && $receive['recorrente_id'] && empty($_POST['delete_confirmed'])) {
            // Receita recorrente - mostrar modal de confirmação
            $_SESSION['delete_pending'] = [
                'id' => $receiveId,
                'recorrente_id' => $receive['recorrente_id']
            ];
            redirect('/?route=receives&delete_confirm=true');
        } else {
            // Deletar sem confirmação ou já confirmado
            $deleteFuture = !empty($_POST['delete_future']) || !empty($_POST['delete_all']);
            $receiveModel->deleteWithRecurring($receiveId, $userId, $deleteFuture);
            unset($_SESSION['delete_pending']);
            redirect('/?route=receives');
        }
    }

    if (isset($_POST['toggle_received']) && verify_csrf()) {
        $receiveModel->toggleReceived((int)$_POST['toggle_received'], $userId);
        redirect('/?route=receives');
    }

    // EDITAR (deve vir ANTES de criar novo!)
    if (isset($_POST['edit_id']) && verify_csrf()) {
        $receiveId = intval($_POST['edit_id']);
        $receive = $receiveModel->getById($receiveId, $userId);
        
        // Se for confirmação da modal, usar o recebido que veio da modal, senão usar do formulário
        $recebido = 0;
        if (!empty($_POST['update_confirmed'])) {
            // Vindo da modal - usar o value que foi passado (ou 0 se não enviado)
            $recebido = !empty($_POST['recebido']) ? 1 : 0;
        } else {
            // Vindo do formulário - usar se checkbox foi marcado
            $recebido = isset($_POST['recebido']) ? 1 : 0;
        }
        
        $updateData = [
            'descricao' => $_POST['descricao'],
            'valor' => floatval($_POST['valor']),
            'data' => $_POST['data'],
            'categoria_id' => !empty($_POST['categoria_id']) ? intval($_POST['categoria_id']) : null,
            'observacao' => $_POST['observacao'] ?? '',
            'recebido' => $recebido,
        ];
        
        // Se for recorrente e não confirmou ainda, guardar na sessão e mostrar confirmação
        if ($receive && !empty($receive['recorrente_id']) && empty($_POST['update_confirmed'])) {
            $_SESSION['update_pending'] = [
                'id' => $receiveId,
                'data' => $updateData,
                'recorrente_id' => $receive['recorrente_id']
            ];
            redirect('/?route=receives&edit=' . $receiveId . '&update_confirm=true');
        } else {
            // Atualizar (confirmado ou não recorrente)
            $updateFuture = !empty($_POST['update_future']);
            $receiveModel->updateWithRecurring($receiveId, $userId, $updateData, $updateFuture);
            unset($_SESSION['update_pending']);
            redirect('/?route=receives');
        }
    }

    // CRIAR NOVO (deve vir DEPOIS de verificar se é edição!)
    if ($method === 'POST' && verify_csrf() && !isset($_POST['edit_id'])) {
        $isRecurring = !empty($_POST['recorrente']);
        $baseData = [
            'usuario_id' => $userId,
            'descricao' => $_POST['descricao'],
            'valor' => floatval($_POST['valor']),
            'data' => $_POST['data'],
            'categoria_id' => !empty($_POST['categoria_id']) ? intval($_POST['categoria_id']) : null,
            'observacao' => $_POST['observacao'] ?? '',
            'recebido' => isset($_POST['recebido']) ? 1 : 0,
            'recorrente_id' => null
        ];

        if ($isRecurring) {
            $months = intval($_POST['meses'] ?? 12);
            $day = date('d', strtotime($baseData['data']));
            
            $recurringId = $receiveRecModel->create([
                'usuario_id' => $userId,
                'descricao' => $baseData['descricao'],
                'valor' => $baseData['valor'],
                'dia' => $day,
                'categoria_id' => $baseData['categoria_id'],
                'observacao' => $baseData['observacao'],
                'meses' => $months
            ]);

            // Gerar ocorrências
            $date = new DateTime($baseData['data']);
            for ($i = 0; $i < $months; $i++) {
                $d = clone $date;
                $d->add(new DateInterval("P{$i}M"));
                $d->setDate($d->format('Y'), $d->format('m'), $day);
                
                $recData = $baseData;
                $recData['data'] = $d->format('Y-m-d');
                $recData['recorrente_id'] = $recurringId;
                $receiveModel->create($recData);
            }
        } else {
            $receiveModel->create($baseData);
        }

        redirect('/?route=receives');
    }

    $now = new DateTime();
    $monthStart = $now->format('Y-m-01');
    $monthEnd = $now->format('Y-m-t');
    
    // Verificar se o form de filtro foi submetido
    $filterFormSubmitted = isset($_GET['start']) && isset($_GET['end']);
    
    if ($filterFormSubmitted) {
        $filterStart = !empty($_GET['start']) ? $_GET['start'] : null;
        $filterEnd = !empty($_GET['end']) ? $_GET['end'] : null;
        
        // Guardar na sessão
        if (!empty($_GET['start'])) {
            $_SESSION['receives_filter_start'] = $_GET['start'];
        } else {
            unset($_SESSION['receives_filter_start']);
        }
        
        if (!empty($_GET['end'])) {
            $_SESSION['receives_filter_end'] = $_GET['end'];
        } else {
            unset($_SESSION['receives_filter_end']);
        }
    } else {
        // Form não foi submetido - usar da sessão (se existir)
        $filterStart = $_SESSION['receives_filter_start'] ?? null;
        $filterEnd = $_SESSION['receives_filter_end'] ?? null;
    }
    
    $filters = [];
    if ($filterStart) $filters['start'] = $filterStart;
    if ($filterEnd) $filters['end'] = $filterEnd;
    if (!empty($_GET['categoria_id'])) $filters['categoria_id'] = intval($_GET['categoria_id']);

    $receives = $receiveModel->all($userId, $filters);
    $categories = $catReceiveModel->all($userId);
    $csrf = csrf_token();
    
    $editingReceive = null;
    if (!empty($_GET['edit'])) {
        $editId = intval($_GET['edit']);
        $editingReceive = $receiveModel->getById($editId, $userId);
    }
    
    view('receives', compact('receives', 'categories', 'csrf', 'editingReceive', 'filterStart', 'filterEnd'));
    exit;
}

// Admin: Gerenciar usuários
if ($route === 'users') {
    Auth::requireAdmin();

    if ($method === 'POST' && verify_csrf()) {
        if (isset($_POST['toggle_admin'])) {
            $targetId = intval($_POST['toggle_admin']);
            $user = $userModel->findById($targetId);
            if ($user && $targetId !== $userId) {
                $userModel->setAdmin($targetId, !$user['is_admin']);
            }
        } elseif (isset($_POST['delete_user'])) {
            $targetId = intval($_POST['delete_user']);
            if ($targetId !== $userId) {
                $userModel->delete($targetId);
            }
        }
        redirect('/?route=users');
    }

    $users = $userModel->all();
    $csrf = csrf_token();
    view('users', compact('users', 'csrf'));
    exit;
}

// Admin: Editar usuário e limpar dados
if ($route === 'edit_user' && Auth::isAdmin()) {
    $editId = intval($_GET['id'] ?? 0);
    $user = $userModel->findById($editId);
    if (!$user) {
        redirect('/?route=users');
    }
    $csrf = csrf_token();
    if ($method === 'POST' && verify_csrf() && isset($_POST['edit_user_id']) && intval($_POST['edit_user_id']) === $editId) {
        if (isset($_POST['clear_expenses'])) {
            $expModel->deleteAllByUser($editId);
            $_SESSION['success'] = 'Despesas removidas!';
        }
        if (isset($_POST['clear_receives'])) {
            $receiveModel->deleteAllByUser($editId);
            $_SESSION['success'] = 'Receitas removidas!';
        }
        if (isset($_POST['clear_categories'])) {
            $catModel->deleteAllByUser($editId);
            $_SESSION['success'] = 'Categorias removidas!';
        }
        if (isset($_POST['clear_budgets'])) {
            $budgetModel->deleteAllByUser($editId);
            $_SESSION['success'] = 'Orçamentos removidos!';
        }
        redirect('/?route=edit_user&id=' . $editId);
    }
    view('edit_user', compact('user', 'csrf'));
    exit;
}

// Padrão: Dashboard
redirect('/?route=dashboard');
