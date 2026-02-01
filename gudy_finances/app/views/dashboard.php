<div>
    <!-- Script para Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.js"></script>

    <!-- Cabeçalho -->
    <div class="mb-12 flex items-end justify-between">
        <div class="flex flex-col items-start gap-1">
            <h1 class="text-4xl font-bold mb-1">
                <span class="dashboard-title text-slate-800 dark:text-white">Dashboard</span>
            </h1>
            <p class="text-secondary text-lg">Visão geral das suas finanças</p>
        </div>

        <!-- Filtro de mês (discreto, alinhado na mesma linha à direita) -->
        <form method="GET" action="/" class="flex items-center gap-2 text-xs text-muted -mt-5">
            <input type="hidden" name="route" value="dashboard">
            <label for="month-filter" class="text-muted">Mês:</label>
            <input
                type="month"
                id="month-filter"
                name="month"
                class="border border-gray-300 rounded-md px-2 py-1 bg-white dark:bg-gray-800 dark:border-gray-600 text-xs"
                value="<?= htmlspecialchars($selectedMonth ?? date('Y-m')) ?>"
            >
            <button
                type="submit"
                class="px-2 py-1 text-xs rounded-md border border-gray-300 bg-gray-50 hover:bg-gray-100 dark:bg-gray-800 dark:border-gray-600 dark:hover:bg-gray-700"
            >
                Aplicar
            </button>
        </form>
    </div>

    <!-- Cards de Métricas -->
    <div class="metrics-container" style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; margin-bottom: 24px; width: 65.5%; float: left;">
        <!-- 1 - Gastos este Mês -->
        <div class="metric-card-simple" style="background-color: white; border: 2px solid #e5e7eb; border-radius: 12px; padding: 25px; text-align: center; box-shadow: 0 1px 2px rgba(0,0,0,0.04);">
            <div class="label" style="font-size: 12px; margin-bottom: 13px; color: #6b7280;">Gasto Este Mês</div>
            <div class="value" style="font-size: 28px; font-weight: bold; color: #dc2626;">R$ <?= number_format($totalAmount, 2, ',', '.') ?></div>
        </div>

        <!-- 2 - Total Recebido -->
        <div class="metric-card-simple" style="background-color: white; border: 2px solid #e5e7eb; border-radius: 12px; padding: 25px; text-align: center; box-shadow: 0 1px 2px rgba(0,0,0,0.04);">
            <div class="label" style="font-size: 12px; margin-bottom: 13px; color: #6b7280;">Total Recebido</div>
            <div class="value" style="font-size: 28px; font-weight: bold; color: #059669;">R$ <?= number_format($receivedAmount, 2, ',', '.') ?></div>
        </div>

        <!-- 3 - Pendente Receber -->
        <div class="metric-card-simple" style="background-color: white; border: 2px solid #e5e7eb; border-radius: 12px; padding: 25px; text-align: center; box-shadow: 0 1px 2px rgba(0,0,0,0.04);">
            <div class="label" style="font-size: 12px; margin-bottom: 13px; color: #6b7280;">Pendente Receber</div>
            <div class="value" style="font-size: 28px; font-weight: bold; color: #d97706;">R$ <?= number_format($pendingAmount, 2, ',', '.') ?></div>
        </div>

        <!-- 4 - Gastos Mês Anterior -->
        <div class="metric-card-simple" style="background-color: white; border: 2px solid #e5e7eb; border-radius: 12px; padding: 25px; text-align: center; box-shadow: 0 1px 2px rgba(0,0,0,0.04);">
            <div class="label" style="font-size: 12px; margin-bottom: 13px; color: #6b7280;">Gastos Mês Anterior</div>
            <div class="value" style="font-size: 28px; font-weight: bold; color: #7c3aed;">R$ <?= number_format($prevAmount, 2, ',', '.') ?></div>
        </div>

        <!-- 5 - Diferença (Atual vs Anterior) -->
        <div class="metric-card-simple" style="background-color: white; border: 2px solid #e5e7eb; border-radius: 12px; padding: 25px; text-align: center; box-shadow: 0 1px 2px rgba(0,0,0,0.04);">
            <div class="label" style="font-size: 12px; margin-bottom: 13px; color: #6b7280;">Diferença (Atual vs Anterior)</div>
            <?php $diff = $totalAmount - $prevAmount; ?>
            <div class="value" style="font-size: 28px; font-weight: bold; color: <?= $diff > 0 ? '#dc2626' : '#059669' ?>;">
                <?= ($diff > 0 ? '+' : '') . number_format($diff, 2, ',', '.') ?>
            </div>
        </div>

        <!-- 6 - Saldo (inclui saldo positivo do mês anterior) -->
        <div class="metric-card-simple" style="background-color: white; border: 2px solid #e5e7eb; border-radius: 12px; padding: 25px; text-align: center; box-shadow: 0 1px 2px rgba(0,0,0,0.04);">
            <div class="label" style="font-size: 12px; margin-bottom: 13px; color: #6b7280;">Saldo</div>
            <?php 
                $netBase = $receivedAmount - $totalAmount; 
                $net = $netBase + ($carryOverBalance ?? 0); 
            ?>
            <div class="value" style="font-size: 28px; font-weight: bold; color: <?= $net >= 0 ? '#059669' : '#dc2626' ?>;">
                <?= ($net > 0 ? '+' : '') . number_format($net, 2, ',', '.') ?>
            </div>
        </div>
    </div>

    <!-- Gráficos de Pizza na Direita -->
    <div style="width: 32.35%; float: right; display: flex; flex-direction: column; gap: 20px; margin-bottom: 24px;">
        <!-- Gráfico de Despesas -->
        <div style="background-color: #ffffff; border: 2px solid #e5e7eb; border-radius: 12px; padding: 16px; box-shadow: 0 1px 2px rgba(0,0,0,0.04);">
            <h3 style="font-size: 15px; font-weight: 600; margin-bottom: 14px; color: #525252;">Despesas por Categoria</h3>
            <canvas id="expensesPieChart" style="max-height: 200px;"></canvas>
        </div>
        
        <!-- Gráfico de Receitas -->
        <div style="background-color: #ffffff; border: 2px solid #e5e7eb; border-radius: 12px; padding: 16px; box-shadow: 0 1px 2px rgba(0,0,0,0.04);">
            <h3 style="font-size: 15px; font-weight: 600; margin-bottom: 14px; color: #525252;">Receitas por Categoria</h3>
            <canvas id="receivesPieChart" style="max-height: 200px;"></canvas>
        </div>
    </div>

    <div style="clear: both;"></div>

    <!-- Grid Principal - 2 Colunas (Esquerda + Direita) -->
    <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 30px; margin-bottom: 40px;">
        
        <!-- Coluna Esquerda (2/3) -->
        <div style="margin-top: -296px;">
            <!-- Projeção de Gastos Mensais (Cartões x Outros) -->
            <div style="background-color: #ffffff; border: 2px solid #e5e7eb; border-radius: 12px; padding: 24px; box-shadow: 0 1px 2px rgba(0,0,0,0.04); margin-bottom: 24px; width: 100%; box-sizing: border-box;">
                <h3 style="font-size: 15px; font-weight: 600; margin-bottom: 6px; color: #525252;">Gastos por Mês (Cartões x Outros)</h3>
                <p style="font-size: 11px; color: #6b7280; margin-bottom: 14px;">Barras empilhadas mostram quanto você vai gastar em Cartões e em Outros em cada mês, considerando os lançamentos existentes.</p>
                <?php if (!empty($projectionMonths)): ?>
                    <canvas id="monthlyProjectionChart" style="max-height: 220px; width: 100%;"></canvas>
                <?php else: ?>
                    <p style="text-align: center; padding: 20px; color: #999; font-size: 13px;">Ainda não há dados suficientes para montar a projeção.</p>
                <?php endif; ?>
            </div>

            <!-- Gastos por Categoria - Top 5 -->
            <div style="background-color: #ffffff; border: 2px solid #e5e7eb; border-radius: 12px; padding: 24px; box-shadow: 0 1px 2px rgba(0,0,0,0.04); margin-bottom: 24px; width: 100%; box-sizing: border-box;">
                <h3 style="font-size: 15px; font-weight: 600; margin-bottom: 18px; color: #525252;">Gastos por Categoria</h3>
                <?php
                    // Considerar apenas categorias do tipo Despesas e ordenar do maior gasto para o menor
                    $expenseCategories = array_filter($categories, function($c) {
                        return ($c['tipo'] ?? 'Despesas') === 'Despesas';
                    });

                    usort($expenseCategories, function($a, $b) use ($spentByCategory) {
                        $spentA = $spentByCategory[$a['id']] ?? 0;
                        $spentB = $spentByCategory[$b['id']] ?? 0;
                        if ($spentA === $spentB) return 0;
                        return ($spentA < $spentB) ? 1 : -1; // desc
                    });
                ?>
                <?php if (empty($spentByCategory) || empty($expenseCategories)): ?>
                    <p style="text-align: center; padding: 20px; color: #999;">Nenhuma despesa registrada</p>
                <?php else: ?>
                    <div id="categoriesContainer" style="display: flex; flex-direction: column; gap: 15px;">
                        <?php foreach ($expenseCategories as $idx => $cat): ?>
                            <?php $spent = $spentByCategory[$cat['id']] ?? 0; ?>
                            <?php $budget = $budgets[$cat['id']] ?? null; ?>
                            <?php
                                $percentage = 0;
                                $barColor = !empty($cat['cor']) ? $cat['cor'] : 'linear-gradient(90deg, #4f46e5, #06b6d4)';
                                $available = null;

                                if ($budget) {
                                    $available = $budget['valor'] - $spent;

                                    // Percentual consumido
                                    $rawPercent = $budget['valor'] > 0 ? ($spent / $budget['valor']) * 100 : 0;
                                    $percentage = max(0, min(100, $rawPercent));

                                    // Se estourou o orçamento (maior que o valor), barra cheia e vermelha
                                    if ($spent > $budget['valor']) {
                                        $percentage = 100;
                                        $barColor = '#ef4444';
                                    }

                                    // Se estiver efetivamente em 100% (arredondado), garantir 100% com cor da categoria
                                    if (round($rawPercent, 2) === 100.00 && $spent <= $budget['valor']) {
                                        $percentage = 100;
                                        // mantém $barColor da categoria (não vermelho)
                                    }
                                }
                            ?>
                            <div class="category-item <?= $idx >= 5 ? 'category-extra' : '' ?>" style="display: flex; flex-direction: column; gap: 8px; padding-bottom: 15px; border-bottom: 1px solid #e5e7eb;">
                                <div style="display: flex; justify-content: space-between; align-items: center;">
                                    <span style="font-weight: 600; font-size: 14px; color: #374151;"><?= htmlspecialchars($cat['nome']) ?></span>
                                    <span style="font-weight: bold; font-size: 16px; color: #1f2937;">R$ <?= number_format($spent, 2, ',', '.') ?></span>
                                </div>
                                <div style="width: 100%; height: 10px; background-color: #e5e7eb; border-radius: 6px; overflow: hidden; box-shadow: 0 1px 2px rgba(0,0,0,0.05);">
                                    <div style="height: 100%; width: <?= $percentage ?>%; background: <?= $barColor ?>; transition: width 0.3s ease;"></div>
                                </div>
                                <?php if ($budget): ?>
                                    <div style="display: flex; justify-content: space-between; align-items: center; font-size: 12px;">
                                        <span style="color: #6b7280;">
                                            Orçamento: R$ <?= number_format($budget['valor'], 2, ',', '.') ?>
                                        </span>
                                        <?php if ($available !== null): ?>
                                            <span style="margin-left: 8px; font-weight: 600; color: <?= $available >= 0 ? '#16a34a' : '#b91c1c' ?>;">
                                                <?= $available >= 0 ? 'Disponível: R$ ' : 'Excedido: R$ ' ?>
                                                <?= number_format(abs($available), 2, ',', '.') ?>
                                            </span>
                                        <?php endif; ?>
                                        <?php if ($spent > $budget['valor']): ?>
                                            <span style="background-color: #fee2e2; color: #991b1b; padding: 2px 8px; border-radius: 4px; font-weight: 600;">⚠️ Estourado</span>
                                        <?php endif; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <?php if (count($expenseCategories) > 5): ?>
                        <div style="text-align: center; margin-top: 16px; padding-top: 16px; border-top: 1px solid #e5e7eb;">
                            <button onclick="toggleCategories()" id="toggleCategoriesBtn" style="font-size: 14px; font-weight: 500; color: #4f46e5; text-decoration: none; cursor: pointer; background: none; border: none; padding: 0;">
                                Ver Mais →
                            </button>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>

            <!-- Alertas de Orçamento -->
            <?php if (!empty($budgetAlerts)): ?>
                <div style="background-color: #fee2e2; border: 2px solid #e5e7eb; border-radius: 12px; padding: 24px; margin-bottom: 24px; box-shadow: 0 1px 2px rgba(0,0,0,0.04);">
                    <h4 style="font-weight: 600; font-size: 15px; margin-bottom: 16px; color: #991b1b;">⚠️ Orçamentos Estourados</h4>
                    <ul style="display: flex; flex-direction: column; gap: 12px;">
                        <?php foreach ($budgetAlerts as $alert): ?>
                            <?php
                                $cat = null;
                                foreach ($categories as $c) {
                                    if ($c['id'] == $alert['categoria_id']) {
                                        $cat = $c;
                                        break;
                                    }
                                }
                            ?>
                            <li style="font-size: 13px; color: #991b1b;">
                                <span style="font-weight: 600;"><?= htmlspecialchars($cat['nome'] ?? ('Categoria ' . $alert['categoria_id'])) ?></span>
                                <br/>
                                <span style="font-size: 12px; opacity: 0.85;">
                                    Gasto: R$ <?= number_format($alert['gasto'] ?? 0, 2, ',', '.') ?> / 
                                    Limite: R$ <?= number_format($alert['valor'], 2, ',', '.') ?>
                                </span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <!-- Últimas Despesas - Top 5 -->
            <div style="background-color: #ffffff; border: 2px solid #e5e7eb; border-radius: 12px; padding: 24px; box-shadow: 0 1px 2px rgba(0,0,0,0.04); margin-bottom: 24px; width: calc(100% + 1px);">
                <h3 style="font-size: 15px; font-weight: 600; color: #525252; margin-bottom: 18px;">Últimas Despesas</h3>
                <?php if (empty($expenses)): ?>
                    <p style="color: #6b7280; text-align: center; padding: 32px 0;">Nenhuma despesa este mês</p>
                <?php else: ?>
                    <div style="overflow-x: auto; margin-bottom: 16px;">
                        <table style="width: 100%; border-collapse: collapse;">
                            <thead>
                                <tr style="border-bottom: 2px solid #e5e7eb;">
                                    <th style="text-align: left; padding: 12px 0; font-weight: 600; color: #374151;">Data</th>
                                    <th style="text-align: left; padding: 12px 0; font-weight: 600; color: #374151;">Descrição</th>
                                    <th style="text-align: left; padding: 12px 0; font-weight: 600; color: #374151;">Categoria</th>
                                    <th style="text-align: right; padding: 12px 0; font-weight: 600; color: #374151;">Valor</th>
                                    <th style="text-align: center; padding: 12px 0; font-weight: 600; color: #374151;">Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach (array_slice($expenses, 0, 5) as $exp): ?>
                                    <tr style="border-bottom: 1px solid #e5e7eb;">
                                        <td style="padding: 12px 0; font-weight: 500; color: #1f2937;"><?= date('d/m', strtotime($exp['data'])) ?></td>
                                        <td style="padding: 12px 0;">
                                            <p style="font-weight: 500; color: #1f2937;"><?= htmlspecialchars($exp['descricao']) ?></p>
                                            <?php if ($exp['cartao_nome']): ?>
                                                <p style="font-size: 12px; color: #6b7280;"><?= htmlspecialchars($exp['cartao_nome']) ?></p>
                                            <?php endif; ?>
                                        </td>
                                        <td style="padding: 12px 0; font-size: 14px; color: #1f2937;">
                                            <?= htmlspecialchars($exp['categoria_nome'] ?? 'Sem categoria') ?>
                                        </td>
                                        <td style="padding: 12px 0; text-align: right; font-weight: bold;">R$ <?= number_format($exp['valor'], 2, ',', '.') ?></td>
                                        <td style="padding: 12px 0; text-align: center;">
                                            <?php if ($exp['pago']): ?>
                                                <span style="background-color: #dcfce7; color: #166534; padding: 4px 8px; border-radius: 4px; font-size: 12px; font-weight: 600;">✓ Pago</span>
                                            <?php else: ?>
                                                <span style="background-color: #fef08a; color: #854d0e; padding: 4px 8px; border-radius: 4px; font-size: 12px; font-weight: 600;">⏳ Pendente</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <div style="text-align: center; padding-top: 12px; border-top: 1px solid #e5e7eb;">
                        <a href="/?route=expenses" style="font-size: 14px; font-weight: 500; color: #4f46e5; text-decoration: none;">
                            Ver Mais →
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Sidebar Direita (1/3) -->
        <div>
            <!-- Cartões -->
            <div style="background-color: #ffffff; border: 2px solid #e5e7eb; border-radius: 12px; padding: 24px; margin-bottom: 24px; box-shadow: 0 1px 2px rgba(0,0,0,0.04);">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 18px;">
                    <h3 style="font-weight: 600; font-size: 15px; color: #525252;">Cartões</h3>
                    <a href="/?route=cards" style="font-size: 14px; font-weight: 500; color: #4f46e5; text-decoration: none;">
                        Ver todos →
                    </a>
                </div>
                
                <?php if (empty($cards)): ?>
                    <p style="font-size: 14px; color: #9ca3af; text-align: center; padding: 16px 0;">Nenhum cartão cadastrado</p>
                <?php else: ?>
                    <div style="display: flex; flex-direction: column; gap: 12px;">
                        <?php foreach (array_slice($cards, 0, 3) as $card): ?>
                            <div style="padding: 16px; background: linear-gradient(135deg, rgba(79, 70, 229, 0.05) 0%, rgba(6, 182, 212, 0.05) 100%); border-radius: 8px; border: 1px solid #e5e7eb;">
                                <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 8px;">
                                    <p style="font-weight: bold; font-size: 14px; color: #1f2937;"><?= htmlspecialchars($card['nome']) ?></p>
                                    <span style="font-size: 20px;">💳</span>
                                </div>
                                <p style="font-size: 12px; color: #6b7280; margin-bottom: 4px;">
                                    <?= htmlspecialchars($card['bandeira'] ?? 'Cartão') ?> • Final <?= htmlspecialchars($card['final'] ?? '****') ?>
                                </p>
                                <p style="font-size: 14px; font-weight: 600; color: #4f46e5;">
                                    Limite: R$ <?= number_format($card['limite'], 2, ',', '.') ?>
                                </p>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Ações Rápidas -->
            <div style="background-color: #ffffff; border: 2px solid #e5e7eb; border-radius: 12px; padding: 24px; box-shadow: 0 1px 2px rgba(0,0,0,0.04);">
                <h3 style="font-weight: 600; font-size: 15px; margin-bottom: 18px; color: #525252;">Ações Rápidas</h3>
                <div style="display: flex; flex-direction: column; gap: 12px;">
                    <button onclick="openNewExpenseModal()" style="background-color: #4f46e5; color: white; padding: 12px 16px; border-radius: 6px; text-align: center; font-weight: 500; transition: background-color 0.2s ease; display: block; border: none; cursor: pointer;">
                        ➕ Nova Despesa
                    </button>
                    <button onclick="openNewReceiveModal()" style="background-color: #10b981; color: white; padding: 12px 16px; border-radius: 6px; text-align: center; font-weight: 500; transition: background-color 0.2s ease; display: block; border: none; cursor: pointer;">
                        ➕ Nova Receita
                    </button>
                </div>
            </div>

            <!-- Modal Nova Despesa -->
            <div id="expenseModal" style="display: none; position: fixed; top: 0; left: 0; right: 0; bottom: 0; background-color: rgba(0, 0, 0, 0.5); z-index: 1000; justify-content: center; align-items: center; padding: 20px;">
                <div style="background-color: #ffffff; border-radius: 8px; padding: 32px; max-width: 800px; width: 100%; max-height: 90vh; overflow-y: auto; box-shadow: 0 10px 25px rgba(0,0,0,0.2);">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px;">
                        <h2 style="font-size: 24px; font-weight: bold; color: #1f2937;">Adicionar Despesa</h2>
                        <button onclick="closeNewExpenseModal()" style="background: none; border: none; font-size: 28px; cursor: pointer; color: #6b7280;">✕</button>
                    </div>

                    <form id="expenseForm" method="POST" action="/?route=expenses" style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 16px;">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf ?? '') ?>">


                        <div>
                            <label style="display: block; font-size: 14px; font-weight: 500; margin-bottom: 8px; color: #374151;">Descrição *</label>
                            <input type="text" name="descricao" required style="width: 100%; padding: 10px; border: 1px solid #e5e7eb; border-radius: 6px; font-family: inherit;" placeholder="Digite a descrição">
                        </div>

                        <div>
                            <label style="display: block; font-size: 14px; font-weight: 500; margin-bottom: 8px; color: #374151;">Valor *</label>
                            <input type="number" name="valor" step="0.01" required oninput="atualizarModalVisualizacaoParcelas()" style="width: 100%; padding: 10px; border: 1px solid #e5e7eb; border-radius: 6px; font-family: inherit;" placeholder="0.00">
                        </div>

                        <div>
                            <label style="display: block; font-size: 14px; font-weight: 500; margin-bottom: 8px; color: #374151;">Data *</label>
                            <input type="date" name="data" value="<?= date('Y-m-d') ?>" required style="width: 100%; padding: 10px; border: 1px solid #e5e7eb; border-radius: 6px; font-family: inherit;">
                        </div>

                        <div>
                            <label style="display: block; font-size: 14px; font-weight: 500; margin-bottom: 8px; color: #374151;">Categoria</label>
                            <select name="categoria_id" style="width: 100%; padding: 10px; border: 1px solid #e5e7eb; border-radius: 6px; font-family: inherit;">
                                <option value="">Sem categoria</option>
                                <?php if (!empty($categories)): ?>
                                    <?php foreach ($categories as $c): ?>
                                        <?php if ($c['tipo'] === 'Despesas' || empty($c['tipo'])): ?>
                                            <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['nome']) ?></option>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </select>
                        </div>

                        <div>
                            <label style="display: block; font-size: 14px; font-weight: 500; margin-bottom: 8px; color: #374151;">Cartão</label>
                            <select name="cartao_id" id="modalCartaoId" onchange="toggleModalParcelas()" style="width: 100%; padding: 10px; border: 1px solid #e5e7eb; border-radius: 6px; font-family: inherit;">
                                <option value="">Sem cartão</option>
                                <?php if (!empty($cards)): ?>
                                    <?php foreach ($cards as $c): ?>
                                        <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['nome']) ?></option>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </select>
                        </div>

                        <div id="modalNumParcelasContainer" style="display: none;">
                            <label style="display: block; font-size: 14px; font-weight: 500; margin-bottom: 8px; color: #374151;">Qtd Parcelas</label>
                            <input type="number" id="modalNumParcelas" name="num_parcelas" min="1" max="12" value="1" oninput="atualizarModalVisualizacaoParcelas()" style="width: 100%; padding: 10px; border: 1px solid #e5e7eb; border-radius: 6px; font-family: inherit;">
                            <div id="modalParcelasPreview" style="font-size: 12px; color: #6b7280; margin-top: 8px;"></div>
                        </div>

                        <div style="grid-column: 1 / -1;">
                            <label style="display: block; font-size: 14px; font-weight: 500; margin-bottom: 8px; color: #374151;">Observação</label>
                            <input type="text" name="observacao" style="width: 100%; padding: 10px; border: 1px solid #e5e7eb; border-radius: 6px; font-family: inherit;" placeholder="Adicionar observação (opcional)">
                        </div>

                        <div style="display: flex; gap: 12px; align-items: center;">
                            <label style="display: flex; align-items: center; gap: 8px; cursor: pointer;">
                                <input type="checkbox" name="pago" value="1" style="width: 18px; height: 18px; cursor: pointer;">
                                <span style="font-size: 14px; color: #374151;">Pago</span>
                            </label>
                        </div>

                        <div style="display: flex; gap: 12px; align-items: center;">
                            <label style="display: flex; align-items: center; gap: 8px; cursor: pointer;">
                                <input type="checkbox" name="recorrente" value="1" style="width: 18px; height: 18px; cursor: pointer;">
                                <span style="font-size: 14px; color: #374151;">Recorrente (12 meses)</span>
                            </label>
                        </div>

                        <div style="grid-column: 1 / -1; display: flex; gap: 12px; margin-top: 16px;">
                            <button type="submit" style="flex: 1; background-color: #10b981; color: white; padding: 12px 16px; border-radius: 6px; border: none; font-weight: 600; cursor: pointer; transition: background-color 0.2s ease;">
                                ✓ Salvar Despesa
                            </button>
                            <button type="button" onclick="closeNewExpenseModal()" style="flex: 1; background-color: #6b7280; color: white; padding: 12px 16px; border-radius: 6px; border: none; font-weight: 600; cursor: pointer; transition: background-color 0.2s ease;">
                                ✕ Cancelar
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Modal Nova Receita -->
            <div id="receiveModal" style="display: none; position: fixed; top: 0; left: 0; right: 0; bottom: 0; background-color: rgba(0, 0, 0, 0.5); z-index: 1000; justify-content: center; align-items: center; padding: 20px;">
                <div style="background-color: #ffffff; border-radius: 8px; padding: 32px; max-width: 800px; width: 100%; max-height: 90vh; overflow-y: auto; box-shadow: 0 10px 25px rgba(0,0,0,0.2);">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px;">
                        <h2 style="font-size: 24px; font-weight: bold; color: #1f2937;">Adicionar Receita</h2>
                        <button onclick="closeNewReceiveModal()" style="background: none; border: none; font-size: 28px; cursor: pointer; color: #6b7280;">✕</button>
                    </div>

                    <form id="receiveForm" method="POST" action="/?route=receives" style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 16px;">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf ?? '') ?>">

                        <div>
                            <label style="display: block; font-size: 14px; font-weight: 500; margin-bottom: 8px; color: #374151;">Descrição *</label>
                            <input type="text" name="descricao" required style="width: 100%; padding: 10px; border: 1px solid #e5e7eb; border-radius: 6px; font-family: inherit;" placeholder="Digite a descrição">
                        </div>

                        <div>
                            <label style="display: block; font-size: 14px; font-weight: 500; margin-bottom: 8px; color: #374151;">Valor *</label>
                            <input type="number" name="valor" step="0.01" required style="width: 100%; padding: 10px; border: 1px solid #e5e7eb; border-radius: 6px; font-family: inherit;" placeholder="0.00">
                        </div>

                        <div>
                            <label style="display: block; font-size: 14px; font-weight: 500; margin-bottom: 8px; color: #374151;">Data *</label>
                            <input type="date" name="data" value="<?= date('Y-m-d') ?>" required style="width: 100%; padding: 10px; border: 1px solid #e5e7eb; border-radius: 6px; font-family: inherit;">
                        </div>

                        <div>
                            <label style="display: block; font-size: 14px; font-weight: 500; margin-bottom: 8px; color: #374151;">Categoria</label>
                            <select name="categoria_id" style="width: 100%; padding: 10px; border: 1px solid #e5e7eb; border-radius: 6px; font-family: inherit;">
                                <option value="">Sem categoria</option>
                                <?php if (!empty($categories)): ?>
                                    <?php foreach ($categories as $c): ?>
                                        <?php if ($c['tipo'] === 'Receitas'): ?>
                                            <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['nome']) ?></option>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </select>
                        </div>

                        <div style="grid-column: 1 / -1;">
                            <label style="display: block; font-size: 14px; font-weight: 500; margin-bottom: 8px; color: #374151;">Observação</label>
                            <input type="text" name="observacao" style="width: 100%; padding: 10px; border: 1px solid #e5e7eb; border-radius: 6px; font-family: inherit;" placeholder="Adicionar observação (opcional)">
                        </div>

                        <div style="display: flex; gap: 12px; align-items: center;">
                            <label style="display: flex; align-items: center; gap: 8px; cursor: pointer;">
                                <input type="checkbox" name="recebido" value="1" style="width: 18px; height: 18px; cursor: pointer;">
                                <span style="font-size: 14px; color: #374151;">Recebido</span>
                            </label>
                        </div>

                        <div style="display: flex; gap: 12px; align-items: center;">
                            <label style="display: flex; align-items: center; gap: 8px; cursor: pointer;">
                                <input type="checkbox" name="recorrente" value="1" style="width: 18px; height: 18px; cursor: pointer;">
                                <span style="font-size: 14px; color: #374151;">Recorrente (12 meses)</span>
                            </label>
                        </div>

                        <div style="grid-column: 1 / -1; display: flex; gap: 12px; margin-top: 16px;">
                            <button type="submit" style="flex: 1; background-color: #10b981; color: white; padding: 12px 16px; border-radius: 6px; border: none; font-weight: 600; cursor: pointer; transition: background-color 0.2s ease;">
                                ✓ Salvar Receita
                            </button>
                            <button type="button" onclick="closeNewReceiveModal()" style="flex: 1; background-color: #6b7280; color: white; padding: 12px 16px; border-radius: 6px; border: none; font-weight: 600; cursor: pointer; transition: background-color 0.2s ease;">
                                ✕ Cancelar
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

