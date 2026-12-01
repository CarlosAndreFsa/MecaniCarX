@php
    $customerToRestore = $selectedCustomer;
    if (!$customerToRestore && old('customer_id')) {
        $customerToRestore = \App\Models\Customer::where('company_id', auth()->user()->company_id)
            ->find(old('customer_id'));
    }

    $customerToRestoreData = $customerToRestore
        ? ['id' => $customerToRestore->id, 'name' => $customerToRestore->name]
        : null;
@endphp

<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center px-4 md:px-8">
            <div>
                <h2 class="text-2xl font-bold text-gray-800 dark:text-white tracking-tight">Nova Ordem de Serviço</h2>
                <p class="text-sm text-gray-500 dark:text-gray-400 font-medium italic">Inicie um atendimento profissional no MecaniCarX</p>
            </div>

            <div class="flex gap-3">
                <a href="{{ route('service-orders.index') }}"
                   class="px-5 py-2 bg-white dark:bg-gray-800 text-gray-700 dark:text-gray-300 rounded-xl border border-gray-200 dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-700 transition font-semibold text-sm shadow-sm">
                    Cancelar
                </a>
                <button type="submit" form="main-form"
                        class="px-5 py-2 bg-orange-600 text-white rounded-xl hover:bg-orange-700 shadow-lg shadow-orange-600/20 transition font-bold text-sm">
                    Salvar Ordem
                </button>
            </div>
        </div>
    </x-slot>

    <div class="pt-4 pb-8 w-full">
        <div class="px-4 md:px-8">
            @if(session('success'))
                <div class="mb-6 rounded-xl border-l-4 border-green-500 bg-green-50 p-4 text-sm font-semibold text-green-800 dark:border-green-400 dark:bg-green-900/20 dark:text-green-300" role="status">
                    {{ session('success') }}
                </div>
            @endif
            @if(session('temporary_password'))
                <div class="mb-6 rounded-xl border-l-4 border-blue-500 bg-blue-50 p-4 text-sm text-blue-800 dark:border-blue-400 dark:bg-blue-900/20 dark:text-blue-300" role="status">
                    Acesso do cliente criado. E-mail: <strong>{{ session('temporary_email') }}</strong> · Senha temporária: <strong>{{ session('temporary_password') }}</strong>
                </div>
            @endif
            <form id="main-form" method="POST" action="{{ route('service-orders.store') }}" class="space-y-6">
                @csrf

                <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                    
                    {{-- COLUNA DA ESQUERDA: IDENTIFICAÇÃO --}}
                    <div class="lg:col-span-2 space-y-6">
                        <div class="bg-white dark:bg-gray-800 border border-l-4 rounded-2xl shadow-sm p-6 border-gray-100 border-l-green-500 dark:border-gray-700 dark:border-l-green-400">
                            <h3 class="text-lg font-bold text-gray-700 dark:text-gray-200 mb-6 border-b dark:border-gray-700 pb-2 flex items-center gap-2">
                                <svg class="w-5 h-5 text-orange-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                                Identificação do Cliente e Veículo
                            </h3>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                {{-- Cliente --}}
                                <div>
                                    <label class="block text-sm font-bold text-gray-700 dark:text-gray-300 mb-2"> Cliente Proprietário <span class="text-red-600 dark:text-red-400" aria-hidden="true">*</span> </label>
                                    <select name="customer_id" id="customer_id" class="w-full" required placeholder="Buscar por nome ou CPF...">
                                        @if($selectedCustomer)
                                            <option value="{{ $selectedCustomer->id }}" selected>{{ $selectedCustomer->name }}</option>
                                        @endif
                                    </select>
                                    @error('customer_id') <p class="text-red-600 text-xs mt-1 font-bold">{{ $message }}</p> @enderror
                                </div>

                                {{-- Veículo --}}
                                <div id="vehicle-wrapper">
                                    <label class="block text-sm font-bold text-gray-700 dark:text-gray-300 mb-2"> Veículo <span class="text-red-600 dark:text-red-400" aria-hidden="true">*</span> </label>
                                    <div class="flex gap-2">
                                        <select name="vehicle_id" id="vehicle_id" 
                                                class="flex-1 bg-gray-50 dark:bg-gray-900 border-gray-200 dark:border-gray-700 rounded-xl focus:ring-orange-500 text-gray-700 dark:text-gray-200 disabled:opacity-50 text-sm" 
                                                disabled required>
                                            <option value="">Selecione o cliente primeiro</option>
                                        </select>
                                        
                                        {{-- Botão Novo Veículo --}}
                                        <button type="button" id="btn-new-vehicle" data-open-service-order-vehicle-modal
                                           title="Cadastrar um novo veículo para este cliente"
                                           class="hidden px-3 py-2 bg-orange-50 dark:bg-orange-900/20 text-orange-700 dark:text-orange-400 rounded-xl border border-orange-200 dark:border-orange-800/50 hover:bg-orange-600 hover:text-white dark:hover:bg-orange-600 dark:hover:text-white transition-all whitespace-nowrap items-center justify-center font-bold text-xs uppercase tracking-wide shadow-sm gap-1">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                                            <span>Adicionar veículo</span>
                                        </button>
                                    </div>
                                    <p id="vehicle-msg" class="text-[10px] text-orange-600 mt-2 hidden font-bold italic uppercase">Este cliente não possui veículos cadastrados!</p>
                                    @error('vehicle_id') <p class="text-red-600 text-xs mt-1 font-bold">{{ $message }}</p> @enderror
                                </div>

                                {{-- Título da OS --}}
                                <div class="md:col-span-2">
                                    <label class="block text-sm font-bold text-gray-700 dark:text-gray-300 mb-2"> Título / Resumo do Serviço <span class="text-red-600 dark:text-red-400" aria-hidden="true">*</span> </label>
                                    <input type="text" name="title" value="{{ old('title') }}" placeholder="Ex: Revisão de 50.000km ou Troca de Embreagem" required
                                           class="w-full bg-gray-50 dark:bg-gray-900 border-gray-200 dark:border-gray-700 rounded-xl focus:ring-orange-500 text-gray-700 dark:text-gray-200 shadow-sm">
                                </div>
                                <div class="md:col-span-2">
                                    <label for="mechanic_id" class="block text-sm font-bold text-gray-700 dark:text-gray-300 mb-2">Mecânico responsável</label>
                                    <select id="mechanic_id" name="mechanic_id"
                                            class="w-full bg-gray-50 dark:bg-gray-900 border-gray-200 dark:border-gray-700 rounded-xl text-sm text-gray-700 dark:text-gray-200">
                                        <option value="">Não atribuído</option>
                                        @foreach($mechanics as $mechanic)
                                            <option value="{{ $mechanic->id }}" @selected(old('mechanic_id') == $mechanic->id)>{{ $mechanic->name }}</option>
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
                                Detalhamento Técnico
                            </h3>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                <div>
                                    <label class="block text-sm font-bold text-gray-700 dark:text-gray-300 mb-2">
                                        Relato do Cliente <span class="text-red-600 dark:text-red-400" aria-hidden="true">*</span>
                                    </label>
                                    <textarea name="customer_description" rows="4" placeholder="O que o cliente relatou ao chegar..."
                                              class="w-full bg-gray-50 dark:bg-gray-900 border-gray-200 dark:border-gray-700 rounded-xl focus:ring-orange-500 text-gray-700 dark:text-gray-200 text-sm">{{ old('customer_description') }}</textarea>
                                    @error('customer_description')
                                        <p class="text-red-600 text-xs mt-1 font-bold" role="alert">{{ $message }}</p>
                                    @enderror
                                </div>
                                <div>
                                    <label for="parts_request" class="block text-sm font-bold text-gray-700 dark:text-gray-300 mb-2">Solicitação de peças pelo mecânico</label>
                                    <textarea id="parts_request" name="parts_request" rows="4" maxlength="5000"
                                              placeholder="Descreva as peças, quantidades e observações necessárias..."
                                              class="w-full bg-gray-50 dark:bg-gray-900 border-gray-200 dark:border-gray-700 rounded-xl focus:ring-orange-500 text-gray-700 dark:text-gray-200 text-sm">{{ old('parts_request') }}</textarea>
                                    @error('parts_request') <p class="text-red-600 text-xs mt-1 font-bold">{{ $message }}</p> @enderror
                                </div>
                                <div>
                                    <label class="block text-sm font-bold text-gray-700 dark:text-gray-300 mb-2"> Diagnóstico / Observações </label>
                                    <textarea name="technical_description" rows="4" placeholder="Análise técnica inicial..."
                                              class="w-full bg-gray-50 dark:bg-gray-900 border-gray-200 dark:border-gray-700 rounded-xl focus:ring-orange-500 text-gray-700 dark:text-gray-200 text-sm">{{ old('technical_description') }}</textarea>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- COLUNA DA DIREITA: STATUS E FINANCEIRO --}}
                    <div class="space-y-6">
                        {{-- STATUS E DATAS --}}
                        <div class="bg-white dark:bg-gray-800 border border-l-4 rounded-2xl shadow-sm p-6 border-gray-100 border-l-blue-500 dark:border-gray-700 dark:border-l-blue-400">
                            <h3 class="text-xs font-black text-gray-500 dark:text-gray-400 uppercase tracking-widest mb-4">Agendamento</h3>
                            
                            <div class="space-y-4">
                                <div>
                                    <label class="block text-xs font-bold text-gray-500 dark:text-gray-400 mb-1 italic">Status inicial</label>
                                    <p class="rounded-xl border border-gray-200 bg-gray-50 px-3 py-2 text-sm font-bold text-gray-700 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200">Aberta</p>
                                </div>

                                @php($entryAt = (string) old('entry_at', now()->format('Y-m-d\TH:i')))
                                <input type="hidden" id="entry_at" name="entry_at" value="{{ $entryAt }}">
                                <div>
                                    <p class="block text-xs font-bold text-gray-500 dark:text-gray-400 mb-1 italic">Entrada do veículo *</p>
                                    <div class="grid grid-cols-2 gap-3">
                                        <div>
                                            <label for="entry_date" class="mb-1 block text-xs font-semibold text-gray-500 dark:text-gray-400">Data de entrada</label>
                                            <input type="date" id="entry_date" required value="{{ substr($entryAt, 0, 10) }}"
                                                   class="w-full min-w-0 bg-gray-50 dark:bg-gray-900 border-gray-200 dark:border-gray-700 rounded-xl text-sm font-bold">
                                        </div>
                                        <div>
                                            <label for="entry_time" class="mb-1 block text-xs font-semibold text-gray-500 dark:text-gray-400">Horário de entrada</label>
                                            <input type="time" id="entry_time" required value="{{ substr($entryAt, 11, 5) }}"
                                                   class="w-full min-w-0 bg-gray-50 dark:bg-gray-900 border-gray-200 dark:border-gray-700 rounded-xl text-sm font-bold">
                                        </div>
                                    </div>
                                    @error('entry_at') <p class="text-red-600 text-xs mt-1 font-bold">{{ $message }}</p> @enderror
                                </div>

                                <div class="grid grid-cols-2 gap-3">
                                    <div>
                                        <label for="delivery_date" class="block text-xs font-bold text-gray-500 dark:text-gray-400 mb-1 italic text-orange-600">Data prevista de saída</label>
                                        <input type="date" id="delivery_date" name="delivery_date" value="{{ old('delivery_date') }}"
                                               class="w-full min-w-0 bg-gray-50 dark:bg-gray-900 border-gray-200 dark:border-gray-700 rounded-xl text-sm font-bold disabled:opacity-30">
                                        @error('delivery_date') <p class="text-red-600 text-xs mt-1 font-bold">{{ $message }}</p> @enderror
                                    </div>
                                    <div>
                                        <label for="delivery_time" class="block text-xs font-bold text-gray-500 dark:text-gray-400 mb-1 italic text-orange-600">Horário previsto</label>
                                        <input type="time" id="delivery_time" name="delivery_time" value="{{ old('delivery_time') }}"
                                               class="w-full min-w-0 bg-gray-50 dark:bg-gray-900 border-gray-200 dark:border-gray-700 rounded-xl text-sm font-bold disabled:opacity-30">
                                        @error('delivery_time') <p class="text-red-600 text-xs mt-1 font-bold">{{ $message }}</p> @enderror
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- FINANCEIRO --}}
                        <div class="bg-white dark:bg-gray-800 border rounded-2xl shadow-sm p-6 border-gray-100 dark:border-gray-700 border-l-4 border-l-orange-600">
                            <h3 class="text-sm font-black text-gray-500 dark:text-gray-400 uppercase tracking-widest mb-4">Custos Previstos</h3>
                            
                            <div class="space-y-4">
                                <div>
                                    <label class="block text-xs font-bold text-gray-500 dark:text-gray-400 mb-1 italic">Mão de Obra (R$)</label>
                                    <input type="number" step="0.01" id="labor_cost" name="labor_cost" value="{{ old('labor_cost', '0.00') }}"
                                           class="w-full bg-gray-50 dark:bg-gray-900 border-gray-200 dark:border-gray-700 rounded-xl text-right font-mono font-bold">
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-gray-500 dark:text-gray-400 mb-1 italic">Peças (R$)</label>
                                    <input type="number" step="0.01" id="parts_cost" name="parts_cost" value="{{ old('parts_cost', '0.00') }}"
                                           class="w-full bg-gray-50 dark:bg-gray-900 border-gray-200 dark:border-gray-700 rounded-xl text-right font-mono font-bold">
                                </div>
                                <div class="pt-4 border-t dark:border-gray-700">
                                    <label class="block text-xs font-black text-orange-600 uppercase mb-1 tracking-tighter">Total Geral Previsto</label>
                                    <input type="number" step="0.01" id="total" name="total" value="{{ old('total', '0.00') }}" readonly
                                           class="w-full bg-orange-50 dark:bg-orange-900/20 border-orange-200 dark:border-orange-800 font-black text-orange-600 rounded-xl text-right text-lg font-mono">
                                </div>
                            </div>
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
            const restoredCustomer = @json($customerToRestoreData);
            const initialCustomerId = restoredCustomer ? restoredCustomer.id : null;
            const initialVehicleId = @json($selectedVehicle?->id ?? old('vehicle_id'));
            const customerCreateUrl = @json(route('customer.create', ['return_to_service_order' => 1]));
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

            function loadCustomerVehicles(customerId, preferredVehicleId = null) {
                const requestId = ++vehicleRequestId;
                vehicleTomSelect.disable();
                setVehicleOptions('Carregando veículos...');
                btnNewVehicle.classList.add('hidden');
                btnNewVehicle.classList.remove('flex');
                vehicleMsg.classList.add('hidden');

                if (!customerId) {
                    setVehicleOptions('Selecione o cliente primeiro');
                    return;
                }

                fetch(`/api/customers/${encodeURIComponent(customerId)}/vehicles`)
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
                            vehicles.length ? 'Selecione o veículo' : 'Nenhum veículo encontrado',
                            vehicles
                        );

                        if (vehicles.length) {
                            vehicleTomSelect.enable();
                            if (preferredVehicleId && vehicles.some(vehicle => String(vehicle.id) === String(preferredVehicleId))) {
                                vehicleTomSelect.setValue(String(preferredVehicleId), true);
                            }
                            btnNewVehicle.classList.remove('hidden');
                            btnNewVehicle.classList.add('flex');
                            return;
                        }

                        btnNewVehicle.classList.remove('hidden');
                        btnNewVehicle.classList.add('flex');
                        vehicleMsg.textContent = 'Este cliente não possui veículos cadastrados.';
                        vehicleMsg.classList.remove('hidden');
                    })
                    .catch(() => {
                        if (requestId !== vehicleRequestId) {
                            return;
                        }

                        setVehicleOptions('Não foi possível carregar os veículos');
                        vehicleMsg.textContent = 'Não foi possível carregar os veículos. Tente novamente.';
                        vehicleMsg.classList.remove('hidden');
                        btnNewVehicle.classList.remove('hidden');
                        btnNewVehicle.classList.add('flex');
                    });
            }

            // 1. Inicializa o TomSelect para Busca Dinâmica de Clientes
            const customerSelect = new TomSelect('#customer_id', {
                valueField: 'id',
                labelField: 'name',
                searchField: 'name',
                loadThrottle: 400,
                load: function(query, callback) {
                    fetch(`{{ route('customers.search') }}?qsearch=${encodeURIComponent(query)}`)
                        .then(response => {
                            if (!response.ok) {
                                throw new Error('Falha ao pesquisar clientes.');
                            }
                            return response.json();
                        })
                        .then(json => callback(json))
                        .catch(() => callback());
                },
                // EVENTO QUANDO SELECIONA O CLIENTE
                onChange: function(customerId) {
                    const preferredVehicleId = String(customerId) === String(initialCustomerId)
                        ? initialVehicleId
                        : null;
                    loadCustomerVehicles(customerId, preferredVehicleId);
                },
                render: {
                    option: (data, escape) => `<div class="px-3 py-2 text-gray-800 dark:text-gray-200">${escape(data.name)}</div>`,
                    item: (data, escape) => `<div class="text-gray-800 dark:text-gray-100 font-medium">${escape(data.name)}</div>`,
                    no_results: () => `<div class="px-3 py-2 text-sm text-gray-500 dark:text-gray-400">Cliente não encontrado.<br><a href="${customerCreateUrl}" target="_blank" rel="noopener" class="mt-1 inline-block font-semibold text-orange-600 hover:underline">Cadastrar novo cliente</a></div>`
                }
            });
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
                btnNewVehicle.classList.remove('hidden');
                btnNewVehicle.classList.add('flex');
                vehicleMsg.classList.add('hidden');
                vehicleTomSelect.focus();
            });
            new TomSelect('#mechanic_id', {
                placeholder: 'Pesquisar mecânico...',
                searchField: ['text'],
                allowEmptyOption: true,
            });

            // 2. Lógica Financeira (Cálculo Automático)
            const laborInput = document.getElementById('labor_cost');
            const partsInput = document.getElementById('parts_cost');
            const totalInput = document.getElementById('total');

            function calculateTotal() {
                const labor = parseFloat(laborInput.value) || 0;
                const parts = parseFloat(partsInput.value) || 0;
                totalInput.value = (labor + parts).toFixed(2);
            }

            [laborInput, partsInput].forEach(input => {
                input.addEventListener('input', calculateTotal);
            });

            // 3. Controle de Datas (Habilita apenas se for concluída ou para agendar)
            const entryDateInput = document.getElementById('entry_date');
            const entryTimeInput = document.getElementById('entry_time');
            const entryAtInput = document.getElementById('entry_at');
            const deliveryDateInput = document.getElementById('delivery_date');
            const deliveryTimeInput = document.getElementById('delivery_time');

            function syncEntryAt() {
                entryAtInput.value = entryDateInput.value && entryTimeInput.value
                    ? `${entryDateInput.value}T${entryTimeInput.value}`
                    : '';
                deliveryDateInput.min = entryDateInput.value;
                deliveryTimeInput.min = deliveryDateInput.value === entryDateInput.value
                    ? entryTimeInput.value
                    : '';
            }

            entryDateInput.addEventListener('input', syncEntryAt);
            entryTimeInput.addEventListener('input', syncEntryAt);
            deliveryDateInput.addEventListener('input', syncEntryAt);
            document.getElementById('main-form').addEventListener('submit', syncEntryAt);
            syncEntryAt();

            // 4. Restaura o cliente e veículo previamente selecionados.
            if (restoredCustomer) {
                customerSelect.addOption(restoredCustomer);
                customerSelect.setValue(String(restoredCustomer.id), true);
                loadCustomerVehicles(restoredCustomer.id, initialVehicleId);
            }
        });
    </script>
    @endpush
</x-app-layout>