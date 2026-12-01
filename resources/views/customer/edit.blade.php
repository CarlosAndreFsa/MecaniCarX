<x-app-layout>
    <x-slot name="header">
        <div class="px-4 md:px-8">
            <h2 class="text-2xl font-bold text-gray-800 dark:text-white tracking-tight">
                Editar Cliente <span class="text-orange-600">{{ $customer->name }}</span>
            </h2>
            <p class="text-sm text-gray-500 dark:text-gray-400 font-medium italic">Atualize os dados do cliente em sua oficina</p>
        </div>
    </x-slot>

    <div class="pt-4 pb-8 w-full max-w-7xl mx-auto">
        <div class="px-4 md:px-8">
            <div class="sticky top-0 z-30 -mx-4 md:-mx-8 mb-4 px-4 md:px-8 py-3 bg-gray-50/95 dark:bg-slate-950/95 backdrop-blur border-b border-gray-200 dark:border-gray-700">
                <div class="flex flex-col-reverse sm:flex-row sm:justify-end gap-3">
                    <a href="{{ route('customer.index') }}"
                       class="w-full sm:w-auto px-5 py-2 bg-white dark:bg-gray-800 text-gray-700 dark:text-gray-300 rounded-xl border border-gray-200 dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-700 transition font-semibold text-sm shadow-sm text-center">
                        Cancelar
                    </a>
                    <button type="button" @click="$dispatch('open-customer-vehicle-modal')"
                            class="w-full sm:w-auto px-4 py-2 bg-green-50 dark:bg-green-900/20 text-green-700 dark:text-green-300 rounded-xl border border-green-200 dark:border-green-800 hover:bg-green-100 dark:hover:bg-green-900/40 transition font-semibold text-sm">
                        Adicionar veículo
                    </button>
                    <a href="{{ route('customer.show', $customer) }}"
                       class="w-full sm:w-auto px-5 py-2 bg-white dark:bg-gray-800 text-gray-700 dark:text-gray-300 rounded-xl border border-gray-200 dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-700 transition font-semibold text-sm shadow-sm text-center">
                        Veículos e OS
                    </a>
                    <a href="{{ route('service-orders.create', array_filter([
                            'customer_id' => $customer->id,
                            'vehicle_id' => $serviceOrderVehicleId,
                        ])) }}" target="_blank" rel="noopener"
                       class="w-full sm:w-auto inline-flex items-center justify-center rounded-lg border border-blue-200 bg-white px-3 py-1.5 text-xs font-semibold text-blue-700 transition hover:bg-blue-50 dark:border-blue-800 dark:bg-gray-800 dark:text-blue-300 dark:hover:bg-gray-700">
                        Nova OS
                    </a>
                    <button type="submit" form="main-form"
                            class="w-full sm:w-auto px-5 py-2 bg-orange-600 text-white rounded-xl hover:bg-orange-700 shadow-lg shadow-orange-600/20 transition font-bold text-sm">
                        Atualizar Cliente
                    </button>
                </div>
            </div>
            @include('customer.partials.form', ['customer' => $customer])
            @include('customer.partials.related-records')
            @include('customer.partials.vehicle-modal')
        </div>
    </div>
</x-app-layout>
