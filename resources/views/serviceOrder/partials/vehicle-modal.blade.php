<div id="service-order-vehicle-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/60 p-4" role="dialog" aria-modal="true" aria-labelledby="service-order-vehicle-modal-title" aria-hidden="true">
    <section class="w-full max-w-xl rounded-2xl bg-white p-6 shadow-2xl dark:bg-gray-800">
        <div class="flex items-start justify-between gap-4">
            <div>
                <h3 id="service-order-vehicle-modal-title" class="text-xl font-bold text-gray-800 dark:text-white">Cadastrar veículo</h3>
                <p class="mt-1 text-sm text-gray-600 dark:text-gray-300">O veículo será vinculado ao cliente selecionado na OS.</p>
            </div>
            <button type="button" data-close-service-order-vehicle-modal aria-label="Fechar janela"
                    class="rounded-lg px-2 py-1 text-xl leading-none text-gray-500 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-700">
                &times;
            </button>
        </div>

        <form id="service-order-vehicle-modal-form" class="mt-5 grid grid-cols-1 gap-4 sm:grid-cols-2">
            @csrf
            <input type="hidden" name="customer_id">

            <div>
                <label for="service-order-vehicle-brand" class="mb-1 block text-sm font-semibold text-gray-700 dark:text-gray-300">Marca *</label>
                <select id="service-order-vehicle-brand" name="brand_id" required
                        class="w-full rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200">
                    <option value="">Selecione a marca</option>
                    @foreach($brands as $brand)
                        <option value="{{ $brand->id }}">{{ $brand->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="service-order-vehicle-model" class="mb-1 block text-sm font-semibold text-gray-700 dark:text-gray-300">Modelo *</label>
                <input id="service-order-vehicle-model" name="model" required maxlength="255" placeholder="Ex.: Honda Civic"
                       class="w-full rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200">
            </div>
            <div>
                <label for="service-order-vehicle-plate" class="mb-1 block text-sm font-semibold text-gray-700 dark:text-gray-300">Placa *</label>
                <input id="service-order-vehicle-plate" name="plate" required maxlength="20" placeholder="Ex.: ABC-1234"
                       class="w-full uppercase rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200">
            </div>
            <div>
                <label for="service-order-vehicle-year" class="mb-1 block text-sm font-semibold text-gray-700 dark:text-gray-300">Ano *</label>
                <input id="service-order-vehicle-year" name="year" type="number" min="1900" max="{{ date('Y') + 1 }}" required placeholder="Ex.: {{ date('Y') }}"
                       class="w-full rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200">
            </div>
            <div class="sm:col-span-2">
                <label for="service-order-vehicle-color" class="mb-1 block text-sm font-semibold text-gray-700 dark:text-gray-300">Cor *</label>
                <input id="service-order-vehicle-color" name="color" maxlength="50" required placeholder="Ex.: Prata"
                       class="w-full rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200">
            </div>

            <p id="service-order-vehicle-modal-error" class="hidden rounded-lg bg-red-50 p-3 text-sm text-red-700 dark:bg-red-900/20 dark:text-red-300 sm:col-span-2" role="alert"></p>
            <div class="flex flex-col-reverse gap-3 pt-2 sm:col-span-2 sm:flex-row sm:justify-end">
                <button type="button" data-close-service-order-vehicle-modal
                        class="rounded-xl border border-gray-200 px-5 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-600 dark:text-gray-200 dark:hover:bg-gray-700">
                    Cancelar
                </button>
                <button type="submit"
                        class="rounded-xl bg-green-600 px-5 py-2 text-sm font-bold text-white hover:bg-green-700 disabled:cursor-wait disabled:opacity-60">
                    Cadastrar e selecionar
                </button>
            </div>
        </form>
    </section>
</div>

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const modal = document.getElementById('service-order-vehicle-modal');
            const form = document.getElementById('service-order-vehicle-modal-form');
            const errorMessage = document.getElementById('service-order-vehicle-modal-error');
            const submitButton = form.querySelector('[type="submit"]');

            const closeModal = () => {
                modal.classList.add('hidden');
                modal.classList.remove('flex');
                modal.setAttribute('aria-hidden', 'true');
                form.reset();
                errorMessage.textContent = '';
                errorMessage.classList.add('hidden');
            };

            document.addEventListener('open-service-order-vehicle-modal', function (event) {
                form.elements.customer_id.value = event.detail.customerId;
                errorMessage.textContent = '';
                errorMessage.classList.add('hidden');
                modal.classList.remove('hidden');
                modal.classList.add('flex');
                modal.setAttribute('aria-hidden', 'false');
                form.elements.brand_id.focus();
            });

            modal.addEventListener('click', function (event) {
                if (event.target === modal || event.target.closest('[data-close-service-order-vehicle-modal]')) {
                    if (!submitButton.disabled) {
                        closeModal();
                    }
                }
            });

            form.addEventListener('submit', async function (event) {
                event.preventDefault();
                if (!form.reportValidity()) {
                    return;
                }

                submitButton.disabled = true;
                errorMessage.textContent = '';
                errorMessage.classList.add('hidden');
                const values = Object.fromEntries(new FormData(form).entries());
                values.model = values.model.trim();
                values.plate = values.plate.trim().toUpperCase();
                values.color = values.color.trim();

                try {
                    const response = await fetch('{{ route('vehicles.store') }}', {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': values._token,
                        },
                        body: JSON.stringify(values),
                    });
                    const result = await response.json();

                    if (!response.ok) {
                        errorMessage.textContent = result.errors
                            ? Object.values(result.errors).flat().join(' ')
                            : (result.message || 'Não foi possível cadastrar o veículo. Confira os dados e tente novamente.');
                        errorMessage.classList.remove('hidden');
                        return;
                    }

                    const vehicle = {
                        id: result.vehicle_id,
                        plate: values.plate,
                        model: values.model,
                    };
                    closeModal();
                    document.dispatchEvent(new CustomEvent('service-order-vehicle-created', { detail: vehicle }));
                } catch (error) {
                    errorMessage.textContent = 'Não foi possível concluir o cadastro. Verifique sua conexão e tente novamente.';
                    errorMessage.classList.remove('hidden');
                } finally {
                    submitButton.disabled = false;
                }
            });
        });
    </script>
@endpush
