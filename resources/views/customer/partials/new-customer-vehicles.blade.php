<section id="new-customer-vehicles-list" class="hidden rounded-2xl border border-green-200 bg-green-50/60 p-5 dark:border-green-900/60 dark:bg-green-900/10" aria-live="polite">
    <div class="flex flex-col gap-1 sm:flex-row sm:items-center sm:justify-between">
        <h3 class="font-bold text-gray-800 dark:text-gray-100">Veículos adicionados</h3>
        <p class="text-xs text-gray-500 dark:text-gray-400">Serão salvos junto com o cliente.</p>
    </div>
    <ul id="new-customer-vehicles-items" class="mt-4 space-y-2"></ul>
    <div id="new-customer-vehicles-inputs"></div>
</section>

<div id="new-customer-vehicle-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/60 p-4" role="dialog" aria-modal="true" aria-labelledby="new-customer-vehicle-title" aria-hidden="true">
    <section class="w-full max-w-xl rounded-2xl bg-white p-6 shadow-2xl dark:bg-gray-800">
        <div class="flex items-start justify-between gap-4">
            <div>
                <h3 id="new-customer-vehicle-title" class="text-xl font-bold text-gray-800 dark:text-white">Adicionar veículo</h3>
                <p class="mt-1 text-sm text-gray-600 dark:text-gray-300">Informe os dados para incluir o veículo no cadastro do cliente.</p>
            </div>
            <button type="button" data-close-new-customer-vehicle-modal aria-label="Fechar janela"
                    class="rounded-lg px-2 py-1 text-xl leading-none text-gray-500 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-700">
                &times;
            </button>
        </div>

        <div id="new-customer-vehicle-fields" class="mt-5 grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div>
                <label for="new-customer-vehicle-brand" class="mb-1 block text-sm font-semibold text-gray-700 dark:text-gray-300">Marca *</label>
                <select id="new-customer-vehicle-brand" required disabled class="w-full rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200">
                    <option value="">Selecione a marca</option>
                    @foreach($brands as $brand)
                        <option value="{{ $brand->id }}">{{ $brand->name }}</option>
                    @endforeach
                </select>
                <p id="new-customer-vehicle-brand-feedback" class="mt-1 hidden text-xs text-red-600 dark:text-red-400"></p>
            </div>
            <div>
                <label for="new-customer-vehicle-model" class="mb-1 block text-sm font-semibold text-gray-700 dark:text-gray-300">Modelo *</label>
                <input id="new-customer-vehicle-model" required disabled maxlength="255" placeholder="Ex.: Honda Civic"
                       class="w-full rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200">
                <p id="new-customer-vehicle-model-feedback" class="mt-1 hidden text-xs text-red-600 dark:text-red-400"></p>
            </div>
            <div>
                <label for="new-customer-vehicle-plate" class="mb-1 block text-sm font-semibold text-gray-700 dark:text-gray-300">Placa *</label>
                <input id="new-customer-vehicle-plate" required disabled maxlength="20" placeholder="Ex.: ABC-1234"
                       class="w-full uppercase rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200">
                <p id="new-customer-vehicle-plate-feedback" class="mt-1 hidden text-xs text-red-600 dark:text-red-400"></p>
            </div>
            <div>
                <label for="new-customer-vehicle-year" class="mb-1 block text-sm font-semibold text-gray-700 dark:text-gray-300">Ano *</label>
                <input id="new-customer-vehicle-year" type="number" min="1900" max="{{ date('Y') + 1 }}" required disabled placeholder="Ex.: {{ date('Y') }}"
                       class="w-full rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200">
                <p id="new-customer-vehicle-year-feedback" class="mt-1 hidden text-xs text-red-600 dark:text-red-400"></p>
            </div>
            <div class="sm:col-span-2">
                <label for="new-customer-vehicle-color" class="mb-1 block text-sm font-semibold text-gray-700 dark:text-gray-300">Cor *</label>
                <input id="new-customer-vehicle-color" maxlength="50" required disabled placeholder="Ex.: Prata"
                       class="w-full rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200">
                <p id="new-customer-vehicle-color-feedback" class="mt-1 hidden text-xs text-red-600 dark:text-red-400"></p>
            </div>
        </div>

        <div class="mt-6 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
            <button type="button" data-close-new-customer-vehicle-modal
                    class="rounded-xl border border-gray-200 px-5 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-600 dark:text-gray-200 dark:hover:bg-gray-700">
                Cancelar
            </button>
            <button type="button" id="add-new-customer-vehicle"
                    class="rounded-xl bg-green-600 px-5 py-2 text-sm font-bold text-white hover:bg-green-700">
                Adicionar à lista
            </button>
        </div>
    </section>
