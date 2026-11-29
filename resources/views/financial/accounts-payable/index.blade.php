<x-app-layout>
    @php
        $statusLabels = [
            'pending' => 'Pendente',
            'partially_paid' => 'Parcialmente paga',
            'paid' => 'Paga',
            'canceled' => 'Cancelada',
        ];
        $statusColors = [
            'pending' => 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900/40 dark:text-yellow-300',
            'partially_paid' => 'bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300',
            'paid' => 'bg-green-100 text-green-800 dark:bg-green-900/40 dark:text-green-300',
            'canceled' => 'bg-red-100 text-red-800 dark:bg-red-900/40 dark:text-red-300',
        ];
    @endphp

    <div class="px-4 md:px-8 py-6 space-y-6">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <h2 class="text-2xl font-bold text-gray-800 dark:text-white">Contas a Pagar</h2>
                <p class="text-sm text-gray-500 dark:text-gray-400">Consulte e filtre as contas; acesse os detalhes em “Ver” ou selecione parcelas para baixa em lote.</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('accounts-payable.print', request()->query()) }}" target="_blank" rel="noopener"
                   class="px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-xl text-sm font-bold text-gray-700 dark:text-gray-200">
                    Imprimir
                </a>
                <a href="{{ route('accounts-payable.print', array_merge(request()->query(), ['format' => 'thermal'])) }}" target="_blank" rel="noopener"
                   class="px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-xl text-sm font-bold text-gray-700 dark:text-gray-200">
                    Térmica 80 mm
                </a>
                <a href="{{ route('accounts-payable.export.csv', request()->query()) }}"
                   class="px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-xl text-sm font-bold text-gray-700 dark:text-gray-200">
                    CSV
                </a>
                <a href="{{ route('accounts-payable.export.pdf', request()->query()) }}" target="_blank" rel="noopener"
                   class="px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-xl text-sm font-bold text-gray-700 dark:text-gray-200">
                    PDF
                </a>
                <a href="{{ route('accounts-payable.create') }}"
                   class="px-5 py-2 bg-orange-600 text-white rounded-xl hover:bg-orange-700 text-sm font-bold shadow-sm">
                    + Nova conta
                </a>
            </div>
        </div>

        @if(session('success'))
            <div class="bg-green-100 border-l-4 border-green-500 text-green-700 dark:bg-green-900/30 dark:border-green-400 dark:text-green-300 p-4 rounded-r-xl" role="status">
                {{ session('success') }}
            </div>
        @endif
        @if($errors->any())
            <div class="bg-red-100 border-l-4 border-red-500 text-red-700 dark:bg-red-900/30 dark:border-red-400 dark:text-red-300 p-4 rounded-r-xl" role="alert">
                @foreach($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
        @endif

        <div class="sticky top-0 z-30 space-y-2 bg-gray-50 pb-2 dark:bg-slate-950" data-sticky-financial-actions>
            <form method="GET" action="{{ route('accounts-payable.index') }}"
                  class="bg-white dark:bg-gray-800 p-3 sm:p-4 rounded-2xl border border-gray-100 dark:border-gray-700 shadow-md space-y-2">
                <div class="grid grid-cols-1 md:grid-cols-4 xl:grid-cols-5 gap-2">
                    <label class="md:col-span-2 xl:col-span-2">
                        <span class="sr-only">Buscar contas a pagar</span>
                        <input type="search" name="search" value="{{ request('search') }}"
                               placeholder="Descrição, documento ou fornecedor"
                               aria-label="Buscar contas a pagar"
                               class="w-full rounded-xl border-gray-200 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200">
                    </label>
                    <label class="md:col-span-2 xl:col-span-1">
                        <span class="sr-only">Filtrar por fornecedor</span>
                        <select name="supplier_id" aria-label="Filtrar por fornecedor"
                                class="w-full rounded-xl border-gray-200 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200">
                            <option value="">Todos os fornecedores</option>
                            @foreach($suppliers as $supplier)
                                <option value="{{ $supplier->id }}" @selected(request('supplier_id') == $supplier->id)>{{ $supplier->name }}</option>
                            @endforeach
                        </select>
                    </label>
                    <fieldset class="md:col-span-4 xl:col-span-2">
                        <legend class="mb-1 text-xs font-bold uppercase text-gray-500 dark:text-gray-400">Vencimento entre</legend>
                        <div class="grid grid-cols-2 gap-2">
                            <label class="flex items-center gap-2 text-xs text-gray-500 dark:text-gray-400">
                                De
                                <input type="date" name="from" value="{{ request('from') }}" aria-label="Vencimento inicial"
                                       class="min-w-0 w-full rounded-xl border-gray-200 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200">
                            </label>
                            <label class="flex items-center gap-2 text-xs text-gray-500 dark:text-gray-400">
                                Até
                                <input type="date" name="to" value="{{ request('to') }}" aria-label="Vencimento final"
                                       class="min-w-0 w-full rounded-xl border-gray-200 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200">
                            </label>
                        </div>
                    </fieldset>
                </div>
                <input type="hidden" name="per_page" value="{{ request('per_page', 10) }}">
                <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                    <fieldset>
                        <legend class="sr-only">Filtrar por status</legend>
                        <div class="flex flex-wrap gap-x-3 gap-y-1">
                            <label class="inline-flex items-center gap-1 text-sm font-bold text-orange-700 dark:text-orange-300">
                                <input type="checkbox" name="status[]" value="all" data-all-statuses
                                       @checked(count($selectedStatuses) === count($statusLabels))
                                       class="rounded border-gray-300 text-orange-600 focus:ring-orange-500">
                                Todos
                            </label>
                            @foreach($statusLabels as $value => $label)
                                <label class="inline-flex items-center gap-1 text-sm text-gray-700 dark:text-gray-300">
                                    <input type="checkbox" name="status[]" value="{{ $value }}"
                                           data-status-option
                                           @checked(in_array($value, $selectedStatuses, true))
                                           class="rounded border-gray-300 text-orange-600 focus:ring-orange-500">
                                    {{ $label }}
                                </label>
                            @endforeach
                        </div>
                    </fieldset>
                    <div class="flex shrink-0 items-center gap-3">
                        <button class="px-4 py-2 bg-gray-800 hover:bg-gray-700 text-white rounded-xl text-sm font-bold">Filtrar</button>
                        <a href="{{ route('accounts-payable.index') }}" class="text-sm font-bold text-gray-500 dark:text-gray-300">Limpar</a>
                    </div>
                </div>
            </form>

            <form id="bulk-payment-form" method="POST" action="{{ route('accounts-payable.bulk-pay') }}"
                  class="bg-orange-50 dark:bg-gray-800 p-3 sm:p-4 rounded-2xl border border-orange-100 dark:border-gray-700 flex flex-col lg:flex-row lg:items-end gap-3">
                @csrf
                <div class="flex-1">
                    <p class="font-bold text-gray-800 dark:text-gray-100">Baixa em lote</p>
                    <p class="text-xs text-gray-600 dark:text-gray-400">Baixa somente as parcelas selecionadas, respeitando juros, multa e desconto registrados.</p>
                </div>
                <div>
                    <label for="bulk-payment-method" class="block text-xs font-bold mb-1 text-gray-600 dark:text-gray-300">Forma de pagamento</label>
                    <select id="bulk-payment-method" name="payment_method" required
                            class="rounded-xl border-gray-200 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200">
                        <option value="pix">PIX</option>
                        <option value="cash">Espécie</option>
                        <option value="boleto">Boleto</option>
                        <option value="card">Cartão</option>
                        <option value="transfer">Transferência</option>
                    </select>
                </div>
                <div>
                    <label for="bulk-paid-at" class="block text-xs font-bold mb-1 text-gray-600 dark:text-gray-300">Data do pagamento</label>
                    <input id="bulk-paid-at" type="date" name="paid_at" value="{{ now()->toDateString() }}" required
                           class="rounded-xl border-gray-200 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200">
                </div>
                <div class="flex items-center gap-3">
                    <div class="text-sm text-gray-600 dark:text-gray-300">
                        <span data-selected-count>0 parcelas selecionadas</span>
                        <span class="block font-bold" data-selected-total>R$ 0,00 a pagar</span>
                    </div>
                    <button type="submit" data-bulk-submit disabled
                            class="px-4 py-2 bg-green-600 text-white rounded-xl text-sm font-bold disabled:opacity-50 disabled:cursor-not-allowed">
                        Dar baixa
                    </button>
                </div>
            </form>
        </div>

        <div class="xl:hidden space-y-3">
            @forelse($accounts as $account)
                @php
                    $balance = $account->status === 'canceled' ? 0 : $account->installments->sum(
                        fn ($installment) => max(0, (float) $installment->amount - (float) $installment->discount + (float) $installment->interest_fine - (float) $installment->paid_amount)
                    );
                    $nextInstallment = $account->installments
                        ->where('status', 'pending')
                        ->sortBy('due_date')
                        ->first();
                    $hasOpenInstallments = $nextInstallment !== null
                        && in_array($account->status, ['pending', 'partially_paid'], true);
                    $latestPaidInstallment = $account->installments
                        ->where('status', 'paid')
                        ->sortByDesc('paid_at')
                        ->first();
                    $displayInstallment = $nextInstallment
                        ?? $latestPaidInstallment
                        ?? $account->installments->sortBy('due_date')->first();
                    $installmentAmountDue = $hasOpenInstallments
                        ? max(0, (float) $nextInstallment->amount - (float) $nextInstallment->discount + (float) $nextInstallment->interest_fine - (float) $nextInstallment->paid_amount)
                        : 0;
                @endphp
                <article class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700 p-4 space-y-3">
                    <div class="flex items-start gap-3">
                        @if($hasOpenInstallments)
                            <input type="checkbox" name="installment_ids[]" value="{{ $nextInstallment->id }}" form="bulk-payment-form"
                                   data-installment-checkbox data-payable-amount="{{ number_format($installmentAmountDue, 2, '.', '') }}"
                                   aria-label="Selecionar parcela {{ $nextInstallment->number }} da conta {{ $account->id }}"
                                   class="mt-1 rounded border-gray-300 text-orange-600 focus:ring-orange-500">
                        @endif
                        <div class="min-w-0 flex-1">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <h3 class="font-bold text-gray-800 dark:text-gray-100 break-words">{{ $account->description }}</h3>
                                    <p class="text-xs text-gray-500 dark:text-gray-400 break-words">
                                        {{ $account->supplier?->name ?? 'Despesa sem fornecedor' }}
                                        @if($account->document_number) · {{ $account->document_number }} @endif
                                    </p>
                                </div>
                                <span class="shrink-0 px-3 py-1 rounded-full text-xs font-bold {{ $statusColors[$account->status] ?? 'bg-gray-100 text-gray-700' }}">
                                    {{ $statusLabels[$account->status] ?? ucfirst($account->status) }}
                                </span>
                            </div>
                            <dl class="grid grid-cols-2 gap-3 mt-3 text-sm text-gray-700 dark:text-gray-300">
                                <div><dt class="text-xs uppercase text-gray-500 dark:text-gray-400">Parcela / vencimento</dt><dd>{{ $displayInstallment ? $displayInstallment->number.'/'.$account->installments->count().' · '.$displayInstallment->due_date->format('d/m/Y') : '—' }}</dd></div>
                                <div><dt class="text-xs uppercase text-gray-500 dark:text-gray-400">Último pagamento</dt><dd>{{ $latestPaidInstallment?->paid_at?->format('d/m/Y') ?? '—' }}</dd></div>
                                <div><dt class="text-xs uppercase text-gray-500 dark:text-gray-400">Valor total</dt><dd class="font-mono">R$ {{ number_format($account->total, 2, ',', '.') }}</dd></div>
                                <div><dt class="text-xs uppercase text-gray-500 dark:text-gray-400">Saldo</dt><dd class="font-mono font-bold">R$ {{ number_format($balance, 2, ',', '.') }}</dd></div>
                                <div><dt class="text-xs uppercase text-gray-500 dark:text-gray-400">Parcelas</dt><dd>{{ $account->installments->count() }}</dd></div>
                            </dl>
                            <div class="flex flex-wrap justify-end gap-2 border-t border-gray-100 dark:border-gray-700 mt-3 pt-3">
                                @if($latestPaidInstallment && $account->status !== 'canceled')
                                    <form method="POST" action="{{ route('accounts-payable.installments.cancel-payment', $latestPaidInstallment) }}"
                                          onsubmit="return confirm('Cancelar o pagamento da parcela {{ $latestPaidInstallment->number }}?')">
                                        @csrf
                                        @method('PATCH')
                                        <button class="rounded-lg px-3 py-2 text-sm font-bold text-red-600 hover:bg-red-50 dark:text-red-400 dark:hover:bg-gray-700">
                                            Cancelar pagamento
                                        </button>
                                    </form>
                                @endif
                                <a href="{{ route('accounts-payable.show', $account) }}"
                                   class="rounded-lg px-3 py-2 text-sm font-bold text-orange-600 hover:bg-orange-50 dark:hover:bg-gray-700">
                                    Ver
                                </a>
                            </div>
                        </div>
                    </div>
                </article>
            @empty
                <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700 p-8 text-center text-gray-500 dark:text-gray-400">
                    Nenhuma conta a pagar encontrada.
                </div>
            @endforelse
        </div>

        <div class="hidden xl:block bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left">
                    <thead class="bg-gray-50 dark:bg-gray-900/30 border-b border-gray-100 dark:border-gray-700">
                        <tr>
                            <th class="p-4 text-xs uppercase text-gray-500 dark:text-gray-400">Selecionar parcela</th>
                            <th class="p-4 text-xs uppercase text-gray-500 dark:text-gray-400">Conta</th>
                            <th class="p-4 text-xs uppercase text-gray-500 dark:text-gray-400">Fornecedor</th>
                            <th class="p-4 text-xs uppercase text-gray-500 dark:text-gray-400">Parcela / vencimento</th>
                            <th class="p-4 text-xs uppercase text-gray-500 dark:text-gray-400">Último pagamento</th>
                            <th class="p-4 text-xs uppercase text-gray-500 dark:text-gray-400">Total</th>
                            <th class="p-4 text-xs uppercase text-gray-500 dark:text-gray-400">Saldo</th>
                            <th class="p-4 text-xs uppercase text-gray-500 dark:text-gray-400">Status</th>
                            <th class="p-4 text-xs uppercase text-gray-500 dark:text-gray-400 text-right">Ações</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                        @forelse($accounts as $account)
                            @php
                                $balance = $account->status === 'canceled' ? 0 : $account->installments->sum(
                                    fn ($installment) => max(0, (float) $installment->amount - (float) $installment->discount + (float) $installment->interest_fine - (float) $installment->paid_amount)
                                );
                                $nextInstallment = $account->installments
                                    ->where('status', 'pending')
                                    ->sortBy('due_date')
                                    ->first();
                                $hasOpenInstallments = $nextInstallment !== null
                                    && in_array($account->status, ['pending', 'partially_paid'], true);
                                $latestPaidInstallment = $account->installments
                                    ->where('status', 'paid')
                                    ->sortByDesc('paid_at')
                                    ->first();
                                $displayInstallment = $nextInstallment
                                    ?? $latestPaidInstallment
                                    ?? $account->installments->sortBy('due_date')->first();
                                $installmentAmountDue = $hasOpenInstallments
                                    ? max(0, (float) $nextInstallment->amount - (float) $nextInstallment->discount + (float) $nextInstallment->interest_fine - (float) $nextInstallment->paid_amount)
                                    : 0;
                            @endphp
                            <tr class="hover:bg-gray-50/50 dark:hover:bg-gray-700/30">
                                <td class="p-4">
                                    @if($hasOpenInstallments)
                                        <input type="checkbox" name="installment_ids[]" value="{{ $nextInstallment->id }}" form="bulk-payment-form"
                                               data-installment-checkbox data-payable-amount="{{ number_format($installmentAmountDue, 2, '.', '') }}"
                                               aria-label="Selecionar parcela {{ $nextInstallment->number }} da conta {{ $account->id }}"
                                               class="rounded border-gray-300 text-orange-600 focus:ring-orange-500">
                                    @endif
                                </td>
                                <td class="p-4">
                                    <div class="font-bold text-gray-800 dark:text-gray-100">{{ $account->description }}</div>
                                    <div class="text-xs text-gray-500 dark:text-gray-400">{{ $account->document_number ?: 'Sem documento' }} · {{ $account->categoryLabel() }}</div>
                                </td>
                                <td class="p-4 text-sm text-gray-700 dark:text-gray-300">{{ $account->supplier?->name ?? '—' }}</td>
                                <td class="p-4 text-sm text-gray-700 dark:text-gray-300">{{ $displayInstallment ? $displayInstallment->number.'/'.$account->installments->count().' · '.$displayInstallment->due_date->format('d/m/Y') : '—' }}</td>
                                <td class="p-4 text-sm text-gray-700 dark:text-gray-300">{{ $latestPaidInstallment?->paid_at?->format('d/m/Y') ?? '—' }}</td>
                                <td class="p-4 font-mono text-sm text-gray-800 dark:text-gray-200">R$ {{ number_format($account->total, 2, ',', '.') }}</td>
                                <td class="p-4 font-mono text-sm font-bold text-gray-800 dark:text-gray-200">R$ {{ number_format($balance, 2, ',', '.') }}</td>
                                <td class="p-4">
                                    <span class="px-3 py-1 rounded-full text-xs font-bold {{ $statusColors[$account->status] ?? 'bg-gray-100 text-gray-700' }}">
                                        {{ $statusLabels[$account->status] ?? ucfirst($account->status) }}
                                    </span>
                                </td>
                                <td class="p-4 text-right whitespace-nowrap">
                                    @if($latestPaidInstallment && $account->status !== 'canceled')
                                        <form method="POST" action="{{ route('accounts-payable.installments.cancel-payment', $latestPaidInstallment) }}"
                                              class="inline" onsubmit="return confirm('Cancelar o pagamento da parcela {{ $latestPaidInstallment->number }}?')">
                                            @csrf
                                            @method('PATCH')
                                            <button class="inline-flex px-3 py-2 rounded-lg text-sm font-bold text-red-600 hover:bg-red-50 dark:text-red-400 dark:hover:bg-gray-700">
                                                Cancelar pagamento
                                            </button>
                                        </form>
                                    @endif
                                    <a href="{{ route('accounts-payable.show', $account) }}"
                                       class="inline-flex px-3 py-2 rounded-lg text-sm font-bold text-orange-600 hover:bg-orange-50 dark:hover:bg-gray-700">
                                        Ver
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="9" class="p-10 text-center text-gray-500 dark:text-gray-400">Nenhuma conta a pagar encontrada.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pt-2">
            <form method="GET" action="{{ route('accounts-payable.index') }}"
                  class="flex items-center gap-3 text-sm text-gray-600 dark:text-gray-300">
                @foreach(['search', 'supplier_id', 'from', 'to'] as $filter)
                    <input type="hidden" name="{{ $filter }}" value="{{ request($filter) }}">
                @endforeach
                @foreach($selectedStatuses as $status)
                    <input type="hidden" name="status[]" value="{{ $status }}">
                @endforeach
                <label for="account-page-size" class="whitespace-nowrap">Exibir registros:</label>
                <select id="account-page-size" name="per_page" onchange="this.form.submit()"
                        class="rounded-xl border-gray-200 bg-white text-gray-700 focus:border-orange-500 focus:ring-orange-500 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200">
                    @foreach([10, 25, 50, 100] as $pageSize)
                        <option value="{{ $pageSize }}" @selected((int) request('per_page', 10) === $pageSize)>{{ $pageSize }}</option>
                    @endforeach
                </select>
            </form>
            <div>{{ $accounts->links() }}</div>
        </div>
    </div>

    <script>
        const installmentCheckboxes = document.querySelectorAll('[data-installment-checkbox]');
        const bulkSubmit = document.querySelector('[data-bulk-submit]');
        const selectedCount = document.querySelector('[data-selected-count]');
        const selectedTotal = document.querySelector('[data-selected-total]');
        const currencyFormatter = new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' });
        const allStatusesCheckbox = document.querySelector('[data-all-statuses]');
        const statusCheckboxes = [...document.querySelectorAll('[data-status-option]')];

        allStatusesCheckbox?.addEventListener('change', () => {
            const defaultStatuses = ['pending', 'partially_paid'];
            statusCheckboxes.forEach((checkbox) => {
                checkbox.checked = allStatusesCheckbox.checked || defaultStatuses.includes(checkbox.value);
            });
        });

        statusCheckboxes.forEach((checkbox) => checkbox.addEventListener('change', () => {
            if (!statusCheckboxes.some((statusCheckbox) => statusCheckbox.checked)) {
                statusCheckboxes
                    .filter((statusCheckbox) => ['pending', 'partially_paid'].includes(statusCheckbox.value))
                    .forEach((statusCheckbox) => {
                        statusCheckbox.checked = true;
                    });
            }

            allStatusesCheckbox.checked = statusCheckboxes.every((statusCheckbox) => statusCheckbox.checked);
        }));

        const updateBulkSelection = () => {
            const selectedInstallments = new Map();
            [...installmentCheckboxes]
                .filter((checkbox) => checkbox.checked)
                .forEach((checkbox) => selectedInstallments.set(checkbox.value, Number(checkbox.dataset.payableAmount)));
            const total = [...selectedInstallments.values()].reduce((sum, amount) => sum + amount, 0);

            bulkSubmit.disabled = selectedInstallments.size === 0;
            selectedCount.textContent = `${selectedInstallments.size} parcela${selectedInstallments.size === 1 ? '' : 's'} selecionada${selectedInstallments.size === 1 ? '' : 's'}`;
            selectedTotal.textContent = `${currencyFormatter.format(total)} a pagar`;
        };

        installmentCheckboxes.forEach((checkbox) => checkbox.addEventListener('change', updateBulkSelection));
        updateBulkSelection();
    </script>
</x-app-layout>
