<x-app-layout>
    <div class="px-4 md:px-8 py-6 space-y-4">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <h2 class="text-2xl font-bold text-gray-800 dark:text-white">Contas a Receber</h2>
                <p class="text-sm text-gray-500 dark:text-gray-400">Gerencie parcelas e baixas financeiras</p>
            </div>
            <div class="flex w-full flex-wrap gap-2 md:ml-auto md:w-auto md:justify-end">
                <a href="{{ route('accounts-receivable.print', request()->query()) }}" target="_blank" rel="noopener noreferrer"
                   class="px-4 py-2 border border-gray-300 dark:border-gray-600 rounded-xl text-sm font-bold text-gray-700 dark:text-gray-200">Imprimir</a>
                <a href="{{ route('accounts-receivable.print', array_merge(request()->query(), ['format' => 'thermal'])) }}" target="_blank" rel="noopener noreferrer"
                   class="px-4 py-2 border border-gray-300 dark:border-gray-600 rounded-xl text-sm font-bold text-gray-700 dark:text-gray-200">Térmica 80 mm</a>
                <a href="{{ route('accounts-receivable.export.csv', request()->query()) }}"
                   class="px-4 py-2 border border-gray-300 dark:border-gray-600 rounded-xl text-sm font-bold text-gray-700 dark:text-gray-200">CSV</a>
                <a href="{{ route('accounts-receivable.export.pdf', request()->query()) }}" target="_blank" rel="noopener noreferrer"
                   class="px-4 py-2 border border-gray-300 dark:border-gray-600 rounded-xl text-sm font-bold text-gray-700 dark:text-gray-200">PDF</a>
                <a href="{{ route('accounts-receivable.create') }}"
                   class="px-5 py-2 bg-orange-600 hover:bg-orange-700 text-white rounded-xl text-sm font-bold shadow-sm">+ Nova conta</a>
            </div>
        </div>

        @include('components.flash-message')
        @if($errors->any())
            <div class="bg-red-100 border-l-4 border-red-500 text-red-700 dark:bg-red-900/30 dark:border-red-400 dark:text-red-300 p-4 rounded-r-xl" role="alert">
                @foreach($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
        @endif

        <div class="sticky top-0 z-30 space-y-2 bg-gray-50 pb-2 dark:bg-slate-950" data-sticky-financial-actions>
            <form method="GET" action="{{ route('accounts-receivable.index') }}"
                  class="bg-white dark:bg-gray-800 p-3 sm:p-4 rounded-2xl border border-gray-100 dark:border-gray-700 shadow-md space-y-2">
                <div class="grid grid-cols-1 md:grid-cols-4 xl:grid-cols-6 gap-2">
                    <label class="md:col-span-2 xl:col-span-2">
                        <span class="sr-only">Buscar contas a receber</span>
                        <input type="search" name="search" value="{{ request('search') }}"
                               placeholder="Descrição, cliente ou OS" aria-label="Buscar contas a receber"
                               class="w-full rounded-xl border-gray-200 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200">
                    </label>
                    <label class="md:col-span-2 xl:col-span-1">
                        <span class="sr-only">Filtrar por cliente</span>
                        <select name="customer_id" aria-label="Filtrar por cliente"
                                class="w-full rounded-xl border-gray-200 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200">
                            <option value="">Todos os clientes</option>
                            @foreach($customers as $customer)
                                <option value="{{ $customer->id }}" @selected(request('customer_id') == $customer->id)>{{ $customer->name }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="md:col-span-2 xl:col-span-1">
                        <span class="sr-only">Número da ordem de serviço</span>
                        <input type="search" name="service_order" value="{{ request('service_order') }}"
                               placeholder="Nº da OS" aria-label="Número da ordem de serviço"
                               class="w-full rounded-xl border-gray-200 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200">
                    </label>
                    <fieldset class="md:col-span-2 xl:col-span-1">
                        <legend class="mb-1 text-xs font-bold uppercase text-gray-500 dark:text-gray-400">Vencimento entre</legend>
                        <div class="grid grid-cols-2 gap-2">
                            <input type="date" name="from" value="{{ request('from') }}" aria-label="Vencimento inicial"
                                   class="min-w-0 w-full rounded-xl border-gray-200 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200">
                            <input type="date" name="to" value="{{ request('to') }}" aria-label="Vencimento final"
                                   class="min-w-0 w-full rounded-xl border-gray-200 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200">
                        </div>
                    </fieldset>
                    <label class="md:col-span-2 xl:col-span-1">
                        <span class="sr-only">Filtrar por status</span>
                        <select name="status" aria-label="Filtrar por status"
                                class="w-full rounded-xl border-gray-200 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200">
                            <option value="">Todos os status</option>
                            @foreach(['open' => 'Em aberto (pendentes e parciais)', 'received' => 'Com recebimentos', 'paid' => 'Quitadas', 'canceled' => 'Canceladas'] as $value => $label)
                                <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </label>
                </div>
                <input type="hidden" name="per_page" value="{{ $installments->perPage() }}">
                <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                    <div class="flex flex-wrap items-center gap-2">
                        <label for="group-by" class="text-sm font-bold text-gray-600 dark:text-gray-300">Agrupar por</label>
                        <select id="group-by" name="group_by"
                                class="rounded-xl border-gray-200 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200">
                            <option value="">Sem agrupamento</option>
                            <option value="customer" @selected($groupBy === 'customer')>Cliente</option>
                            <option value="service_order" @selected($groupBy === 'service_order')>Ordem de Serviço</option>
                            <option value="due_date" @selected($groupBy === 'due_date')>Vencimento</option>
                        </select>
                    </div>
                    <div class="flex shrink-0 items-center gap-3">
                        <button class="px-4 py-2 bg-gray-800 hover:bg-gray-700 text-white rounded-xl text-sm font-bold">Filtrar</button>
                        <a href="{{ route('accounts-receivable.index') }}" class="text-sm font-bold text-gray-500 dark:text-gray-300">Limpar</a>
                    </div>
                </div>
            </form>

            <form id="bulk-receive-form" method="POST" action="{{ route('accounts-receivable.bulk-receive') }}"
                  class="bg-orange-50 dark:bg-gray-800 p-3 sm:p-4 rounded-2xl border border-orange-100 dark:border-gray-700 flex flex-col lg:flex-row lg:items-end gap-3">
                @csrf
                <div class="flex-1">
                    <p class="font-bold text-gray-800 dark:text-gray-100">Baixa em lote</p>
                    <p class="text-xs text-gray-600 dark:text-gray-400">Recebe o saldo integral somente das parcelas selecionadas, inclusive parcelas parcialmente recebidas.</p>
                </div>
                <div>
                    <label for="bulk-receive-method" class="block text-xs font-bold mb-1 text-gray-600 dark:text-gray-300">Forma de recebimento</label>
                    <select id="bulk-receive-method" name="payment_method" required
                            class="rounded-xl border-gray-200 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200">
                        <option value="transfer">Transferência</option>
                        <option value="pix">PIX</option>
                        <option value="cash">Espécie</option>
                        <option value="boleto">Boleto</option>
                        <option value="card">Cartão</option>
                    </select>
                </div>
                <div>
                    <label for="bulk-received-at" class="block text-xs font-bold mb-1 text-gray-600 dark:text-gray-300">Data do recebimento</label>
                    <input id="bulk-received-at" type="date" name="paid_at" value="{{ now()->toDateString() }}" required
                           class="rounded-xl border-gray-200 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200">
                </div>
                <div class="flex items-center gap-3">
                    <div class="text-sm text-gray-600 dark:text-gray-300" aria-live="polite">
                        <span data-selected-count>0 parcelas selecionadas</span>
                        <span class="block font-bold" data-selected-total>R$ 0,00 a receber</span>
                    </div>
                    <button type="submit" data-bulk-submit disabled
                            class="px-4 py-2 bg-green-600 text-white rounded-xl text-sm font-bold disabled:opacity-50 disabled:cursor-not-allowed">
                        Dar baixa
                    </button>
                </div>
            </form>

        </div>

        @if($groups !== null)
            @forelse($groups as $groupName => $groupAccounts)
                <div class="space-y-3">
                    <h3 class="font-black text-gray-700 dark:text-gray-200">{{ $groupBy === 'due_date' ? \Carbon\Carbon::parse($groupName)->format('d/m/Y') : $groupName }}</h3>
                    @include('financial.accounts-receivable.partials.table', ['accounts' => $groupAccounts])
                </div>
            @empty
                @include('financial.accounts-receivable.partials.table', ['accounts' => collect()])
            @endforelse
        @else
            @include('financial.accounts-receivable.partials.table', ['accounts' => $installments])
        @endif

        <div class="bg-white dark:bg-gray-800 p-3 rounded-2xl border border-gray-100 dark:border-gray-700 shadow-md flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
            <form method="GET" action="{{ route('accounts-receivable.index') }}" class="flex items-center gap-2 text-sm text-gray-600 dark:text-gray-300">
                @foreach(['search', 'customer_id', 'service_order', 'from', 'to', 'status', 'group_by'] as $filter)
                    @if(request()->filled($filter))
                        <input type="hidden" name="{{ $filter }}" value="{{ request($filter) }}">
                    @endif
                @endforeach
                <label for="per-page" class="whitespace-nowrap">Registros por página</label>
                <select id="per-page" name="per_page" onchange="this.form.submit()"
                        class="rounded-lg border-gray-200 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200">
                    @foreach([10, 25, 50, 100] as $pageSize)
                        <option value="{{ $pageSize }}" @selected($installments->perPage() === $pageSize)>{{ $pageSize }}</option>
                    @endforeach
                </select>
            </form>
            <div class="overflow-x-auto text-sm">{{ $installments->links() }}</div>
        </div>
    </div>

    <script>
        const selectedCount = document.querySelector('[data-selected-count]');
        const selectedTotal = document.querySelector('[data-selected-total]');
        const bulkSubmit = document.querySelector('[data-bulk-submit]');
        const selectedInstallments = new Map();
        const currency = new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' });

        document.querySelectorAll('input[name="installment_ids[]"][data-receivable-amount]').forEach((checkbox) => {
            checkbox.addEventListener('change', () => {
                if (checkbox.checked) {
                    selectedInstallments.set(checkbox.value, Number(checkbox.dataset.receivableAmount));
                } else {
                    selectedInstallments.delete(checkbox.value);
                }

                const count = selectedInstallments.size;
                const total = [...selectedInstallments.values()].reduce((sum, amount) => sum + amount, 0);
                selectedCount.textContent = `${count} ${count === 1 ? 'parcela selecionada' : 'parcelas selecionadas'}`;
                selectedTotal.textContent = `${currency.format(total)} a receber`;
                bulkSubmit.disabled = count === 0;
            });
        });
    </script>
</x-app-layout>
