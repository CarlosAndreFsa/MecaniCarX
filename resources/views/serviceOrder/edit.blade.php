<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center px-4 md:px-8">
            <div>
                <h2 class="text-2xl font-bold text-gray-800 dark:text-white tracking-tight">
                    Editar Ordem de Serviço <span class="text-orange-600">#{{ $service_order->number }}</span>
                </h2>
                <p class="text-sm text-gray-500 dark:text-gray-400 font-medium italic">Atualize os dados do atendimento no MecaniCarX</p>
            </div>

            <div class="flex gap-3">
                <a href="{{ route('service-orders.index') }}"
                   class="px-5 py-2 bg-white dark:bg-gray-800 text-gray-700 dark:text-gray-300 rounded-xl border border-gray-200 dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-700 transition font-semibold text-sm shadow-sm">
                    Cancelar
                </a>
                <button type="submit" form="main-form"
                        class="px-5 py-2 bg-orange-600 text-white rounded-xl hover:bg-orange-700 shadow-lg shadow-orange-600/20 transition font-bold text-sm">
                    Atualizar Ordem
                </button>
            </div>
        </div>
    </x-slot>

    <div class="pt-4 pb-8 w-full">
        <div class="px-4 md:px-8">
            <form id="main-form" method="POST" action="{{ route('service-orders.update', $service_order) }}" class="space-y-6">
                @csrf
                @method('PUT')

                <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                    
                    {{-- COLUNA DA ESQUERDA --}}
                    <div class="lg:col-span-2 space-y-6">
                        <div class="bg-white dark:bg-gray-800 border border-l-4 rounded-2xl shadow-sm p-6 border-gray-100 border-l-green-500 dark:border-gray-700 dark:border-l-green-400">
                            <h3 class="text-lg font-bold text-gray-700 dark:text-gray-200 mb-6 border-b dark:border-gray-700 pb-2 flex items-center gap-2">
                                <svg class="w-5 h-5 text-orange-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                                Identificação
                            </h3>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                {{-- Cliente --}}
                                <div>
                                    <label class="block text-sm font-bold text-gray-700 dark:text-gray-300 mb-2"> Cliente Proprietário </label>