<style>
    /* Dark mode para modal de despesa */
    html.dark #expenseModal > div {
        background-color: #1e293b !important;
    }

    html.dark #expenseModal h2 {
        color: #f1f5f9 !important;
    }

    html.dark #expenseModal label {
        color: #cbd5e1 !important;
    }

    html.dark #expenseModal input[type="text"],
    html.dark #expenseModal input[type="number"],
    html.dark #expenseModal input[type="date"],
    html.dark #expenseModal select {
        background-color: #334155 !important;
        color: #f1f5f9 !important;
        border-color: #475569 !important;
    }

    html.dark #expenseModal input[type="text"]::placeholder,
    html.dark #expenseModal input[type="number"]::placeholder,
    html.dark #expenseModal input[type="date"]::placeholder {
        color: #94a3b8 !important;
    }

    html.dark #expenseModal input[type="checkbox"] {
        border-color: #475569 !important;
        background-color: #334155 !important;
    }

    html.dark #expenseModal button[type="submit"] {
        background-color: #10b981 !important;
    }

    html.dark #expenseModal button[type="submit"]:hover {
        background-color: #059669 !important;
    }

    html.dark #expenseModal button[type="button"] {
        background-color: #6b7280 !important;
    }

    html.dark #expenseModal button[type="button"]:hover {
        background-color: #4b5563 !important;
    }

    html.dark #expenseModal button[onclick*="close"] {
        color: #cbd5e1 !important;
    }

    /* Dark mode para modal de receita */
    html.dark #receiveModal > div {
        background-color: #1e293b !important;
    }

    html.dark #receiveModal h2 {
        color: #f1f5f9 !important;
    }

    html.dark #receiveModal label {
        color: #cbd5e1 !important;
    }

    html.dark #receiveModal input[type="text"],
    html.dark #receiveModal input[type="number"],
    html.dark #receiveModal input[type="date"],
    html.dark #receiveModal select {
        background-color: #334155 !important;
        color: #f1f5f9 !important;
        border-color: #475569 !important;
    }

    html.dark #receiveModal input[type="text"]::placeholder,
    html.dark #receiveModal input[type="number"]::placeholder,
    html.dark #receiveModal input[type="date"]::placeholder {
        color: #94a3b8 !important;
    }

    html.dark #receiveModal input[type="checkbox"] {
        border-color: #475569 !important;
        background-color: #334155 !important;
    }

    html.dark #receiveModal button[type="submit"] {
        background-color: #10b981 !important;
    }

    html.dark #receiveModal button[type="submit"]:hover {
        background-color: #059669 !important;
    }

    html.dark #receiveModal button[type="button"] {
        background-color: #6b7280 !important;
    }

    html.dark #receiveModal button[type="button"]:hover {
        background-color: #4b5563 !important;
    }

    html.dark #receiveModal button[onclick*="close"] {
        color: #cbd5e1 !important;
    }

    /* Estilos para categorias extras */
    .category-extra {
        display: none !important;
    }

    .category-extra.visible {
        display: flex !important;
    }
