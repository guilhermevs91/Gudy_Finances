<!DOCTYPE html>
<html lang="pt-BR" class="">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gudy Money</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="../assets/style.css?v=<?= time() ?>">
    <script>
        // Aplicar tema antes do carregamento da página para evitar flash
        if (localStorage.getItem('dark') === '1') {
            document.documentElement.classList.add('dark');
        } else {
            document.documentElement.classList.remove('dark');
        }
    </script>
    <style>
        /* Estilos específicos de animações e toasts */
        .toast {
            position: fixed;
            top: 24px;
            right: 24px;
            padding: 20px 24px;
            border-radius: 14px;
            min-width: 320px;
            animation: slideIn 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            z-index: 9999;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.15);
            border: 1px solid rgba(255, 255, 255, 0.1);
        }
        .toast.success { 
            background: linear-gradient(135deg, #10b981 0%, #34d399 100%);
            color: white; 
        }
        .toast.error { 
            background: linear-gradient(135deg, #ef4444 0%, #f87171 100%);
            color: white; 
        }
        .toast.info { 
            background: linear-gradient(135deg, #06b6d4 0%, #22d3ee 100%);
            color: white; 
        }
        @keyframes slideIn {
            from { transform: translateX(400px); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }

        /* Fundo do body alinhado com o tema escuro */
        html.dark body {
            background-color: #0f172a !important;
        }

        /* Menu styling */
        .nav-link {
            padding: 8px 14px !important;
            border-radius: 6px !important;
            display: inline-block !important;
            text-decoration: none !important;
            color: #ffffff !important; /* mais contraste no tema claro */
            background: transparent !important;
            border: none !important;
            cursor: pointer !important;
            font-weight: 600 !important; /* letras mais destacadas */
            transition: background-color 0.2s ease, color 0.2s ease !important;
        }

        /* Hover APENAS no tema claro (sem azul) */
        html:not(.dark) .nav-link:hover {
            background-color: #e5e7eb !important; /* cinza claro */
            color: #000000 !important; /* máximo destaque no claro */
        }

        html.dark .nav-link {
            color: #e2e8f0 !important;
        }

        /* Cores do tema escuro permanecem exatamente como estavam */
        html.dark .nav-link:hover {
            background-color: #4c1d95 !important;
        }
    </style>
</head>
<body class="text-gray-900 dark:text-gray-100 transition-colors duration-300">
    <!-- Navbar moderna -->
    <nav class="main-navbar bg-white dark:bg-gray-800 shadow-sm border-b border-gray-200 dark:border-gray-700">
        <div class="max-w-7xl mx-auto px-6 lg:px-8">
            <div class="flex justify-between items-center h-16">
                <div class="flex items-center space-x-8">
                    <a href="/?route=dashboard" class="flex items-center">
                        <img src="/img/logo-gudy-money.png.png" alt="Gudy Money" class="h-10 w-auto">
                        <span class="sr-only">Gudy Money</span>
                    </a>
                    <?php if (Auth::check()): ?>
                        <div class="hidden md:flex space-x-4 text-sm">
                            <a href="/?route=dashboard" class="nav-link" style="padding: 8px 14px; border-radius: 6px; display: inline-block; text-decoration: none;">Dashboard</a>
                            <a href="/?route=expenses" class="nav-link" style="padding: 8px 14px; border-radius: 6px; display: inline-block; text-decoration: none;">Despesas</a>
                            <a href="/?route=receives" class="nav-link" style="padding: 8px 14px; border-radius: 6px; display: inline-block; text-decoration: none;">Receitas</a>
                            <a href="/?route=cards" class="nav-link" style="padding: 8px 14px; border-radius: 6px; display: inline-block; text-decoration: none;">Cartões</a>
                            <a href="/?route=card_invoices" class="nav-link" style="padding: 8px 14px; border-radius: 6px; display: inline-block; text-decoration: none;">Faturas</a>
                            <a href="/?route=categories" class="nav-link" style="padding: 8px 14px; border-radius: 6px; display: inline-block; text-decoration: none;">Categorias</a>
                            <div class="relative group inline-block">
                                <button class="nav-link" style="padding: 8px 14px; border-radius: 6px; display: inline-block; text-decoration: none; background: none; border: none; cursor: pointer;">Importação ▼</button>
                                <div class="absolute left-0 mt-2 w-48 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl shadow-lg opacity-0 invisible group-hover:opacity-100 group-hover:visible transition-all z-50">
                                    <a href="/index.php?route=import_csv" class="block px-4 py-3 hover:bg-gray-50 dark:hover:bg-gray-700 first:rounded-t-xl" style="text-decoration: none;">Importar CSV</a>
                                    <a href="/index.php?route=import_card_txt" class="block px-4 py-3 hover:bg-gray-50 dark:hover:bg-gray-700 last:rounded-b-xl" style="text-decoration: none;">Importar Cartão TXT</a>
                                </div>
                            </div>
                            <?php if (Auth::isAdmin()): ?>
                                <a href="/?route=users" class="nav-link">Usuários</a>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>
                <?php if (Auth::check()): ?>
                    <div class="flex items-center space-x-3">
                        <span class="text-sm text-secondary font-medium"><?= htmlspecialchars(Auth::userName()) ?></span>
                        <button id="dark-toggle" class="px-3 py-2 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors border border-gray-300 dark:border-gray-600 flex items-center gap-2">
                            <span id="theme-icon">🌙</span>
                            <span id="theme-label" class="text-xs font-semibold hidden md:inline"></span>
                        </button>
                        <form method="GET" style="display:inline;">
                            <input type="hidden" name="route" value="logout">
                            <button type="submit" class="text-sm px-4 py-2 text-red-600 hover:bg-red-50 dark:hover:bg-red-900/20 rounded-lg transition-colors font-medium">
                                Sair
                            </button>
                        </form>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </nav>

    <!-- Mensagens de sucesso/erro -->
    <?php if (isset($_SESSION['success'])): ?>
        <div class="toast success"><?= htmlspecialchars($_SESSION['success']) ?></div>
        <?php unset($_SESSION['success']); ?>
    <?php endif; ?>
    <?php if (isset($_SESSION['error'])): ?>
        <div class="toast error"><?= htmlspecialchars($_SESSION['error']) ?></div>
        <?php unset($_SESSION['error']); ?>
    <?php endif; ?>

    <!-- Conteúdo Principal com espaçamento generoso -->
    <main class="container max-w-7xl mx-auto px-6 lg:px-8 py-10">
        <?php
            $pageName = basename($name);
            $viewPath = __DIR__ . '/' . $pageName . '.php';
            if (file_exists($viewPath)) {
                include $viewPath;
            } else {
                echo '<div class="alert alert-danger">Página não encontrada</div>';
            }
        ?>
    </main>

    <!-- Scripts -->
    <script src="../assets/app.js?v=<?= time() ?>"></script>
    <script>
        // Inicializar tema no carregamento
        (function() {
            const isDarkMode = localStorage.getItem('dark') === '1';
            if (isDarkMode) {
                document.documentElement.classList.add('dark');
            } else {
                document.documentElement.classList.remove('dark');
            }
        })();

        // Função para atualizar o estado visual do botão de tema
        function updateThemeButton() {
            const isDark = localStorage.getItem('dark') === '1';
            const icon = document.getElementById('theme-icon');
            const label = document.getElementById('theme-label');
            
            if (isDark) {
                icon.textContent = '☀️';
                label.textContent = 'Light';
            } else {
                icon.textContent = '🌙';
                label.textContent = 'Dark';
            }
        }

        // Dark mode toggle
        document.getElementById('dark-toggle')?.addEventListener('click', function() {
            const isDark = document.documentElement.classList.contains('dark');
            
            if (isDark) {
                // Mudar para tema claro
                localStorage.setItem('dark', '0');
                document.documentElement.classList.remove('dark');
            } else {
                // Mudar para tema escuro
                localStorage.setItem('dark', '1');
                document.documentElement.classList.add('dark');
            }
            updateThemeButton();
        });

        // Inicializar botão no carregamento
        document.addEventListener('DOMContentLoaded', function() {
            updateThemeButton();
        });

        // Auto-fechar toasts
        document.querySelectorAll('.toast').forEach(el => {
            setTimeout(() => el.remove(), 4000);
        });

        // Confirmação de delete usando popup nativo do navegador
        window.confirmDelete = function(msg = 'Tem certeza?') {
            return window.confirm(msg);
        };
    </script>

    <style>
        /* Dark mode para cards da dashboard */
        html.dark div[style*="background-color: #ffffff"],
        html.dark div[style*="background-color: white"],
        html.dark .metric-card-simple {
            background-color: #1e293b !important;
            color: #f1f5f9 !important;
        }

        html.dark div[style*="border: 2px solid #e5e7eb"],
        html.dark div[style*="border-bottom: 1px solid #e5e7eb"] {
            border-color: #334155 !important;
        }

        html.dark h3[style*="color: #525252"],
        html.dark div[style*="color: #6b7280"],
        html.dark div[style*="color: #999"],
        html.dark div[style*="color: #374151"],
        html.dark div[style*="color: #1f2937"],
        html.dark span[style*="color: #6b7280"],
        html.dark span[style*="color: #374151"],
        html.dark span[style*="color: #1f2937"],
        html.dark .label {
            color: #cbd5e1 !important;
        }

        /* Dark mode tabelas */
        html.dark table {
            color: #f1f5f9 !important;
        }

        html.dark thead tr {
            border-color: #334155 !important;
        }

        html.dark tbody tr {
            border-color: #334155 !important;
        }

        html.dark th {
            color: #f1f5f9 !important;
            border-color: #334155 !important;
        }

        html.dark td {
            color: #f1f5f9 !important;
        }

        /* Dark mode paragrafos e spans */
        html.dark p {
            color: #cbd5e1 !important;
        }

        html.dark a {
            color: #60a5fa !important;
        }

        /* Dark mode botões */
        html.dark a[style*="background-color: #4f46e5"],
        html.dark a[style*="background-color: #10b981"],
        html.dark a[style*="background-color: #6b7280"] {
            color: white !important;
        }
    </style>
</body>
</html>