<select name="customer_id" id="customer_id" class="w-full" required placeholder="Pesquisar cliente..."></select>                                    @error('customer_id') <p class="text-red-600 text-xs mt-1 font-bold">{{ $message }}</p> @enderror
                                </div>

                                {{-- Veículo --}}
                                <div>
                                    <label class="block text-sm font-bold text-gray-700 dark:text-gray-300 mb-2"> Veículo </label>
                                    <div class="flex gap-2">
                                        <select name="vehicle_id" id="vehicle_id"
                                                class="min-w-0 flex-1 bg-gray-50 dark:bg-gray-900 border-gray-200 dark:border-gray-700 rounded-xl focus:ring-orange-500 text-gray-700 dark:text-gray-200 text-sm font-semibold"
                                                required disabled>
                                            <option value="">Selecione o cliente primeiro</option>
                                        </select>
                                        <button type="button" id="btn-new-vehicle" data-open-service-order-vehicle-modal
                                                title="Cadastrar um novo veículo para este cliente"
                                                class="hidden shrink-0 items-center gap-1 rounded-xl border border-orange-200 bg-orange-50 px-3 py-2 text-xs font-bold text-orange-700 shadow-sm transition hover:bg-orange-600 hover:text-white dark:border-orange-800/50 dark:bg-orange-900/20 dark:text-orange-400 dark:hover:bg-orange-600 dark:hover:text-white">
                                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                                            <span>Adicionar veículo</span>
                                        </button>
                                    </div>
                                    <p id="vehicle-msg" class="mt-2 hidden text-xs font-semibold text-orange-600 dark:text-orange-400" role="status"></p>
                                    @error('vehicle_id') <p class="text-red-600 text-xs mt-1 font-bold">{{ $message }}</p> @enderror
                                </div>

                                {{-- Título --}}
                                <div class="md:col-span-2">
                                    <label class="block text-sm font-bold text-gray-700 dark:text-gray-300 mb-2"> Título da Ordem </label>
                                    <input type="text" name="title" value="{{ old('title', $service_order->title) }}"
                                           class="w-full bg-gray-50 dark:bg-gray-900 border-gray-200 dark:border-gray-700 rounded-xl focus:ring-orange-500 text-gray-700 dark:text-gray-200 shadow-sm">
                                </div>
                                <div class="md:col-span-2">
                                    <label for="mechanic_id" class="block text-sm font-bold text-gray-700 dark:text-gray-300 mb-2">Mecânico responsável</label>
                                    <select id="mechanic_id" name="mechanic_id"
                                            class="w-full bg-gray-50 dark:bg-gray-900 border-gray-200 dark:border-gray-700 rounded-xl text-sm text-gray-700 dark:text-gray-200">
                                        <option value="">Não atribuído</option>
                                        @foreach($mechanics as $mechanic)
                                            <option value="{{ $mechanic->id }}" @selected(old('mechanic_id', $service_order->mechanic_id) == $mechanic->id)>{{ $mechanic->name }}</option>
                                        @endforeach
                                    </select>
                                    @error('mechanic_id') <p class="text-red-600 text-xs mt-1 font-bold">{{ $message }}</p> @enderror
                                    @if($mechanics->isEmpty())
                                        <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Cadastre um usuário ativo com perfil de funcionário para atribuir esta OS.</p>
                                    @endif
                                </div>
                            </div>
                        </div>

                        {{-- CARD DESCRIÇÕES --}}
                        <div class="bg-white dark:bg-gray-800 border border-l-4 rounded-2xl shadow-sm p-6 border-gray-100 border-l-orange-600 dark:border-gray-700 dark:border-l-orange-400">
                            <h3 class="text-lg font-bold text-gray-700 dark:text-gray-200 mb-6 border-b dark:border-gray-700 pb-2 flex items-center gap-2">
                                <svg class="w-5 h-5 text-orange-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                Detalhamento
                            </h3>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                <div>
                                    <label class="block text-sm font-bold text-gray-700 dark:text-gray-300 mb-2">
                                        Relato do Cliente <span class="text-red-600 dark:text-red-400" aria-hidden="true">*</span>
                                    </label>
                                    <textarea name="customer_description" rows="5"
                                              class="w-full bg-gray-50 dark:bg-gray-900 border-gray-200 dark:border-gray-700 rounded-xl focus:ring-orange-500 text-gray-700 dark:text-gray-200 text-sm">{{ old('customer_description', $service_order->customer_description) }}</textarea>
                                    @error('customer_description')
                                        <p class="text-red-600 text-xs mt-1 font-bold" role="alert">{{ $message }}</p>
                                    @enderror
                                </div>
                                <div>
                                    <label for="parts_request" class="block text-sm font-bold text-gray-700 dark:text-gray-300 mb-2">Solicitação de peças pelo mecânico</label>
                                    <textarea id="parts_request" name="parts_request" rows="5" maxlength="5000"
                                              placeholder="Descreva as peças, quantidades e observações necessárias..."
                                              class="w-full bg-gray-50 dark:bg-gray-900 border-gray-200 dark:border-gray-700 rounded-xl focus:ring-orange-500 text-gray-700 dark:text-gray-200 text-sm">{{ old('parts_request', $service_order->parts_request) }}</textarea>
                                    @error('parts_request') <p class="text-red-600 text-xs mt-1 font-bold">{{ $message }}</p> @enderror
                                </div>
                                <div>
                                    <label class="block text-sm font-bold text-gray-700 dark:text-gray-300 mb-2"> Diagnóstico Técnico </label>
                                    <textarea name="technical_description" rows="5"
                                              class="w-full bg-gray-50 dark:bg-gray-900 border-gray-200 dark:border-gray-700 rounded-xl focus:ring-orange-500 text-gray-700 dark:text-gray-200 text-sm">{{ old('technical_description', $service_order->technical_description) }}</textarea>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- COLUNA DA DIREITA --}}
                    <div class="space-y-6">
                        {{-- STATUS E DATAS --}}
                        <div class="bg-white dark:bg-gray-800 border border-l-4 rounded-2xl shadow-sm p-6 border-gray-100 border-l-blue-500 dark:border-gray-700 dark:border-l-blue-400">
                            <h3 class="text-sm font-black text-gray-500 dark:text-gray-400 uppercase tracking-widest mb-4">Gerenciamento</h3>
                            
                            <div class="space-y-4">
                                <div>
                                    <label class="block text-xs font-bold text-gray-500 dark:text-gray-400 mb-1">Status</label>
                                    <select name="status" id="status_select" class="w-full bg-gray-50 dark:bg-gray-900 border-gray-200 dark:border-gray-700 rounded-xl focus:ring-orange-500 text-sm font-bold">
                                        <option value="open" {{ old('status', $service_order->status) == 'open' ? 'selected' : '' }}>Aberta</option>
                                        <option value="in_progress" {{ old('status', $service_order->status) == 'in_progress' ? 'selected' : '' }}>Em andamento</option>
                                        <option value="completed" {{ old('status', $service_order->status) == 'completed' ? 'selected' : '' }}>Concluída</option>
                                        <option value="canceled" {{ old('status', $service_order->status) == 'canceled' ? 'selected' : '' }}>Cancelada</option>
                                    </select>
                                </div>

                                <div id="actual-exit-field" class="hidden">
                                    <label for="actual_exit_at" class="block text-xs font-bold text-gray-500 dark:text-gray-400 mb-1">
                                        Data e horário reais da saída do veículo *
                                    </label>
                                    <input type="datetime-local" id="actual_exit_at" name="actual_exit_at"
                                           value="{{ old('actual_exit_at') }}"
                                           class="w-full bg-gray-50 dark:bg-gray-900 border-gray-200 dark:border-gray-700 rounded-xl text-sm font-bold text-gray-700 dark:text-gray-200">
                                    <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">O sistema também registrará automaticamente quando esta saída for lançada.</p>
                                    @error('actual_exit_at') <p class="text-red-600 text-xs mt-1 font-bold">{{ $message }}</p> @enderror
                                </div>

                                @if($service_order->status === 'completed')
                                    <div class="rounded-xl border border-gray-200 bg-gray-50 p-3 text-xs dark:border-gray-700 dark:bg-gray-900">
                                        <p class="font-bold text-gray-700 dark:text-gray-200">
                                            Saída real: {{ $latestVehicleExit?->vehicle_exit_at?->format('d/m/Y H:i') ?? 'Sem registro anterior ao início do controle' }}
                                        </p>
                                        @if($latestVehicleExit)
                                            <p class="mt-1 text-gray-500 dark:text-gray-400">
                                                Registrada no sistema em {{ $latestVehicleExit->changed_at->format('d/m/Y H:i') }}
                                            </p>
                                        @endif
                                    </div>
                                @endif

                                @php
                                    $entryAt = old('entry_at');
                                    if ($entryAt === null) {
                                        $entryAt = $service_order->entry_date
                                            ? \Carbon\Carbon::parse($service_order->entry_date.' '.($service_order->entry_time ?: '00:00'))->format('Y-m-d\TH:i')
                                            : '';
                                    }
                                    $entryAt = (string) $entryAt;
                                @endphp
                                <input type="hidden" id="entry_at" name="entry_at" value="{{ $entryAt }}">
                                <div>
                                    <p class="block text-xs font-bold text-gray-500 dark:text-gray-400 mb-1">Entrada do veículo *</p>
                                    <div class="grid grid-cols-2 gap-3">
                                        <div>
                                            <label for="entry_date" class="mb-1 block text-xs font-semibold text-gray-500 dark:text-gray-400">Data de entrada</label>
                                            <input type="date" id="entry_date" required value="{{ substr($entryAt, 0, 10) }}"
                                                   class="w-full min-w-0 bg-gray-50 dark:bg-gray-900 border-gray-200 dark:border-gray-700 rounded-xl text-sm font-bold text-gray-700 dark:text-gray-200">
                                        </div>
                                        <div>
                                            <label for="entry_time" class="mb-1 block text-xs font-semibold text-gray-500 dark:text-gray-400">Horário de entrada</label>
                                            <input type="time" id="entry_time" required value="{{ substr($entryAt, 11, 5) }}"
                                                   class="w-full min-w-0 bg-gray-50 dark:bg-gray-900 border-gray-200 dark:border-gray-700 rounded-xl text-sm font-bold text-gray-700 dark:text-gray-200">
                                        </div>
                                    </div>
                                    @error('entry_at') <p class="text-red-600 text-xs mt-1 font-bold">{{ $message }}</p> @enderror
                                </div>

                                <div class="grid grid-cols-2 gap-3">
                                    <div>
                                        <label for="delivery_date" class="block text-xs font-bold text-gray-500 dark:text-gray-400 mb-1">Data prevista de saída</label>
                                        <input type="date" id="delivery_date" name="delivery_date"
                                               value="{{ old('delivery_date', $service_order->delivery_date) }}"
                                               class="w-full min-w-0 bg-gray-50 dark:bg-gray-900 border-gray-200 dark:border-gray-700 rounded-xl text-sm font-bold text-gray-700 dark:text-gray-200 disabled:opacity-30">
                                        @error('delivery_date') <p class="text-red-600 text-xs mt-1 font-bold">{{ $message }}</p> @enderror
                                    </div>
                                    <div>
                                        <label for="delivery_time" class="block text-xs font-bold text-gray-500 dark:text-gray-400 mb-1">Horário previsto</label>
                                        <input type="time" id="delivery_time" name="delivery_time"
                                               value="{{ old('delivery_time', $service_order->delivery_time ? substr($service_order->delivery_time, 0, 5) : '') }}"
                                               class="w-full min-w-0 bg-gray-50 dark:bg-gray-900 border-gray-200 dark:border-gray-700 rounded-xl text-sm font-bold text-gray-700 dark:text-gray-200 disabled:opacity-30">
                                        @error('delivery_time') <p class="text-red-600 text-xs mt-1 font-bold">{{ $message }}</p> @enderror
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- FINANCEIRO --}}
                        <div class="bg-white dark:bg-gray-800 border rounded-2xl shadow-sm p-6 border-gray-100 dark:border-gray-700 border-l-4 border-l-orange-600">
                            <h3 class="text-sm font-black text-gray-500 dark:text-gray-400 uppercase tracking-widest mb-4">Financeiro</h3>
                            
                            <div class="space-y-4">
                                <div>
                                    <label class="block text-xs font-bold text-gray-500 dark:text-gray-400 mb-1">Mão de Obra (R$)</label>
                                    <input type="number" step="0.01" id="labor_cost" name="labor_cost" 
                                           value="{{ number_format(old('labor_cost', $service_order->labor_cost), 2, '.', '') }}"
                                           class="w-full bg-gray-50 dark:bg-gray-900 border-gray-200 dark:border-gray-700 rounded-xl text-right font-mono font-bold">
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-gray-500 dark:text-gray-400 mb-1">Peças (R$)</label>
                                    <input type="number" step="0.01" id="parts_cost" name="parts_cost" 
                                           value="{{ number_format(old('parts_cost', $service_order->parts_cost), 2, '.', '') }}"
                                           class="w-full bg-gray-50 dark:bg-gray-900 border-gray-200 dark:border-gray-700 rounded-xl text-right font-mono font-bold">
                                </div>
                                <div class="pt-4 border-t dark:border-gray-700">
                                    <label class="block text-xs font-black text-orange-600 uppercase mb-1">Total Geral</label>
                                    <input type="number" step="0.01" id="total" name="total" 
                                           value="{{ number_format(old('total', $service_order->total), 2, '.', '') }}" readonly
                                           class="w-full bg-orange-50 dark:bg-orange-900/20 border-orange-200 dark:border-orange-800 font-black text-orange-600 rounded-xl text-right text-lg font-mono">
                                </div>
                            </div>

                            @if(in_array(auth()->user()->role, ['admin', 'super-admin']) && $service_order->status !== 'completed')
                                <div id="receivable-options" class="bg-white dark:bg-gray-800 border rounded-2xl shadow-sm p-6 border-gray-100 dark:border-gray-700">
                                    <h3 class="text-sm font-black text-gray-500 dark:text-gray-400 uppercase tracking-widest mb-4">Conta a Receber</h3>

                                    <label class="flex items-center gap-3 text-sm font-bold text-gray-700 dark:text-gray-300">
                                        <input type="hidden" name="generate_receivable" value="0">
                                        <input type="checkbox" name="generate_receivable" value="1" {{ old('generate_receivable', true) ? 'checked' : '' }} id="generate_receivable" class="rounded border-gray-300 text-orange-600 focus:ring-orange-500">
                                        Gerar ao concluir a OS
                                    </label>
                                    @error('generate_receivable')
                                        <p class="mt-2 text-xs font-bold text-red-600" role="alert">{{ $message }}</p>
                                    @enderror
                                    <p id="zero-total-warning" class="mt-2 hidden text-xs font-bold text-red-600" role="alert">
                                        Não é possível gerar uma conta a receber com valor total zerado ou negativo. Desmarque a opção para concluir sem gerar o financeiro.
                                    </p>

                                    <div id="payment-options" class="mt-4 space-y-4 hidden">
                                        <div>
                                            <label class="block text-xs font-bold text-gray-500 dark:text-gray-400 mb-1">Forma de recebimento</label>
                                            <select name="payment_mode" id="payment_mode"
                                                    class="w-full bg-gray-50 dark:bg-gray-900 border-gray-200 dark:border-gray-700 rounded-xl text-sm">
                                                <option value="immediate" {{ old('payment_mode') === 'immediate' ? 'selected' : '' }}>Recebimento imediato</option>
                                                <option value="installments" {{ old('payment_mode') === 'installments' ? 'selected' : '' }}>Parcelado</option>
                                            </select>
                                        </div>

                                        <div id="immediate-method">
                                            <label class="block text-xs font-bold text-gray-500 dark:text-gray-400 mb-1">Método</label>
                                            <select name="payment_method"
                                                    class="w-full bg-gray-50 dark:bg-gray-900 border-gray-200 dark:border-gray-700 rounded-xl text-sm">
                                                <option value="cash" {{ old('payment_method') === 'cash' ? 'selected' : '' }}>Espécie</option>
                                                <option value="pix" {{ old('payment_method') === 'pix' ? 'selected' : '' }}>PIX</option>
                                                <option value="card" {{ old('payment_method') === 'card' ? 'selected' : '' }}>Cartão</option>
                                            </select>
                                        </div>

                                        <div id="installment-options" class="hidden grid grid-cols-2 gap-3">
                                            <div>
                                                <label class="block text-xs font-bold text-gray-500 dark:text-gray-400 mb-1">Parcelas</label>
                                                <input type="number" name="receivable_installments" min="1" max="60"
                                                       value="{{ old('receivable_installments', 1) }}"
                                                       class="w-full bg-gray-50 dark:bg-gray-900 border-gray-200 dark:border-gray-700 rounded-xl text-sm">
                                            </div>
                                            <div>
                                                <label class="block text-xs font-bold text-gray-500 dark:text-gray-400 mb-1">1º vencimento</label>
                                                <input type="date" name="first_due_date"
                                                       value="{{ old('first_due_date', date('Y-m-d')) }}"
                                                       class="w-full bg-gray-50 dark:bg-gray-900 border-gray-200 dark:border-gray-700 rounded-xl text-sm">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </form>
            @include('serviceOrder.partials.vehicle-modal')
        </div>
    </div>