</div>

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const modal = document.getElementById('new-customer-vehicle-modal');
            const fields = document.getElementById('new-customer-vehicle-fields');
            const brand = document.getElementById('new-customer-vehicle-brand');
            const model = document.getElementById('new-customer-vehicle-model');
            const plate = document.getElementById('new-customer-vehicle-plate');
            const year = document.getElementById('new-customer-vehicle-year');
            const color = document.getElementById('new-customer-vehicle-color');
            const list = document.getElementById('new-customer-vehicles-list');
            const items = document.getElementById('new-customer-vehicles-items');
            const hiddenInputs = document.getElementById('new-customer-vehicles-inputs');
            const brands = @json($brands->pluck('name', 'id'));
            const validationMessages = {
                'new-customer-vehicle-brand': 'Selecione a marca do veículo.',
                'new-customer-vehicle-model': 'Informe o modelo do veículo.',
                'new-customer-vehicle-plate': 'Informe a placa do veículo.',
                'new-customer-vehicle-year': 'Informe o ano de fabricação do veículo.',
                'new-customer-vehicle-color': 'Informe a cor do veículo.',
            };
            let vehicles = @json(old('vehicles', []));

            const setFieldFeedback = (input, message) => {
                const feedback = document.getElementById(`${input.id}-feedback`);
                input.setCustomValidity(message);
                feedback.textContent = message;
                feedback.classList.toggle('hidden', !message);
            };

            const fieldValidationMessage = (input) => {
                if (!input.value.trim()) {
                    return validationMessages[input.id];
                }
                if (input.type === 'number' && !input.checkValidity()) {
                    return `Informe um ano entre 1900 e {{ date('Y') + 1 }}.`;
                }

                return '';
            };

            fields.querySelectorAll('input, select').forEach((input) => {
                input.addEventListener('input', () => setFieldFeedback(input, ''));
                input.addEventListener('change', () => setFieldFeedback(input, ''));
            });

            const closeModal = () => {
                modal.classList.add('hidden');
                modal.classList.remove('flex');
                modal.setAttribute('aria-hidden', 'true');
                fields.querySelectorAll('input, select').forEach((input) => {
                    setFieldFeedback(input, '');
                    input.disabled = true;
                });
            };

            const renderVehicles = () => {
                items.replaceChildren();
                hiddenInputs.replaceChildren();
                list.classList.toggle('hidden', vehicles.length === 0);

                vehicles.forEach((vehicle, index) => {
                    const item = document.createElement('li');
                    item.className = 'flex flex-col gap-4 rounded-xl border border-l-4 border-green-100 border-l-green-500 bg-white px-4 py-4 dark:border-green-900/50 dark:border-l-green-400 dark:bg-gray-800 sm:flex-row sm:items-start sm:justify-between';
                    const description = document.createElement('div');
                    const title = document.createElement('p');
                    title.className = 'font-semibold text-gray-800 dark:text-gray-100';
                    title.textContent = `Veículo ${index + 1}`;
                    const details = document.createElement('dl');
                    details.className = 'mt-3 grid grid-cols-1 gap-2 text-sm sm:grid-cols-2';
                    [
                        ['Marca', brands[vehicle.brand_id] || '—'],
                        ['Modelo', vehicle.model],
                        ['Placa', vehicle.plate],
                        ['Ano', vehicle.year],
                        ['Cor', vehicle.color],
                    ].forEach(([label, value]) => {
                        const field = document.createElement('div');
                        const term = document.createElement('dt');
                        term.className = 'text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400';
                        term.textContent = label;
                        const descriptionValue = document.createElement('dd');
                        descriptionValue.className = 'font-medium text-gray-800 dark:text-gray-200';
                        descriptionValue.textContent = value || '—';
                        field.append(term, descriptionValue);
                        details.append(field);
                    });
                    description.append(title, details);

                    const remove = document.createElement('button');
                    remove.type = 'button';
                    remove.className = 'shrink-0 rounded-lg px-3 py-1 text-sm font-semibold text-red-600 hover:bg-red-50 dark:text-red-400 dark:hover:bg-red-900/20';
                    remove.textContent = 'Remover';
                    remove.setAttribute('aria-label', `Remover veículo ${vehicle.plate || ''}`);
                    remove.addEventListener('click', () => {
                        vehicles = vehicles.filter((_, vehicleIndex) => vehicleIndex !== index);
                        renderVehicles();
                    });
                    item.append(description, remove);
                    items.append(item);

                    ['brand_id', 'model', 'plate', 'year', 'color'].forEach((field) => {
                        const input = document.createElement('input');
                        input.type = 'hidden';
                        input.name = `vehicles[${index}][${field}]`;
                        input.value = vehicle[field] || '';
                        hiddenInputs.append(input);
                    });
                });
            };

            document.addEventListener('click', function (event) {
                if (event.target.closest('[data-open-new-customer-vehicle-modal]')) {
                    modal.classList.remove('hidden');
                    modal.classList.add('flex');
                    modal.setAttribute('aria-hidden', 'false');
                    fields.querySelectorAll('input, select').forEach((input) => input.disabled = false);
                    brand.focus();
                }

                if (event.target.closest('[data-close-new-customer-vehicle-modal]') || event.target === modal) {
                    closeModal();
                }
            });

            document.getElementById('add-new-customer-vehicle').addEventListener('click', function () {
                const inputs = Array.from(fields.querySelectorAll('input, select'));
                const invalidFields = inputs.filter((input) => {
                    const message = fieldValidationMessage(input);
                    setFieldFeedback(input, message);
                    return Boolean(message);
                });
                if (invalidFields.length) {
                    invalidFields[0].reportValidity();
                    return;
                }

                vehicles.push({
                    brand_id: brand.value,
                    model: model.value.trim(),
                    plate: plate.value.trim().toUpperCase(),
                    year: year.value,
                    color: color.value.trim(),
                });
                renderVehicles();
                fields.querySelectorAll('input').forEach((input) => input.value = '');
                brand.value = '';
                closeModal();
            });

            renderVehicles();
        });
    </script>
@endpush
