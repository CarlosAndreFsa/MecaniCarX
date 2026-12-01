<x-app-layout>
    <x-slot name="header">
        <h2 class="font-bold text-2xl text-gray-800 dark:text-white tracking-tight">
            {{ __('Adicionar Novo Veículo') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white dark:bg-gray-800 shadow-xl rounded-2xl border border-gray-100 dark:border-gray-700 overflow-hidden p-8">
                <form action="{{ route('vehicles.store', $selectedCustomer ? ['return_to_customer' => $selectedCustomer->id] : []) }}" method="POST">
                    @csrf

                    @if($errors->any())
                        <div class="mb-6 rounded-xl border-l-4 border-red-500 bg-red-50 p-4 text-sm text-red-700 dark:border-red-400 dark:bg-red-900/20 dark:text-red-300" role="alert">
                            <p class="font-bold">Não foi possível salvar o veículo.</p>
                            <p class="mt-1">Confira as informações destacadas e tente novamente.</p>
                        </div>
                    @endif
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                        {{-- Cliente --}}
                        <div>
                            <label for="customer_id" class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2">Cliente Proprietário <span class="text-red-600 dark:text-red-400" aria-hidden="true">*</span></label>
                            <select name="customer_id" id="customer_id" class="w-full" required aria-describedby="customer-search-feedback" placeholder="Buscar cliente pelo nome...">
                                @if($selectedCustomer)
                                    <option value="{{ $selectedCustomer->id }}" selected>{{ $selectedCustomer->name }}</option>
                                @endif
                            </select>
                            <p id="customer-search-feedback" aria-live="polite" class="mt-2 text-xs text-gray-500 dark:text-gray-400">
                                Digite pelo menos 2 letras para buscar um cliente.
                            </p>
                            @error('customer_id') <p class="text-xs text-red-600 mt-2">{{ $message }}</p> @enderror
                        </div>

                        {{-- Placa --}}
                        <div>
                            <label for="plate" class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2">Placa do Veículo <span class="text-red-600 dark:text-red-400" aria-hidden="true">*</span></label>
                            <input type="text" name="plate" id="plate" value="{{ old('plate') }}" placeholder="Ex: ABC-1234" class="w-full uppercase rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm" required>
                            @error('plate') <p class="text-xs text-red-600 mt-2">{{ $message }}</p> @enderror
                        </div>

                        {{-- Marca --}}
                        <div>
                            <label for="brand_id" class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2">Marca <span class="text-red-600 dark:text-red-400" aria-hidden="true">*</span></label>
                            <select name="brand_id" id="brand_id" class="w-full rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm" required>
                                <option value="">Selecione a Marca...</option>
                                @foreach($brands as $brand)
                                    <option value="{{ $brand->id }}" {{ old('brand_id') == $brand->id ? 'selected' : '' }}>{{ $brand->name }}</option>
                                @endforeach
                            </select>
                            @error('brand_id') <p class="text-xs text-red-600 mt-2">{{ $message }}</p> @enderror
                        </div>

                        {{-- Modelo --}}
                        <div>
                            <label for="model" class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2">Modelo <span class="text-red-600 dark:text-red-400" aria-hidden="true">*</span></label>
                            <input type="text" name="model" id="model" value="{{ old('model') }}" placeholder="Ex: Honda Civic X" class="w-full rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm" required>
                            @error('model') <p class="text-xs text-red-600 mt-2">{{ $message }}</p> @enderror
                        </div>

                        {{-- Ano --}}
                        <div>
                            <label for="year" class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2">Ano de Fabricação</label>
                            <input type="number" name="year" id="year" value="{{ old('year') }}" placeholder="Ex: 2022" class="w-full rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm">
                            @error('year') <p class="text-xs text-red-600 mt-2">{{ $message }}</p> @enderror
                        </div>

                        {{-- Cor --}}
                        <div>
                            <label for="color" class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-2">Cor do Veículo</label>
                            <input type="text" name="color" id="color" value="{{ old('color') }}" placeholder="Ex: Prata" class="w-full rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 shadow-sm focus:border-orange-500 focus:ring-orange-500 sm:text-sm">
                            @error('color') <p class="text-xs text-red-600 mt-2">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div class="flex items-center justify-end mt-8 gap-4">
                        <a href="{{ $selectedCustomer ? route('customer.show', $selectedCustomer) : route('vehicles.index') }}" class="px-6 py-2 bg-gray-200 dark:bg-gray-700 text-gray-800 dark:text-gray-200 font-bold rounded-xl hover:bg-gray-300 dark:hover:bg-gray-600 transition shadow-sm">Cancelar</a>
                        <button type="submit" class="px-6 py-2 bg-orange-600 text-white font-bold rounded-xl hover:bg-orange-700 transition shadow-lg shadow-orange-600/30 hover:scale-105">Salvar Veículo</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    @push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Agora o TomSelect já está carregado pelo layout pai
        new TomSelect('#customer_id', {
            valueField: 'id',
            labelField: 'name',
            searchField: 'name',
            loadThrottle: 300,
            shouldLoad: (query) => query.length >= 2,
            load: function(query, callback) {
                const feedback = document.getElementById('customer-search-feedback');
                feedback.textContent = 'Buscando clientes...';
                const url = `{{ route('customers.search') }}?qsearch=${encodeURIComponent(query)}`;
                fetch(url)
                    .then(response => {
                        if (!response.ok) {
                            throw new Error('Falha ao consultar clientes.');
                        }
                        return response.json();
                    })
                    .then(json => {
                        feedback.textContent = '';
                        callback(json);
                    })
                    .catch(() => {
                        feedback.textContent = 'Não foi possível buscar os clientes. Verifique sua conexão e tente novamente.';
                        callback();
                    });
            },
            render: {
                loading: () => '<div class="px-3 py-2 text-sm text-gray-500 dark:text-gray-400">Buscando clientes...</div>',
                no_results: () => '<div class="px-3 py-2 text-sm text-gray-500 dark:text-gray-400">Nenhum cliente encontrado.</div>',
                option: (data, escape) => `<div class="px-3 py-2 text-gray-800 dark:text-gray-200">${escape(data.name)}</div>`,
                item: (data, escape) => `<div class="text-gray-800 dark:text-gray-100 font-medium">${escape(data.name)}</div>`
            }
        });
    });
</script>
@endpush
</x-app-layout>