@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const btnNewVehicle = document.getElementById('btn-new-vehicle');
        const vehicleMsg = document.getElementById('vehicle-msg');
        let vehicleRequestId = 0;
        const entryDateInput = document.getElementById('entry_date');
        const entryTimeInput = document.getElementById('entry_time');
        const entryAtInput = document.getElementById('entry_at');
        const deliveryDateInput = document.getElementById('delivery_date');
        const deliveryTimeInput = document.getElementById('delivery_time');
        const statusSelect = document.getElementById('status_select');
        const actualExitField = document.getElementById('actual-exit-field');
        const actualExitInput = document.getElementById('actual_exit_at');
        const initialStatus = @json($service_order->status);
        const laborCostInput = document.getElementById('labor_cost');
        const partsCostInput = document.getElementById('parts_cost');
        const totalInput = document.getElementById('total');
        const zeroTotalWarning = document.getElementById('zero-total-warning');
        const syncEntryAt = () => {
            entryAtInput.value = entryDateInput.value && entryTimeInput.value
                ? `${entryDateInput.value}T${entryTimeInput.value}`
                : '';
            actualExitInput.min = entryAtInput.value;
            deliveryDateInput.min = entryDateInput.value;
            deliveryTimeInput.min = deliveryDateInput.value === entryDateInput.value
                ? entryTimeInput.value
                : '';
        };
        const syncActualExitField = () => {
            const requiresActualExit = statusSelect.value === 'completed' && initialStatus !== 'completed';
            actualExitField.classList.toggle('hidden', !requiresActualExit);
            actualExitInput.required = requiresActualExit;
        };
        entryDateInput.addEventListener('input', syncEntryAt);
        entryTimeInput.addEventListener('input', syncEntryAt);
        deliveryDateInput.addEventListener('input', syncEntryAt);
        document.getElementById('main-form').addEventListener('submit', syncEntryAt);
        statusSelect.addEventListener('change', syncActualExitField);
        syncEntryAt();
        syncActualExitField();
        const vehicleTomSelect = new TomSelect('#vehicle_id', {
            placeholder: 'Pesquisar veículo por placa ou modelo...',
            searchField: ['text'],
            allowEmptyOption: true,
        });

        function setVehicleOptions(placeholder, vehicles = []) {
            vehicleTomSelect.clear(true);
            vehicleTomSelect.clearOptions();
            vehicleTomSelect.addOption({ value: '', text: placeholder });
            vehicles.forEach(vehicle => {
                vehicleTomSelect.addOption({
                    value: String(vehicle.id),
                    text: `${vehicle.plate.toUpperCase()} - ${vehicle.model}`,
                });
            });
            vehicleTomSelect.refreshOptions(false);
        }

        // 1. Inicializa o TomSelect com permissão para apagar (plugins: ['clear_button'])
        const customerSelect = new TomSelect('#customer_id', {
            valueField: 'id',
            labelField: 'name',
            searchField: 'name',
            placeholder: 'Pesquisar cliente...',
            allowEmptyOption: true,
            loadThrottle: 400,
            load: function(query, callback) {
                fetch(`{{ route('customers.search') }}?q=${encodeURIComponent(query)}`)
                    .then(res => res.json())
                    .then(json => callback(json))
                    .catch(() => callback());
            },
            onChange: function(customerId) {
                // Sempre que mudar ou apagar o cliente, recarrega os veículos
                loadVehicles(customerId);
            },
            render: {
                option: (data, escape) => `<div class="px-3 py-2 text-gray-800 dark:text-gray-200">${escape(data.name)}</div>`,
                item: (data, escape) => `<div class="text-gray-800 dark:text-gray-100 font-medium">${escape(data.name)}</div>`
            }
        });
        new TomSelect('#mechanic_id', {
            placeholder: 'Pesquisar mecânico...',
            searchField: ['text'],
            allowEmptyOption: true,
        });

        // 2. Carrega os veículos do cliente selecionado.
        function loadVehicles(customerId, selectedVehicleId = null) {
            const requestId = ++vehicleRequestId;
            vehicleTomSelect.disable();
            btnNewVehicle.classList.add('hidden');
            btnNewVehicle.classList.remove('flex');
            vehicleMsg.classList.add('hidden');

            if (!customerId) {
                setVehicleOptions('Selecione o cliente primeiro');
                return;
            }

            setVehicleOptions('Buscando veículos...');

            fetch(`/api/customers/${encodeURIComponent(customerId)}/vehicles`, {
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            })
            .then(response => {
                if (!response.ok) {
                    throw new Error('Não foi possível carregar os veículos.');
                }
                return response.json();
            })
            .then(vehicles => {
                if (requestId !== vehicleRequestId) {
                    return;
                }

                setVehicleOptions(
                    vehicles.length ? 'Selecione o veículo' : 'Cliente sem veículos cadastrados',
                    vehicles
                );

                if (vehicles.length > 0) {
                    vehicleTomSelect.enable();
                    if (selectedVehicleId && vehicles.some(vehicle => String(vehicle.id) === String(selectedVehicleId))) {
                        vehicleTomSelect.setValue(String(selectedVehicleId), true);
                    }
                } else {
                    vehicleTomSelect.enable();
                    vehicleMsg.textContent = 'Este cliente ainda não possui veículos cadastrados.';
                    vehicleMsg.classList.remove('hidden');
                }
                btnNewVehicle.classList.remove('hidden');
                btnNewVehicle.classList.add('flex');
            })
            .catch(() => {
                if (requestId !== vehicleRequestId) {
                    return;
                }

                setVehicleOptions('Erro ao carregar veículos');
                vehicleMsg.textContent = 'Não foi possível carregar os veículos. Tente novamente.';
                vehicleMsg.classList.remove('hidden');
                btnNewVehicle.classList.remove('hidden');
                btnNewVehicle.classList.add('flex');
            });
        }

        const initialCustomerId = @json($service_order->customer_id);
        const initialCustomerName = @json($service_order->customer->name);
        const initialVehicleId = @json($service_order->vehicle_id);

        if (initialCustomerId) {
            customerSelect.addOption({id: initialCustomerId, name: initialCustomerName});
            customerSelect.setValue(String(initialCustomerId), true);
            loadVehicles(initialCustomerId, initialVehicleId);
        }

        btnNewVehicle.addEventListener('click', function () {
            const customerId = customerSelect.getValue();
            if (customerId) {
                document.dispatchEvent(new CustomEvent('open-service-order-vehicle-modal', {
                    detail: { customerId },
                }));
            }
        });

        document.addEventListener('service-order-vehicle-created', function (event) {
            vehicleRequestId++;
            const vehicle = event.detail;
            vehicleTomSelect.addOption({
                value: String(vehicle.id),
                text: `${vehicle.plate} - ${vehicle.model}`,
            });
            vehicleTomSelect.refreshOptions(false);
            vehicleTomSelect.enable();
            vehicleTomSelect.setValue(String(vehicle.id));
            vehicleMsg.classList.add('hidden');
            vehicleTomSelect.focus();
        });

        const generateReceivable = document.getElementById('generate_receivable');
        const paymentOptions = document.getElementById('payment-options');
        const paymentMode = document.getElementById('payment_mode');
        const immediateMethod = document.getElementById('immediate-method');
        const installmentOptions = document.getElementById('installment-options');

        function toggleReceivableOptions() {
            if (!generateReceivable || !paymentOptions) return;
            paymentOptions.classList.toggle('hidden', !generateReceivable.checked);
            togglePaymentMode();
        }

        function togglePaymentMode() {
            if (!paymentMode) return;
            const installments = paymentMode.value === 'installments';
            immediateMethod?.classList.toggle('hidden', installments);
            installmentOptions?.classList.toggle('hidden', !installments);
        }

        function syncTotalAndWarning() {
            const total = (Number(laborCostInput.value) || 0) + (Number(partsCostInput.value) || 0);
            totalInput.value = total.toFixed(2);
            const cannotGenerateFinance = statusSelect.value === 'completed'
                && initialStatus !== 'completed'
                && generateReceivable?.checked
                && total <= 0;
            zeroTotalWarning?.classList.toggle('hidden', !cannotGenerateFinance);
        }

        generateReceivable?.addEventListener('change', toggleReceivableOptions);
        paymentMode?.addEventListener('change', togglePaymentMode);
        generateReceivable?.addEventListener('change', syncTotalAndWarning);
        statusSelect.addEventListener('change', syncTotalAndWarning);
        laborCostInput.addEventListener('input', syncTotalAndWarning);
        partsCostInput.addEventListener('input', syncTotalAndWarning);
        document.getElementById('main-form').addEventListener('submit', event => {
            const total = (Number(laborCostInput.value) || 0) + (Number(partsCostInput.value) || 0);
            if (
                statusSelect.value === 'completed'
                && initialStatus !== 'completed'
                && generateReceivable?.checked
                && total <= 0
            ) {
                event.preventDefault();
                zeroTotalWarning.classList.remove('hidden');
            }
        });
        toggleReceivableOptions();
        syncTotalAndWarning();
    });
</script>
@endpush
</x-app-layout>