</style>

<script>
let categoriesExpanded = false;

function toggleCategories() {
    const extras = document.querySelectorAll('.category-extra');
    const btn = document.getElementById('toggleCategoriesBtn');
    
    if (categoriesExpanded) {
        extras.forEach(el => el.classList.remove('visible'));
        btn.textContent = 'Ver Mais →';
        categoriesExpanded = false;
    } else {
        extras.forEach(el => el.classList.add('visible'));
        btn.textContent = 'Ver Menos ↑';
        categoriesExpanded = true;
    }
}

function toggleModalParcelas() {
    const cartaoId = document.getElementById('modalCartaoId').value;
    const numParcelasContainer = document.getElementById('modalNumParcelasContainer');
    
    if (cartaoId) {
        numParcelasContainer.style.display = 'block';
        atualizarModalVisualizacaoParcelas();
    } else {
        numParcelasContainer.style.display = 'none';
    }
}

function atualizarModalVisualizacaoParcelas() {
    const valor = parseFloat(document.querySelector('#expenseForm input[name="valor"]').value) || 0;
    const numParcelas = parseInt(document.getElementById('modalNumParcelas').value) || 1;
    
    if (numParcelas === 1) {
        document.getElementById('modalParcelasPreview').textContent = '';
    } else {
        const valorParcela = (valor / numParcelas).toFixed(2);
        let preview = `${numParcelas}x de R$ ${valorParcela.replace('.', ',')}`;
        document.getElementById('modalParcelasPreview').textContent = preview;
    }
}

