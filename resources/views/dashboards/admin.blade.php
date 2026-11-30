<x-app-layout>
    @php
        $money = fn ($value) => 'R$ ' . number_format((float) $value, 2, ',', '.');
        $kpiCards = [
            [
                'label' => 'Recebido no período',
                'value' => $kpis['received']['value'],
                'previous' => $kpis['received']['previous'],
                'description' => 'Baixas concluídas no período selecionado',
                'border_class' => 'border-t-emerald-500',
                'increase_is_good' => true,
            ],
            [
                'label' => 'Despesas pagas',
                'value' => $kpis['paid']['value'],
                'previous' => $kpis['paid']['previous'],
                'description' => 'Pagamentos concluídos no período',
                'border_class' => 'border-t-rose-500',
                'increase_is_good' => false,
            ],
            [
                'label' => 'Saldo operacional',
                'value' => $kpis['balance']['value'],
                'previous' => $kpis['balance']['previous'],
                'description' => 'Recebido menos pago; fluxo de caixa, não lucro contábil',
                'border_class' => 'border-t-blue-500',
                'increase_is_good' => true,
                'amount_delta' => true,
            ],
            [
                'label' => 'Em atraso a receber',
                'value' => $kpis['overdue']['value'],
                'previous' => null,
                'description' => $kpis['overdue']['count'] . ' parcelas vencidas em aberto',
                'border_class' => 'border-t-amber-500',
            ],
            [
                'label' => 'Ticket médio por OS concluída',
                'value' => $kpis['average_ticket']['value'],
                'previous' => $kpis['average_ticket']['previous'],
                'description' => 'Considera a data de entrega',
                'border_class' => 'border-t-violet-500',
                'increase_is_good' => true,
            ],
        ];
    @endphp

    <div class="space-y-6">
        <section class="flex flex-col gap-5 rounded-2xl border border-orange-100 bg-gradient-to-r from-white via-orange-50 to-white p-6 text-slate-900 shadow-sm dark:border-slate-700 dark:from-slate-900 dark:via-slate-800 dark:to-slate-900 dark:text-white sm:flex-row sm:items-center sm:justify-between">
            <div>
                <p class="text-sm font-semibold uppercase tracking-[0.18em] text-orange-700 dark:text-orange-300">Visão de gestão</p>
                <h1 class="mt-2 text-2xl font-bold sm:text-3xl">Painel da oficina</h1>
                <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">Indicadores de caixa, operação e relacionamento com clientes.</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('service-orders.create') }}" class="rounded-lg bg-orange-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-orange-500">
                    Nova ordem de serviço
                </a>
                <a href="{{ route('accounts-receivable.create') }}" class="rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-100 dark:border-slate-500 dark:text-white dark:hover:bg-slate-700">
                    Nova conta a receber
                </a>
                <a href="{{ route('accounts-payable.create') }}" class="rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-100 dark:border-slate-500 dark:text-white dark:hover:bg-slate-700">
                    Nova conta a pagar
                </a>
            </div>
        </section>

        <section class="rounded-2xl border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-700 dark:bg-gray-800 sm:p-5 lg:sticky lg:top-0 lg:z-30 lg:bg-white/95 lg:backdrop-blur dark:lg:bg-gray-800/95">
            <form method="GET" action="{{ route('painel') }}" class="grid grid-cols-1 items-end gap-3 sm:grid-cols-2 lg:grid-cols-5">
                <div>
                    <label for="period" class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-300">Período</label>
                    <select id="period" name="period" class="w-full rounded-lg border-gray-300 bg-white text-sm shadow-sm focus:border-orange-500 focus:ring-orange-500 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100">
                        <option value="this_month" @selected($period['key'] === 'this_month')>Este mês</option>
                        <option value="last_30_days" @selected($period['key'] === 'last_30_days')>Últimos 30 dias</option>
                        <option value="last_6_months" @selected($period['key'] === 'last_6_months')>Últimos 6 meses</option>
                        <option value="this_year" @selected($period['key'] === 'this_year')>Este ano</option>
                        <option value="custom" @selected($period['key'] === 'custom')>Personalizado</option>
                    </select>
                </div>
                <div id="custom-from" class="{{ $period['key'] === 'custom' ? '' : 'hidden' }}">
                    <label for="from" class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-300">Data inicial</label>
                    <input id="from" name="from" type="date" value="{{ $period['from'] }}" class="w-full rounded-lg border-gray-300 bg-white text-sm shadow-sm focus:border-orange-500 focus:ring-orange-500 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100">
                </div>
                <div id="custom-to" class="{{ $period['key'] === 'custom' ? '' : 'hidden' }}">
                    <label for="to" class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-300">Data final</label>
                    <input id="to" name="to" type="date" value="{{ $period['to'] }}" class="w-full rounded-lg border-gray-300 bg-white text-sm shadow-sm focus:border-orange-500 focus:ring-orange-500 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100">
                </div>
                <p class="text-sm text-gray-500 dark:text-gray-400 sm:col-span-2 lg:col-span-1">
                    Exibindo <span class="font-semibold text-gray-700 dark:text-gray-200">{{ $period['label'] }}</span>
                </p>
                <div class="flex gap-2">
                    <button type="submit" class="rounded-lg bg-orange-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-orange-700">Aplicar</button>
                    <a href="{{ route('painel') }}" class="rounded-lg border border-gray-300 px-4 py-2.5 text-sm font-semibold text-gray-700 transition hover:bg-gray-50 dark:border-gray-600 dark:text-gray-200 dark:hover:bg-gray-700">Limpar</a>
                </div>
            </form>
        </section>

        <section class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-5">
            @foreach ($kpiCards as $card)
                @php
                    $current = (float) $card['value'];
                    $previous = $card['previous'] === null ? null : (float) $card['previous'];
                    $change = $previous !== null && $previous > 0
                        ? round((($current - $previous) / abs($previous)) * 100, 1)
                        : null;
                    $delta = $previous === null ? null : round($current - $previous, 2);
                    $isFavorable = !empty($card['increase_is_good']) ? $delta >= 0 : $delta <= 0;
                @endphp
                <article class="rounded-2xl border border-gray-200 border-t-4 {{ $card['border_class'] }} bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-800">
                    <p class="text-sm font-medium text-gray-500 dark:text-gray-400">{{ $card['label'] }}</p>
                    <p class="mt-3 text-2xl font-bold tracking-tight text-gray-900 dark:text-white">{{ $money($current) }}</p>
                    <p class="mt-2 text-xs text-gray-500 dark:text-gray-400">{{ $card['description'] }}</p>
                    @if ($previous !== null)
                        <p class="mt-3 text-xs font-medium {{ $isFavorable ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400' }}">
                            @if (!empty($card['amount_delta']))
                                Variação: {{ $delta >= 0 ? '+' : '' }}{{ $money($delta) }}
                            @elseif ($change !== null)
                                {{ $change >= 0 ? '+' : '' }}{{ number_format($change, 1, ',', '.') }}% vs. período anterior
                            @else
                                Sem base para comparação anterior
                            @endif
                        </p>
                    @else
                        <p class="mt-3 text-xs font-medium text-amber-600 dark:text-amber-400">Posição atual de inadimplência</p>
                    @endif
                </article>
            @endforeach
        </section>

        <section class="grid grid-cols-2 gap-3 xl:grid-cols-5">
            <a href="{{ route('users.index') }}" class="rounded-xl border border-gray-200 bg-white p-4 transition hover:border-orange-300 dark:border-gray-700 dark:bg-gray-800">
                <p class="text-xs font-medium text-gray-500 dark:text-gray-400">Funcionários</p>
                <p class="mt-1 text-xl font-bold text-gray-900 dark:text-white">{{ $employeesCount }}</p>
            </a>
            <a href="{{ route('customer.index') }}" class="rounded-xl border border-gray-200 bg-white p-4 transition hover:border-orange-300 dark:border-gray-700 dark:bg-gray-800">
                <p class="text-xs font-medium text-gray-500 dark:text-gray-400">Clientes cadastrados</p>
                <p class="mt-1 text-xl font-bold text-gray-900 dark:text-white">{{ $clientsCount }}</p>
            </a>
            <a href="{{ route('vehicles.index') }}" class="rounded-xl border border-gray-200 bg-white p-4 transition hover:border-orange-300 dark:border-gray-700 dark:bg-gray-800">
                <p class="text-xs font-medium text-gray-500 dark:text-gray-400">Veículos</p>
                <p class="mt-1 text-xl font-bold text-gray-900 dark:text-white">{{ $vehicleCount }}</p>
            </a>
            <a href="{{ route('service-orders.index') }}" class="rounded-xl border border-gray-200 bg-white p-4 transition hover:border-orange-300 dark:border-gray-700 dark:bg-gray-800">
                <p class="text-xs font-medium text-gray-500 dark:text-gray-400">Total de OS</p>
                <p class="mt-1 text-xl font-bold text-gray-900 dark:text-white">{{ $serviceOrderCount }}</p>
            </a>
            <a href="{{ route('service-orders.index') }}" class="rounded-xl border border-gray-200 bg-white p-4 transition hover:border-orange-300 dark:border-gray-700 dark:bg-gray-800">
                <p class="text-xs font-medium text-gray-500 dark:text-gray-400">OS abertas / em execução</p>
                <p class="mt-1 text-xl font-bold text-gray-900 dark:text-white">{{ $openOrdersCount }}</p>
            </a>
        </section>

        <section class="grid grid-cols-1 gap-6 xl:grid-cols-2">
            <article class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-800 xl:col-span-2">
                <div class="mb-4">
                    <h2 class="font-semibold text-gray-900 dark:text-white">Fluxo de caixa</h2>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Entradas, saídas e saldo líquido por {{ $granularity === 'day' ? 'dia' : 'mês' }}.</p>
                </div>
                <div class="h-80"><canvas id="cash-flow-chart" aria-label="Gráfico do fluxo de caixa"></canvas></div>
            </article>

            <article class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-800">
                <div class="mb-4">
                    <h2 class="font-semibold text-gray-900 dark:text-white">Previsão de caixa — próximos 30 dias</h2>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Valores em aberto pelas datas de vencimento.</p>
                </div>
                <div class="h-72"><canvas id="forecast-chart" aria-label="Previsão de recebimentos e pagamentos"></canvas></div>
            </article>

            <article class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-800">
                <div class="mb-4">
                    <h2 class="font-semibold text-gray-900 dark:text-white">Despesas pagas por categoria</h2>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Distribuição das saídas efetivamente baixadas.</p>
                </div>
                <div class="h-72"><canvas id="expense-chart" aria-label="Despesas por categoria"></canvas></div>
            </article>

            <article class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-800">
                <div class="mb-4">
                    <h2 class="font-semibold text-gray-900 dark:text-white">Recebimentos por forma de pagamento</h2>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Composição das parcelas recebidas no período.</p>
                </div>
                <div class="h-72"><canvas id="payment-method-chart" aria-label="Recebimentos por forma de pagamento"></canvas></div>
            </article>

            <article class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-800">
                <div class="mb-4">
                    <h2 class="font-semibold text-gray-900 dark:text-white">Ordens de serviço por status</h2>
                    <p class="text-sm text-gray-500 dark:text-gray-400">OS abertas no período selecionado.</p>
                </div>
                <div class="h-72"><canvas id="order-status-chart" aria-label="Ordens de serviço por status"></canvas></div>
            </article>

            <article class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-800">
                <div class="mb-4">
                    <h2 class="font-semibold text-gray-900 dark:text-white">OS concluídas</h2>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Volume de entregas por {{ $granularity === 'day' ? 'dia' : 'mês' }}.</p>
                </div>
                <div class="h-72"><canvas id="completed-trend-chart" aria-label="Evolução de ordens de serviço concluídas"></canvas></div>
            </article>

            <article class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-800">
                <div class="mb-4">
                    <h2 class="font-semibold text-gray-900 dark:text-white">Marcas e modelos mais atendidos</h2>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Top 10 por quantidade de OS abertas no período.</p>
                </div>
                @if ($topVehicles->isNotEmpty())
                    <div class="h-80"><canvas id="top-vehicles-chart" aria-label="Marcas e modelos mais atendidos"></canvas></div>
                @else
                    <p class="rounded-lg bg-gray-50 p-6 text-center text-sm text-gray-500 dark:bg-gray-900 dark:text-gray-400">Sem ordens de serviço neste período.</p>
                @endif
            </article>

            <article class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-800">
                <div class="mb-4">
                    <h2 class="font-semibold text-gray-900 dark:text-white">Clientes novos e recorrentes</h2>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Clientes únicos pela primeira OS versus clientes com histórico anterior.</p>
                </div>
                <div class="h-80"><canvas id="customer-retention-chart" aria-label="Clientes novos e recorrentes"></canvas></div>
            </article>

            <article class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-800">
                <div class="mb-4">
                    <h2 class="font-semibold text-gray-900 dark:text-white">Faixas de atraso a receber</h2>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Saldo vencido por tempo de atraso; ajuda a priorizar a régua de cobrança.</p>
                </div>
                <div class="h-80"><canvas id="overdue-aging-chart" aria-label="Contas vencidas por faixa de atraso"></canvas></div>
            </article>
        </section>

        <section class="grid grid-cols-1 gap-6 xl:grid-cols-3">
            <article class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-800">
                <div class="mb-4 flex items-start justify-between gap-3">
                    <div>
                        <h2 class="font-semibold text-gray-900 dark:text-white">Contas a pagar próximas</h2>
                        <p class="text-sm text-gray-500 dark:text-gray-400">Vencimentos de hoje até os próximos 3 dias.</p>
                    </div>
                    <a href="{{ route('accounts-payable.index') }}" class="shrink-0 text-sm font-semibold text-orange-600 hover:text-orange-700 dark:text-orange-400">Ver todas</a>
                </div>
                <div class="space-y-3">
                    @forelse ($upcomingPayables as $payable)
                        <a href="{{ route('accounts-payable.show', $payable->account_id) }}" class="flex items-center justify-between gap-3 rounded-lg bg-gray-50 p-3 transition hover:bg-orange-50 dark:bg-gray-900 dark:hover:bg-gray-700">
                            <span class="min-w-0">
                                <span class="block truncate text-sm font-medium text-gray-900 dark:text-white">{{ $payable->supplier_name ?: $payable->description }}</span>
                                <span class="block text-xs text-gray-500 dark:text-gray-400">Vence {{ \Illuminate\Support\Carbon::parse($payable->due_date)->format('d/m/Y') }}</span>
                            </span>
                            <span class="shrink-0 text-sm font-semibold text-rose-600 dark:text-rose-400">{{ $money($payable->outstanding) }}</span>
                        </a>
                    @empty
                        <p class="rounded-lg bg-gray-50 p-4 text-sm text-gray-500 dark:bg-gray-900 dark:text-gray-400">Nenhum pagamento vence nos próximos 3 dias.</p>
                    @endforelse
                </div>
            </article>

            <article class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-800">
                <div class="mb-4 flex items-start justify-between gap-3">
                    <div>
                        <h2 class="font-semibold text-gray-900 dark:text-white">Maiores valores em atraso</h2>
                        <p class="text-sm text-gray-500 dark:text-gray-400">Clientes priorizados pelo saldo vencido.</p>
                    </div>
                    <a href="{{ route('accounts-receivable.index', ['status' => ['pending', 'partially_paid']]) }}" class="shrink-0 text-sm font-semibold text-orange-600 hover:text-orange-700 dark:text-orange-400">Ver contas</a>
                </div>
                <div class="space-y-3">
                    @forelse ($topOverdueCustomers as $customer)
                        <a href="{{ route('customer.show', $customer->customer_id) }}" class="flex items-center justify-between gap-3 rounded-lg bg-gray-50 p-3 transition hover:bg-orange-50 dark:bg-gray-900 dark:hover:bg-gray-700">
                            <span class="truncate text-sm font-medium text-gray-900 dark:text-white">{{ $customer->name }}</span>
                            <span class="shrink-0 text-sm font-semibold text-amber-600 dark:text-amber-400">{{ $money($customer->outstanding) }}</span>
                        </a>
                    @empty
                        <p class="rounded-lg bg-gray-50 p-4 text-sm text-gray-500 dark:bg-gray-900 dark:text-gray-400">Não há parcelas vencidas em aberto.</p>
                    @endforelse
                </div>
            </article>

            <article class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-800">
                <div class="mb-4 flex items-start justify-between gap-3">
                    <div>
                        <h2 class="font-semibold text-gray-900 dark:text-white">Fornecedores por compras</h2>
                        <p class="text-sm text-gray-500 dark:text-gray-400">Contas lançadas no período, pagas ou em aberto.</p>
                    </div>
                    <a href="{{ route('accounts-payable.index') }}" class="shrink-0 text-sm font-semibold text-orange-600 hover:text-orange-700 dark:text-orange-400">Ver contas</a>
                </div>
                <div class="space-y-3">
                    @forelse ($topSuppliers as $supplier)
                        <div class="flex items-center justify-between gap-3 rounded-lg bg-gray-50 p-3 dark:bg-gray-900">
                            <span class="min-w-0">
                                @if ($supplier->supplier_id)
                                    <a href="{{ route('suppliers.show', $supplier->supplier_id) }}" class="block truncate text-sm font-medium text-gray-900 hover:text-orange-600 dark:text-white">{{ $supplier->supplier_name }}</a>
                                @else
                                    <span class="block truncate text-sm font-medium text-gray-900 dark:text-white">{{ $supplier->supplier_name }}</span>
                                @endif
                            </span>
                            <span class="shrink-0 text-sm font-semibold text-gray-700 dark:text-gray-200">{{ $money($supplier->total) }}</span>
                        </div>
                    @empty
                        <p class="rounded-lg bg-gray-50 p-4 text-sm text-gray-500 dark:bg-gray-900 dark:text-gray-400">Sem contas de fornecedores neste período.</p>
                    @endforelse
                </div>
            </article>
        </section>

        <p class="text-xs leading-relaxed text-gray-500 dark:text-gray-400">
            Observação: entradas e saídas usam parcelas com baixa concluída e a data da baixa. O sistema ainda não registra cada pagamento parcial como uma movimentação separada; por isso, o fluxo de caixa reflete o saldo registrado na parcela quando ela é marcada como paga.
        </p>
    </div>

    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const periodSelect = document.getElementById('period');
                const fromField = document.getElementById('custom-from');
                const toField = document.getElementById('custom-to');
                const updateCustomDates = () => {
                    const isCustom = periodSelect.value === 'custom';
                    fromField.classList.toggle('hidden', !isCustom);
                    toField.classList.toggle('hidden', !isCustom);
                };
                periodSelect.addEventListener('change', updateCustomDates);
                updateCustomDates();

                const chartData = {{ \Illuminate\Support\Js::from([
                    'cashFlow' => $cashFlow,
                    'overdueAging' => $overdueAging,
                    'forecast' => $forecast,
                    'expenseChart' => $expenseChart,
                    'paymentMethodChart' => $paymentMethodChart,
                    'orderStatusChart' => $orderStatusChart,
                    'completedTrend' => $completedTrend,
                    'topVehicles' => $topVehicles->map(fn ($item) => [
                        'label' => $item->brand . ' ' . $item->model,
                        'value' => (int) $item->total,
                    ])->values(),
                    'customerRetention' => $customerRetention,
                ]) }};
                const moneyAxis = (value) => new Intl.NumberFormat('pt-BR', {
                    style: 'currency',
                    currency: 'BRL',
                    maximumFractionDigits: 0
                }).format(value);
                const countAxis = (value) => new Intl.NumberFormat('pt-BR').format(value);
                const commonOptions = {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { labels: { color: '#9ca3af', usePointStyle: true, boxWidth: 8 } },
                        tooltip: {
                            callbacks: {
                                label: (context) => `${context.dataset.label || context.label}: ${moneyAxis(context.raw)}`
                            }
                        }
                    }
                };
                const countOptions = {
                    ...commonOptions,
                    plugins: {
                        ...commonOptions.plugins,
                        tooltip: {
                            callbacks: {
                                label: (context) => `${context.dataset.label || context.label}: ${countAxis(context.raw)}`
                            }
                        }
                    }
                };
                const palette = ['#f97316', '#10b981', '#3b82f6', '#a855f7', '#f59e0b', '#06b6d4', '#ef4444'];
                const charts = [];
                const draw = (id, config) => {
                    const canvas = document.getElementById(id);
                    if (canvas) charts.push(new Chart(canvas, config));
                };

                draw('cash-flow-chart', {
                    type: 'bar',
                    data: {
                        labels: chartData.cashFlow.labels,
                        datasets: [
                            { type: 'bar', label: 'Recebido', data: chartData.cashFlow.received, backgroundColor: '#10b981', borderRadius: 4 },
                            { type: 'bar', label: 'Pago', data: chartData.cashFlow.paid, backgroundColor: '#f87171', borderRadius: 4 },
                            { type: 'line', label: 'Saldo líquido', data: chartData.cashFlow.balance, borderColor: '#3b82f6', backgroundColor: '#3b82f6', pointRadius: 3, tension: 0.3, yAxisID: 'y' }
                        ]
                    },
                    options: {
                        ...commonOptions,
                        interaction: { mode: 'index', intersect: false },
                        scales: {
                            x: { ticks: { color: '#9ca3af', maxTicksLimit: 12 }, grid: { display: false } },
                            y: { beginAtZero: true, ticks: { color: '#9ca3af', callback: moneyAxis }, grid: { color: 'rgba(156,163,175,.15)' } }
                        }
                    }
                });
                draw('forecast-chart', {
                    type: 'bar',
                    data: {
                        labels: chartData.forecast.labels,
                        datasets: [
                            { label: 'A receber', data: chartData.forecast.receivables, backgroundColor: '#10b981', borderRadius: 5 },
                            { label: 'A pagar', data: chartData.forecast.payables, backgroundColor: '#f87171', borderRadius: 5 }
                        ]
                    },
                    options: {
                        ...commonOptions,
                        scales: {
                            x: { ticks: { color: '#9ca3af' }, grid: { display: false } },
                            y: { beginAtZero: true, ticks: { color: '#9ca3af', callback: moneyAxis }, grid: { color: 'rgba(156,163,175,.15)' } }
                        }
                    }
                });
                draw('overdue-aging-chart', {
                    type: 'bar',
                    data: {
                        labels: chartData.overdueAging.labels,
                        datasets: [{ label: 'Saldo vencido', data: chartData.overdueAging.values, backgroundColor: ['#fbbf24', '#fb923c', '#f97316', '#ef4444'], borderRadius: 5 }]
                    },
                    options: {
                        ...commonOptions,
                        indexAxis: 'y',
                        scales: {
                            x: { beginAtZero: true, ticks: { color: '#9ca3af', callback: moneyAxis }, grid: { color: 'rgba(156,163,175,.15)' } },
                            y: { ticks: { color: '#9ca3af' }, grid: { display: false } }
                        }
                    }
                });
                draw('expense-chart', {
                    type: 'doughnut',
                    data: { labels: chartData.expenseChart.labels, datasets: [{ data: chartData.expenseChart.values, backgroundColor: palette, borderColor: '#fff', borderWidth: 2 }] },
                    options: { ...commonOptions, plugins: { ...commonOptions.plugins, tooltip: commonOptions.plugins.tooltip, legend: { position: 'bottom', labels: { color: '#9ca3af', usePointStyle: true, padding: 16 } } } }
                });
                draw('payment-method-chart', {
                    type: 'bar',
                    data: { labels: chartData.paymentMethodChart.labels, datasets: [{ label: 'Recebido', data: chartData.paymentMethodChart.values, backgroundColor: palette, borderRadius: 5 }] },
                    options: {
                        ...commonOptions,
                        indexAxis: 'y',
                        scales: {
                            x: { beginAtZero: true, ticks: { color: '#9ca3af', callback: moneyAxis }, grid: { color: 'rgba(156,163,175,.15)' } },
                            y: { ticks: { color: '#9ca3af' }, grid: { display: false } }
                        }
                    }
                });
                draw('order-status-chart', {
                    type: 'doughnut',
                    data: { labels: chartData.orderStatusChart.labels, datasets: [{ data: chartData.orderStatusChart.values, backgroundColor: palette, borderColor: '#fff', borderWidth: 2 }] },
                    options: { ...countOptions, plugins: { ...countOptions.plugins, legend: { position: 'bottom', labels: { color: '#9ca3af', usePointStyle: true, padding: 16 } } } }
                });
                draw('completed-trend-chart', {
                    type: 'line',
                    data: { labels: chartData.completedTrend.labels, datasets: [{ label: 'OS concluídas', data: chartData.completedTrend.values, borderColor: '#f97316', backgroundColor: 'rgba(249,115,22,.15)', fill: true, tension: 0.3 }] },
                    options: {
                        ...countOptions,
                        scales: {
                            x: { ticks: { color: '#9ca3af', maxTicksLimit: 12 }, grid: { display: false } },
                            y: { beginAtZero: true, ticks: { precision: 0, color: '#9ca3af' }, grid: { color: 'rgba(156,163,175,.15)' } }
                        }
                    }
                });
                draw('top-vehicles-chart', {
                    type: 'bar',
                    data: { labels: chartData.topVehicles.map((item) => item.label), datasets: [{ label: 'Ordens de serviço', data: chartData.topVehicles.map((item) => item.value), backgroundColor: '#f97316', borderRadius: 5 }] },
                    options: {
                        ...countOptions,
                        indexAxis: 'y',
                        scales: {
                            x: { beginAtZero: true, ticks: { precision: 0, color: '#9ca3af' }, grid: { color: 'rgba(156,163,175,.15)' } },
                            y: { ticks: { color: '#9ca3af' }, grid: { display: false } }
                        }
                    }
                });
                draw('customer-retention-chart', {
                    type: 'bar',
                    data: {
                        labels: chartData.customerRetention.labels,
                        datasets: [
                            { label: 'Novos clientes', data: chartData.customerRetention.new, backgroundColor: '#3b82f6', borderRadius: 4 },
                            { label: 'Recorrentes', data: chartData.customerRetention.returning, backgroundColor: '#a855f7', borderRadius: 4 }
                        ]
                    },
                    options: {
                        ...countOptions,
                        scales: {
                            x: { stacked: true, ticks: { color: '#9ca3af', maxTicksLimit: 12 }, grid: { display: false } },
                            y: { stacked: true, beginAtZero: true, ticks: { precision: 0, color: '#9ca3af' }, grid: { color: 'rgba(156,163,175,.15)' } }
                        }
                    }
                });
            });
        </script>
    @endpush
</x-app-layout>
