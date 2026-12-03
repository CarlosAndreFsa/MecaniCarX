<x-app-layout>
    {{-- Alertas Dinâmicos --}}
    <div class="space-y-4 mb-4 px-4 md:px-8 pt-4">
        @foreach (['success' => 'bg-green-100 border-green-500 text-green-700 dark:bg-green-900/30 dark:text-green-400', 
                   'edit' => 'bg-yellow-100 border-yellow-500 text-yellow-700 dark:bg-yellow-900/30 dark:text-yellow-400', 
                   'delete' => 'bg-red-100 border-red-500 text-red-700 dark:bg-red-900/30 dark:text-red-400',
                   'error' => 'bg-red-100 border-red-500 text-red-700 dark:bg-red-900/30 dark:text-red-400'] as $key => $style)
            
            @if(session($key))
                <div x-data="{ show: true }" 
                     x-show="show" 
                     x-init="setTimeout(() => show = false, 3000)"
                     x-transition:leave="transition ease-in duration-1000"
                     x-transition:leave-start="opacity-100"
                     x-transition:leave-end="opacity-0"
                     class="{{ $style }} border-l-4 p-4 shadow-sm flex justify-between items-center rounded-r-xl" 
                     role="alert">
                    <div>
                        <p class="font-bold">{{ ucfirst($key === 'delete' ? 'Excluído' : ($key === 'error' ? 'Erro' : ($key === 'edit' ? 'Editado' : 'Sucesso'))) }}</p>
                        <p class="text-sm">{{ session($key) }}</p>
                    </div>
                    <button @click="show = false" class="text-xl font-bold leading-none">&times;</button>
                </div>
            @endif
        @endforeach
    </div>

    <div class="px-4 md:px-8 space-y-6 pb-8">
        {{-- HEADER --}}
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <h2 class="text-2xl font-bold text-gray-800 dark:text-white tracking-tight">
                    {{ auth()->user()->role === 'client' ? 'Minhas Ordens de Serviço' : 'Ordens de Serviço' }}
                </h2>
                <p class="text-sm text-gray-500 dark:text-gray-400">
                    {{ auth()->user()->role === 'client' ? 'Acompanhe o andamento dos seus serviços.' : 'Gerencie as manutenções da sua oficina' }}
                </p>
            </div>
            <div class="flex gap-3">
                @if(auth()->user()->role !== 'client')
                    <a href="{{ route('service-orders.create') }}"
                       class="w-full sm:w-auto px-5 py-2 bg-orange-600 text-white rounded-xl hover:bg-orange-700 shadow-lg shadow-orange-600/20 transition font-bold text-sm text-center">
                        + Nova OS
                    </a>
                @endif
            </div>
        </div>

        @if($errors->any())
            <div class="rounded-xl border-l-4 border-red-500 bg-red-50 p-4 text-sm text-red-700 dark:bg-red-900/30 dark:text-red-300" role="alert">
                <p class="font-bold">Não foi possível avançar o status da OS:</p>
                <ul class="mt-1 list-inside list-disc">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- FILTRO --}}
        <div class="bg-white dark:bg-gray-800 p-5 rounded-2xl border border-gray-100 dark:border-gray-700 shadow-sm">
            <form id="filter-form" action="{{ route('service-orders.index') }}" method="GET" class="flex flex-col md:flex-row gap-4">
                <div class="flex-1 relative">
                    <input type="text" 
                        id="search-input"
                        name="search" 
                        value="{{ request('search') }}" 
                        placeholder="{{ auth()->user()->role === 'client' ? 'Nº OS ou placa do veículo...' : 'Nº OS, Nome ou ID do Cliente...' }}"
                        class="w-full bg-gray-50 dark:bg-gray-900 border-gray-200 dark:border-gray-700 rounded-xl focus:ring-orange-500 focus:border-orange-500 text-gray-700 dark:text-gray-200 transition-all">
                </div>

                <div class="w-full md:w-64">
                    <select name="status" id="status-select" class="w-full bg-gray-50 dark:bg-gray-900 border-gray-200 dark:border-gray-700 rounded-xl focus:ring-orange-500 focus:border-orange-500 text-gray-700 dark:text-gray-200 transition-all">
                        <option value="">Todos os Status</option>
                        <option value="open" {{ request('status') == 'open' ? 'selected' : '' }}>Aberta</option>
                        <option value="in_progress" {{ request('status') == 'in_progress' ? 'selected' : '' }}>Em andamento</option>
                        <option value="completed" {{ request('status') == 'completed' ? 'selected' : '' }}>Concluída</option>
                        <option value="canceled" {{ request('status') == 'canceled' ? 'selected' : '' }}>Cancelada</option>
                    </select>
                </div>
                <input type="hidden" name="per_page" value="{{ request('per_page', 10) }}">
            </form>
        </div>

        <div class="xl:hidden space-y-3">
            @forelse($orders as $service_order)
                <article class="min-w-0 space-y-4 rounded-2xl border border-gray-100 bg-white p-4 dark:border-gray-700 dark:bg-gray-800">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <h3 class="break-words font-bold text-orange-600 dark:text-orange-500">#{{ $service_order->number }}</h3>
                            <p class="mt-1 break-words text-sm font-semibold text-gray-800 dark:text-gray-200">{{ $service_order->customer->name }}</p>
                            <p class="text-xs text-gray-500 dark:text-gray-400">
                                {{ $service_order->vehicle->plate ?? 'Sem veículo' }}
                                @if($service_order->vehicle?->model)
                                    · {{ $service_order->vehicle->model }}
                                @endif
                            </p>
                        </div>
                        @include('serviceOrder.partials.status-badge', ['status' => $service_order->status])
                    </div>

                    <dl class="grid grid-cols-1 gap-3 text-sm text-gray-700 dark:text-gray-300 sm:grid-cols-2">
                        <div>
                            <dt class="text-xs uppercase text-gray-500 dark:text-gray-400">Entrada</dt>
                            <dd>{{ \Carbon\Carbon::parse($service_order->entry_date)->format('d/m/Y') }}{{ $service_order->entry_time ? ' às '.substr($service_order->entry_time, 0, 5) : '' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs uppercase text-gray-500 dark:text-gray-400">Previsão de saída</dt>
                            <dd>
                                {{ $service_order->delivery_date ? \Carbon\Carbon::parse($service_order->delivery_date)->format('d/m/Y') : '—' }}
                                @if($service_order->delivery_time)
                                    às {{ substr($service_order->delivery_time, 0, 5) }}
                                @endif
                            </dd>
                        </div>
                        @if(auth()->user()->role !== 'client' && $service_order->mechanic)
                            <div>
                                <dt class="text-xs uppercase text-gray-500 dark:text-gray-400">Mecânico</dt>
                                <dd>{{ $service_order->mechanic->name }}</dd>
                            </div>
                        @endif
                    </dl>

                    <div class="grid grid-cols-2 gap-2 border-t border-gray-100 pt-3 dark:border-gray-700 sm:grid-cols-4">
                        <a href="{{ route('service-orders.show', $service_order) }}"
                           class="flex items-center justify-center rounded-lg py-2 text-xs font-bold text-gray-600 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-700">
                            Ver
                        </a>
                        @if(auth()->user()->role !== 'client')
                            <a href="{{ route('service-orders.edit', $service_order) }}"
                               class="flex items-center justify-center rounded-lg py-2 text-xs font-bold text-blue-600 hover:bg-blue-50 dark:text-blue-400 dark:hover:bg-gray-700">
                                Editar
                            </a>
                            @include('serviceOrder.partials.advance-status-action', ['service_order' => $service_order])
                            <form action="{{ route('service-orders.destroy', $service_order) }}" method="POST" onsubmit="return confirm('Excluir esta OS?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="w-full rounded-lg py-2 text-xs font-bold text-red-600 hover:bg-red-50 dark:text-red-400 dark:hover:bg-gray-700">
                                    Excluir
                                </button>
                            </form>
                        @endif
                    </div>
                </article>
            @empty
                <div class="rounded-2xl border border-gray-100 bg-white p-8 text-center text-gray-500 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-400">
                    Nenhuma ordem de serviço encontrada.
                </div>
            @endforelse
        </div>

        {{-- TABELA --}}
        <div class="hidden xl:block bg-white dark:bg-gray-800 shadow-xl rounded-2xl border border-gray-100 dark:border-gray-700 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left">
                    <thead class="bg-gray-50/50 dark:bg-gray-900/30 border-b border-gray-100 dark:border-gray-700">
                        <tr>
                            <th class="p-4 text-xs font-black text-gray-500 dark:text-gray-400 uppercase tracking-widest">Número</th>
                            <th class="p-4 text-xs font-black text-gray-500 dark:text-gray-400 uppercase tracking-widest">Cliente</th>
                            <th class="p-4 text-xs font-black text-gray-500 dark:text-gray-400 uppercase tracking-widest">Data Entrada</th>
                            <th class="p-4 text-xs font-black text-gray-500 dark:text-gray-400 uppercase tracking-widest">Status</th>
                            <th class="p-4 text-xs font-black text-gray-500 dark:text-gray-400 uppercase tracking-widest text-center">Veículo</th>
                            <th class="p-4 text-xs font-black text-gray-500 dark:text-gray-400 uppercase tracking-widest text-center">Ações</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                        @forelse ($orders as $service_order)
                            <tr class="hover:bg-gray-50/50 dark:hover:bg-gray-700/30 transition">
                                <td class="p-4 text-sm font-bold text-orange-600 dark:text-orange-500">
                                    #{{ $service_order->number }}
                                </td>
                                <td class="p-4">
                                    <div class="text-sm font-semibold text-gray-800 dark:text-gray-200">{{ $service_order->customer->name }}</div>
                                    <div class="text-xs text-gray-500 dark:text-gray-400">{{ $service_order->vehicle->plate ?? 'S/ Veículo' }}</div>
                                    @if(auth()->user()->role !== 'client' && $service_order->mechanic)
                                        <div class="text-xs text-gray-500 dark:text-gray-400">Mecânico: {{ $service_order->mechanic->name }}</div>
                                    @endif
                                </td>
                                <td class="p-4 text-sm text-gray-600 dark:text-gray-400">
                                    {{ \Carbon\Carbon::parse($service_order->entry_date)->format('d/m/Y') }}
                                    @if($service_order->entry_time)
                                        <div class="text-xs">{{ substr($service_order->entry_time, 0, 5) }}</div>
                                    @endif
                                    @if($service_order->delivery_date)
                                        <div class="mt-1 text-xs text-gray-500 dark:text-gray-500">
                                            Saída: {{ \Carbon\Carbon::parse($service_order->delivery_date)->format('d/m/Y') }}
                                            @if($service_order->delivery_time)
                                                às {{ substr($service_order->delivery_time, 0, 5) }}
                                            @endif
                                        </div>
                                    @endif
                                </td>
                                <td class="p-4">
                                    @include('serviceOrder.partials.status-badge', ['status' => $service_order->status])
                                </td>
                                <td class="p-4 text-sm text-gray-600 dark:text-gray-400 text-center">
                                    {{ $service_order->vehicle->model ?? 'S/ Modelo' }}
                                </td>
                                <td class="p-4">
                                    <div class="flex justify-center gap-2">
                                        <a href="{{ route('service-orders.show', $service_order) }}" class="p-2 text-gray-400 hover:text-orange-600 transition-colors" title="Ver">
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                        </a>
                                        @if(auth()->user()->role !== 'client')
                                            <a href="{{ route('service-orders.edit', $service_order) }}" class="p-2 text-gray-400 hover:text-blue-500 transition-colors" title="Editar">
                                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2v-5M16.5 3.5a2.121 2.121 0 113 3L7 19l-4 1 1-4L16.5 3.5z"/></svg>
                                            </a>
                                            @include('serviceOrder.partials.advance-status-action', ['service_order' => $service_order])
                                            <form action="{{ route('service-orders.destroy', $service_order) }}" method="POST" onsubmit="return confirm('Excluir OS?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="p-2 text-gray-400 hover:text-red-500 transition-colors" title="Excluir">
                                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="p-10 text-center text-gray-500 dark:text-gray-400 italic">Nenhuma Ordem de Serviço encontrada.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="flex flex-col gap-4 pt-2 sm:flex-row sm:items-center sm:justify-between">
            <form id="service-order-page-size-form" method="GET" action="{{ route('service-orders.index') }}"
                  class="flex items-center gap-3 text-sm text-gray-600 dark:text-gray-300">
                <input type="hidden" name="search" value="{{ request('search') }}">
                <input type="hidden" name="status" value="{{ request('status') }}">
                <label for="service-order-page-size" class="whitespace-nowrap">Exibir registros:</label>
                <select id="service-order-page-size" name="per_page" onchange="this.form.submit()"
                        class="rounded-xl border-gray-200 bg-white text-gray-700 focus:border-orange-500 focus:ring-orange-500 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200">
                    @foreach([10, 25, 50, 100] as $pageSize)
                        <option value="{{ $pageSize }}" @selected((int) request('per_page', 10) === $pageSize)>{{ $pageSize }}</option>
                    @endforeach
                </select>
            </form>
            <div>{{ $orders->links() }}</div>
        </div>
    </div>

    <dialog id="complete-order-dialog"
            class="w-full max-w-xl rounded-2xl border border-gray-200 bg-white p-0 text-gray-800 shadow-2xl backdrop:bg-gray-950/60 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200">
        <form id="complete-order-form" method="POST" class="space-y-5 p-6">
            @csrf
            @method('PATCH')
            <input type="hidden" id="completion-service-order-id" name="service_order_id" value="{{ old('service_order_id') }}">
            <div class="flex items-start justify-between gap-4">
                <div>
                    <h2 id="complete-order-title" class="text-lg font-black">Concluir ordem de serviço</h2>
                    <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Informe quando o veículo saiu da oficina.</p>
                </div>
                <button type="button" id="close-completion-dialog" class="rounded-lg px-2 text-2xl leading-none text-gray-500 hover:bg-gray-100 dark:hover:bg-gray-700" aria-label="Fechar">&times;</button>
            </div>

            <div>
                <label for="actual_exit_at" class="mb-1 block text-sm font-bold">Data e horário reais da saída *</label>
                <input type="datetime-local" id="actual_exit_at" name="actual_exit_at" value="{{ old('actual_exit_at') }}" required
                       class="w-full rounded-xl border-gray-200 bg-gray-50 text-sm dark:border-gray-700 dark:bg-gray-900">
                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">A saída não pode ser anterior à entrada nem estar no futuro.</p>
                @error('actual_exit_at')
                    <p class="mt-1 text-xs font-bold text-red-600" role="alert">{{ $message }}</p>
                @enderror
            </div>

            @if(in_array(auth()->user()->role, ['admin', 'super-admin'], true))
                <div class="space-y-4 rounded-xl border border-gray-200 p-4 dark:border-gray-700">
                    <p class="text-sm">Valor total da OS: <strong id="completion-order-total">R$ 0,00</strong></p>
                    <label class="flex items-center gap-3 text-sm font-bold">
                        <input type="hidden" name="generate_receivable" value="0">
                        <input type="checkbox" id="completion-generate-receivable" name="generate_receivable" value="1" {{ old('generate_receivable', true) ? 'checked' : '' }} class="rounded border-gray-300 text-orange-600 focus:ring-orange-500">
                        Gerar conta a receber ao concluir
                    </label>
                    @error('generate_receivable')
                        <p class="text-xs font-bold text-red-600" role="alert">{{ $message }}</p>
                    @enderror
                    <p id="completion-zero-total-warning" class="hidden text-xs font-bold text-red-600" role="alert">
                        Não é possível gerar uma conta a receber com valor total zerado ou negativo. Desmarque a opção para concluir sem gerar o financeiro.
                    </p>

                    <div id="completion-payment-options" class="space-y-4">
                        <div>
                            <label for="completion-payment-mode" class="mb-1 block text-xs font-bold text-gray-500 dark:text-gray-400">Forma de recebimento</label>
                            <select name="payment_mode" id="completion-payment-mode"
                                    class="w-full rounded-xl border-gray-200 bg-gray-50 text-sm dark:border-gray-700 dark:bg-gray-900">
                                <option value="immediate" @selected(old('payment_mode', 'immediate') === 'immediate')>Recebimento imediato</option>
                                <option value="installments" @selected(old('payment_mode') === 'installments')>Parcelado</option>
                            </select>
                        </div>
                        <div id="completion-immediate-method">
                            <label for="completion-payment-method" class="mb-1 block text-xs font-bold text-gray-500 dark:text-gray-400">Método</label>
                            <select name="payment_method" id="completion-payment-method"
                                    class="w-full rounded-xl border-gray-200 bg-gray-50 text-sm dark:border-gray-700 dark:bg-gray-900">
                                <option value="cash" @selected(old('payment_method', 'cash') === 'cash')>Espécie</option>
                                <option value="pix" @selected(old('payment_method') === 'pix')>PIX</option>
                                <option value="card" @selected(old('payment_method') === 'card')>Cartão</option>
                            </select>
                        </div>
                        <div id="completion-installment-options" class="hidden grid grid-cols-2 gap-3">
                            <div>
                                <label for="completion-installments" class="mb-1 block text-xs font-bold text-gray-500 dark:text-gray-400">Parcelas</label>
                                <input type="number" id="completion-installments" name="receivable_installments" min="1" max="60"
                                       value="{{ old('receivable_installments', 1) }}"
                                       class="w-full rounded-xl border-gray-200 bg-gray-50 text-sm dark:border-gray-700 dark:bg-gray-900">
                            </div>
                            <div>
                                <label for="completion-first-due-date" class="mb-1 block text-xs font-bold text-gray-500 dark:text-gray-400">1º vencimento</label>
                                <input type="date" id="completion-first-due-date" name="first_due_date"
                                       value="{{ old('first_due_date', now()->toDateString()) }}"
                                       class="w-full rounded-xl border-gray-200 bg-gray-50 text-sm dark:border-gray-700 dark:bg-gray-900">
                            </div>
                        </div>
                    </div>
                </div>
            @endif

            <div class="flex justify-end gap-3 border-t border-gray-100 pt-4 dark:border-gray-700">
                <button type="button" id="cancel-completion" class="rounded-xl px-4 py-2 text-sm font-bold text-gray-600 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-700">Cancelar</button>
                <button type="submit" class="rounded-xl bg-green-600 px-4 py-2 text-sm font-bold text-white hover:bg-green-700">Confirmar conclusão</button>
            </div>
        </form>
    </dialog>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const form = document.getElementById('filter-form');
            const searchInput = document.getElementById('search-input');
            const statusSelect = document.getElementById('status-select');
            const completionDialog = document.getElementById('complete-order-dialog');
            const completionForm = document.getElementById('complete-order-form');
            const actualExitInput = document.getElementById('actual_exit_at');
            const serviceOrderIdInput = document.getElementById('completion-service-order-id');
            const completionTotal = document.getElementById('completion-order-total');
            const zeroTotalWarning = document.getElementById('completion-zero-total-warning');
            const generateReceivable = document.getElementById('completion-generate-receivable');
            const paymentOptions = document.getElementById('completion-payment-options');
            const paymentMode = document.getElementById('completion-payment-mode');
            const immediateMethod = document.getElementById('completion-immediate-method');
            const paymentMethod = document.getElementById('completion-payment-method');
            const installmentOptions = document.getElementById('completion-installment-options');
            const installmentInputs = [
                document.getElementById('completion-installments'),
                document.getElementById('completion-first-due-date'),
            ];
            let currentOrderTotal = 0;
            let timer;

            if (searchInput) {
                searchInput.addEventListener('input', () => {
                    clearTimeout(timer);
                    timer = setTimeout(() => form.submit(), 500);
                });

                if (searchInput.value !== '') {
                    searchInput.focus();
                    const value = searchInput.value;
                    searchInput.value = '';
                    searchInput.value = value;
                }
            }

            if (statusSelect) {
                statusSelect.addEventListener('change', () => form.submit());
            }

            function syncFinanceOptions() {
                if (!generateReceivable) return;

                const enabled = generateReceivable.checked;
                paymentOptions.classList.toggle('hidden', !enabled);
                paymentMode.disabled = !enabled;
                const installments = enabled && paymentMode.value === 'installments';
                immediateMethod.classList.toggle('hidden', installments || !enabled);
                paymentMethod.disabled = !enabled || installments;
                installmentOptions.classList.toggle('hidden', !installments);
                installmentInputs.forEach(input => input.disabled = !installments);
                zeroTotalWarning.classList.toggle('hidden', !enabled || currentOrderTotal > 0);
            }

            document.querySelectorAll('[data-open-completion]').forEach(button => {
                button.addEventListener('click', () => {
                    completionForm.action = button.dataset.action;
                    serviceOrderIdInput.value = button.dataset.orderId;
                    currentOrderTotal = Number(button.dataset.total);
                    actualExitInput.min = button.dataset.entryAt;
                    if (completionTotal) {
                        completionTotal.textContent = currentOrderTotal.toLocaleString('pt-BR', {
                            style: 'currency',
                            currency: 'BRL',
                        });
                    }
                    zeroTotalWarning?.classList.add('hidden');
                    syncFinanceOptions();
                    completionDialog.showModal();
                    actualExitInput.focus();
                });
            });

            if (generateReceivable) {
                generateReceivable.addEventListener('change', syncFinanceOptions);
                paymentMode.addEventListener('change', syncFinanceOptions);
                syncFinanceOptions();
            }

            const closeCompletionDialog = () => completionDialog.close();
            document.getElementById('close-completion-dialog').addEventListener('click', closeCompletionDialog);
            document.getElementById('cancel-completion').addEventListener('click', closeCompletionDialog);

            if (completionForm) {
                completionForm.addEventListener('submit', event => {
                    if (generateReceivable?.checked && currentOrderTotal <= 0) {
                        event.preventDefault();
                        zeroTotalWarning.classList.remove('hidden');
                    }
                });
            }

            const oldServiceOrderId = @json(old('service_order_id'));
            if (oldServiceOrderId) {
                const restoreButton = Array.from(document.querySelectorAll('[data-open-completion]'))
                    .find(button => button.dataset.orderId === String(oldServiceOrderId));
                if (restoreButton) {
                    restoreButton.click();
                }
            }
        });
    </script>
</x-app-layout>