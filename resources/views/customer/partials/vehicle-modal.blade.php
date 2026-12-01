<div x-data="{
        open: false,
        saving: false,
        error: '',
        validateRequiredFields() {
            const messages = {
                'related-vehicle-brand': 'Selecione a marca do veículo.',
                'related-vehicle-model': 'Informe o modelo do veículo.',
                'related-vehicle-plate': 'Informe a placa do veículo.',
                'related-vehicle-year': 'Informe o ano de fabricação do veículo.',
                'related-vehicle-color': 'Informe a cor do veículo.',
            };
            const fields = Array.from(this.$refs.form.querySelectorAll('[required]'));
            const invalidField = fields.find((field) => {
                field.setCustomValidity('');
                let message = '';

                if (!field.value.trim()) {
                    message = messages[field.id];
                } else if (field.type === 'number' && !field.validity.valid) {
                    message = `Informe um ano entre 1900 e {{ date('Y') + 1 }}.`;
                }

                field.setCustomValidity(message);
                return Boolean(message);
            });

            if (invalidField) {
                invalidField.reportValidity();
                return false;
            }

            return true;
        },
        clearValidation(event) {
            event.target.setCustomValidity('');
        },
        async save() {
            if (!this.validateRequiredFields() || !this.$refs.form.reportValidity()) {
                return;
            }

            this.saving = true;
            this.error = '';
            const values = Object.fromEntries(new FormData(this.$refs.form).entries());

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
                    this.error = result.errors
                        ? Object.values(result.errors).flat().join(' ')
                        : (result.message || 'Não foi possível cadastrar o veículo. Confira os dados e tente novamente.');
                    return;
                }

                this.open = false;
                window.location.reload();
            } catch (error) {
                this.error = 'Não foi possível concluir o cadastro. Verifique sua conexão e tente novamente.';
            } finally {
                this.saving = false;
            }
        }
    }"
    @open-customer-vehicle-modal.window="open = true; error = ''"
    x-cloak x-show="open" x-transition.opacity
    class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 p-4"
    role="dialog" aria-modal="true" aria-labelledby="related-vehicle-modal-title">
    <section class="w-full max-w-xl rounded-2xl bg-white p-6 shadow-2xl dark:bg-gray-800">
        <div class="flex items-start justify-between gap-4">
            <div>
                <h3 id="related-vehicle-modal-title" class="text-xl font-bold text-gray-800 dark:text-white">Cadastrar veículo</h3>
                <p class="mt-1 text-sm text-gray-600 dark:text-gray-300">O veículo será vinculado a {{ $customer->name }}.</p>
            </div>
            <button type="button" @click="open = false" aria-label="Fechar janela"
                    class="rounded-lg px-2 py-1 text-xl leading-none text-gray-500 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-700">
                &times;
            </button>
        </div>

        <form x-ref="form" @submit.prevent="save" @input="clearValidation($event)" @change="clearValidation($event)" class="mt-5 space-y-4">
            @csrf
            <input type="hidden" name="customer_id" value="{{ $customer->id }}">

            <div>
                <label for="related-vehicle-brand" class="mb-1 block text-sm font-semibold text-gray-700 dark:text-gray-300">Marca *</label>
                <select id="related-vehicle-brand" name="brand_id" required
                        class="w-full rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200">
                    <option value="">Selecione a marca</option>
                    @foreach($brands as $brand)
                        <option value="{{ $brand->id }}">{{ $brand->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label for="related-vehicle-model" class="mb-1 block text-sm font-semibold text-gray-700 dark:text-gray-300">Modelo *</label>
                    <input id="related-vehicle-model" name="model" required maxlength="255" placeholder="Ex.: Honda Civic"
                           class="w-full rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200">
                </div>
                <div>
                    <label for="related-vehicle-plate" class="mb-1 block text-sm font-semibold text-gray-700 dark:text-gray-300">Placa *</label>
                    <input id="related-vehicle-plate" name="plate" required maxlength="20" placeholder="Ex.: ABC-1234"
                           class="w-full uppercase rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200">
                </div>
                <div>
                    <label for="related-vehicle-year" class="mb-1 block text-sm font-semibold text-gray-700 dark:text-gray-300">Ano *</label>
                    <input id="related-vehicle-year" name="year" type="number" min="1900" max="{{ date('Y') + 1 }}" required placeholder="Ex.: {{ date('Y') }}"
                           class="w-full rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200">
                </div>
                <div>
                    <label for="related-vehicle-color" class="mb-1 block text-sm font-semibold text-gray-700 dark:text-gray-300">Cor *</label>
                    <input id="related-vehicle-color" name="color" maxlength="50" required placeholder="Ex.: Prata"
                           class="w-full rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200">
                </div>
            </div>

            <p x-cloak x-show="error" x-text="error" class="rounded-lg bg-red-50 p-3 text-sm text-red-700 dark:bg-red-900/20 dark:text-red-300" role="alert"></p>
            <div class="flex flex-col-reverse gap-3 pt-2 sm:flex-row sm:justify-end">
                <button type="button" @click="open = false"
                        class="rounded-xl border border-gray-200 px-5 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-600 dark:text-gray-200 dark:hover:bg-gray-700">
                    Cancelar
                </button>
                <button type="submit" :disabled="saving"
                        class="rounded-xl bg-green-600 px-5 py-2 text-sm font-bold text-white hover:bg-green-700 disabled:cursor-wait disabled:opacity-60">
                    <span x-text="saving ? 'Salvando...' : 'Salvar veículo'"></span>
                </button>
            </div>
        </form>
    </section>
</div>
