<x-app-layout>
    <x-slot name="header">
        <div class="px-4 md:px-8">
            <h2 class="text-2xl font-bold text-gray-800 dark:text-white tracking-tight">Cadastrar Cliente</h2>
            <p class="text-sm text-gray-500 dark:text-gray-400 font-medium italic">Adicione um novo cliente à sua oficina</p>
        </div>
    </x-slot>

    <div class="pt-4 pb-8 w-full max-w-7xl mx-auto">
        <div class="px-4 md:px-8">
            <div class="sticky top-0 z-30 -mx-4 md:-mx-8 mb-4 px-4 md:px-8 py-3 bg-gray-50/95 dark:bg-slate-950/95 backdrop-blur border-b border-gray-200 dark:border-gray-700">
                <div class="flex flex-col-reverse sm:flex-row sm:justify-end gap-3">
                    <a href="{{ request()->boolean('return_to_service_order') ? route('service-orders.create') : route('customer.index') }}"
                       class="w-full sm:w-auto px-5 py-2 bg-white dark:bg-gray-800 text-gray-700 dark:text-gray-300 rounded-xl border border-gray-200 dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-700 transition font-semibold text-sm shadow-sm text-center">
                        Cancelar
                    </a>
                    <button type="button" data-open-new-customer-vehicle-modal
                            class="w-full sm:w-auto px-4 py-2 bg-green-50 dark:bg-green-900/20 text-green-700 dark:text-green-300 rounded-xl border border-green-200 dark:border-green-800 hover:bg-green-100 dark:hover:bg-green-900/40 transition font-semibold text-sm">
                        Adicionar veículo
                    </button>
                    <button type="submit" form="main-form"
                            class="w-full sm:w-auto px-5 py-2 bg-orange-600 text-white rounded-xl hover:bg-orange-700 shadow-lg shadow-orange-600/20 transition font-bold text-sm">
                        Salvar Cliente
                    </button>
                </div>
            </div>
            @include('customer.partials.form', ['customer' => null])
        </div>
    </div>

    @push('scripts')
        <script>
            (() => {
                const initializeCustomerUserFields = () => {
                    const checkbox = document.getElementById('create-user');
                    const fields = document.getElementById('client-user-fields');
                    const email = document.getElementById('email');

                    if (!checkbox || !fields || checkbox.dataset.initialized === 'true') {
                        return;
                    }

                    checkbox.dataset.initialized = 'true';
                    const toggleFields = () => {
                        fields.classList.toggle('hidden', !checkbox.checked);
                        if (email) {
                            email.required = checkbox.checked;
                        }
                    };

                    checkbox.addEventListener('change', toggleFields);
                    toggleFields();
                };

                document.addEventListener('DOMContentLoaded', initializeCustomerUserFields);
                document.addEventListener('livewire:navigated', initializeCustomerUserFields);
                if (document.readyState !== 'loading') {
                    initializeCustomerUserFields();
                }
            })();
        </script>
    @endpush
</x-app-layout>