function openNewExpenseModal() {
    document.getElementById('expenseModal').style.display = 'flex';
    toggleModalParcelas();
}

function closeNewExpenseModal() {
    document.getElementById('expenseModal').style.display = 'none';
    document.getElementById('expenseForm').reset();
    toggleModalParcelas();
}

// Antes de submeter, garantir que usar_parcelamento seja enviado
document.getElementById('expenseForm').addEventListener('submit', function(e) {
    const cartaoId = document.getElementById('modalCartaoId').value;
    const numParcelas = document.getElementById('modalNumParcelas').value || 1;
    
    // Se tem cartão, adicionar campo de parcelamento
    if (cartaoId) {
        // Verificar se já existe o campo
        if (!document.querySelector('input[name="usar_parcelamento"]')) {
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'usar_parcelamento';
            input.value = '1';
            this.appendChild(input);
        }
    }
});

// Fechar modal ao clicar fora dele
document.getElementById('expenseModal').addEventListener('click', function(e) {
    if (e.target === this) {
        closeNewExpenseModal();
    }
});

// Fechar modal com ESC
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        closeNewExpenseModal();
    }
});

function openNewReceiveModal() {
    document.getElementById('receiveModal').style.display = 'flex';
}

function closeNewReceiveModal() {
    document.getElementById('receiveModal').style.display = 'none';
    document.getElementById('receiveForm').reset();
}

// Antes de submeter receita, garantir dados válidos
document.getElementById('receiveForm').addEventListener('submit', function(e) {
    // Verificar se tem descrição e valor
    const descricao = this.querySelector('input[name="descricao"]').value.trim();
    const valor = parseFloat(this.querySelector('input[name="valor"]').value);
    const data = this.querySelector('input[name="data"]').value;
    const csrfToken = this.querySelector('input[name="csrf_token"]').value;
    
    console.log('Formulário de Receita Submetido:', {
        descricao, valor, data, csrfToken: csrfToken ? 'OK' : 'VAZIO'
    });
    
    if (!descricao || !valor || valor <= 0 || !data) {
        e.preventDefault();
        alert('Por favor, preencha todos os campos obrigatórios (Descrição, Valor e Data)');
        return false;
    }
    
    // Se passou na validação, deixar submeter normalmente
    return true;
});

// Fechar modal de receita ao clicar fora dele
document.getElementById('receiveModal').addEventListener('click', function(e) {
    if (e.target === this) {
        closeNewReceiveModal();
    }
});

// Gráficos e Projeções
document.addEventListener('DOMContentLoaded', function() {
    // Projeção de gastos mensais (Cartões x Outros)
    const projectionData = <?= json_encode($projectionMonths ?? []) ?>;

    if (projectionData.length > 0 && document.getElementById('monthlyProjectionChart')) {
        const labels = projectionData.map(item => item.label);
        const isFutureFlags = projectionData.map(item => item.is_future ? 1 : 0);

        // Cada mês terá barras empilhadas (Cartões + Outros) em valores reais (R$)
        // e uma linha com o total de orçamento planejado para aquele mês (soma de todas as categorias).
        const cardsValues = projectionData.map(item => item.cards || 0);
        const othersValues = projectionData.map(item => item.others || 0);

        const ctx = document.getElementById('monthlyProjectionChart').getContext('2d');
        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: labels,
                datasets: [
                    {
                        label: 'Cartões',
                        data: cardsValues,
                        backgroundColor: 'rgba(59, 130, 246, 0.8)',
                        borderColor: 'rgba(37, 99, 235, 1)',
                        borderWidth: 1,
                        stack: 'gastos'
                    },
                    {
                        label: 'Outros',
                        data: othersValues,
                        backgroundColor: 'rgba(16, 185, 129, 0.8)',
                        borderColor: 'rgba(5, 150, 105, 1)',
                        borderWidth: 1,
                        stack: 'gastos'
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    x: {
                        stacked: true,
                        ticks: {
                            font: { size: 10 },
                            color: '#4b5563'
                        },
                        grid: { display: false }
                    },
                    y: {
                        stacked: true,
                        ticks: {
                            font: { size: 10 },
                            color: '#4b5563',
                            callback: function(value) {
                                return 'R$ ' + value.toLocaleString('pt-BR', { minimumFractionDigits: 0, maximumFractionDigits: 0 });
                            }
                        },
                        grid: {
                            color: 'rgba(209, 213, 219, 0.5)',
                            borderDash: [4, 4]
                        }
                    }
                },
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            font: { size: 11, weight: '500' },
                            usePointStyle: true,
                            pointStyle: 'rectRounded',
                            color: '#6b7280'
                        }
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                const label = context.dataset.label || '';
                                const index = context.dataIndex;
                                const item = projectionData[index];
                                const value = context.parsed.y || 0;

                                if (label === 'Cartões') {
                                    return 'Cartões: R$ ' + value.toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                                }
                                if (label === 'Outros') {
                                    return 'Outros: R$ ' + value.toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                                }
                                return label + ': R$ ' + value.toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                            },
                            afterBody: function(context) {
                                if (!context || !context.length) return '';
                                const index = context[0].dataIndex;
                                const isFuture = isFutureFlags[index] === 1;
                                return isFuture ? '\n(Projeção)' : '\n(Realizado)';
                            }
                        }
                    }
                }
            }
        });
    }

    // Dados de despesas por categoria
    const expensesData = <?= json_encode($spentByCategory ?? []) ?>;
    const categoriesData = <?= json_encode($categories ?? []) ?>;
    
    // Preparar dados para gráfico de despesas
    const expenseLabels = [];
    const expenseValues = [];
    const expenseColors = [];
    
    categoriesData.forEach(cat => {
        if (cat['tipo'] === 'Despesas' || !cat['tipo']) {
            const spent = expensesData[cat['id']] || 0;
            if (spent > 0) {
                expenseLabels.push(cat['nome']);
                expenseValues.push(spent);
                expenseColors.push(cat['cor'] || '#3b82f6');
            }
        }
    });
    
    // Criar gráfico de despesas se houver dados
    if (expenseLabels.length > 0 && document.getElementById('expensesPieChart')) {
        const expensesCtx = document.getElementById('expensesPieChart').getContext('2d');
        new Chart(expensesCtx, {
            type: 'doughnut',
            data: {
                labels: expenseLabels,
                datasets: [{
                    data: expenseValues,
                    backgroundColor: expenseColors,
                    borderColor: 'transparent',
                    borderWidth: 0
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            font: {
                                size: 11,
                                weight: '500',
                                family: "'Arial', sans-serif"
                            },
                            padding: 12,
                            usePointStyle: true,
                            pointStyle: 'circle',
                            color: '#6b7280'
                        }
                    },
                    tooltip: {
                        enabled: true,
                        mode: 'index',
                        intersect: false,
                        position: 'nearest',
                        padding: 12,
                        backgroundColor: 'rgba(0, 0, 0, 0.85)',
                        titleFont: {
                            size: 12,
                            weight: 'bold'
                        },
                        bodyFont: {
                            size: 12
                        },
                        displayColors: true,
                        borderColor: 'rgba(255, 255, 255, 0.15)',
                        borderWidth: 1,
                        caretPadding: 10,
                        callbacks: {
                            label: function(context) {
                                const value = context.parsed.y || context.parsed;
                                return 'R$ ' + value.toLocaleString('pt-BR', {minimumFractionDigits: 2, maximumFractionDigits: 2});
                            }
                        }
                    }
                }
            }
        });
    }
    
    // Preparar dados para gráfico de receitas (usando dados do banco)
    // Para isso, precisamos calcular as receitas por categoria
    const receives = <?= json_encode($receives ?? []) ?>;
    const receivesByCategory = {};
    
    receives.forEach(rec => {
        const catId = rec['categoria_id'];
        if (catId) {
            receivesByCategory[catId] = (receivesByCategory[catId] || 0) + rec['valor'];
        }
    });
    
    // Preparar dados para gráfico de receitas
    const receiveLabels = [];
    const receiveValues = [];
    const receiveColors = [];
    
    categoriesData.forEach(cat => {
        if (cat['tipo'] === 'Receitas') {
            const received = receivesByCategory[cat['id']] || 0;
            if (received > 0) {
                receiveLabels.push(cat['nome']);
                receiveValues.push(received);
                receiveColors.push(cat['cor'] || '#10b981');
            }
        }
    });
    
    // Criar gráfico de receitas se houver dados
    if (receiveLabels.length > 0 && document.getElementById('receivesPieChart')) {
        const receivesCtx = document.getElementById('receivesPieChart').getContext('2d');
        new Chart(receivesCtx, {
            type: 'doughnut',
            data: {
                labels: receiveLabels,
                datasets: [{
                    data: receiveValues,
                    backgroundColor: receiveColors,
                    borderColor: 'transparent',
                    borderWidth: 0
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            font: {
                                size: 11,
                                weight: '500',
                                family: "'Arial', sans-serif"
                            },
                            padding: 12,
                            usePointStyle: true,
                            pointStyle: 'circle',
                            color: '#6b7280'
                        }
                    },
                    tooltip: {
                        enabled: true,
                        mode: 'index',
                        intersect: false,
                        position: 'nearest',
                        padding: 12,
                        backgroundColor: 'rgba(0, 0, 0, 0.85)',
                        titleFont: {
                            size: 12,
                            weight: 'bold'
                        },
                        bodyFont: {
                            size: 12
                        },
                        displayColors: true,
                        borderColor: 'rgba(255, 255, 255, 0.15)',
                        borderWidth: 1,
                        caretPadding: 10,
                        callbacks: {
                            label: function(context) {
                                const value = context.parsed.y || context.parsed;
                                return 'R$ ' + value.toLocaleString('pt-BR', {minimumFractionDigits: 2, maximumFractionDigits: 2});
                            }
                        }
                    }
                }
            }
        });
    }
});
</script>