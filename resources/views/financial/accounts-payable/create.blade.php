<x-app-layout>
    <div class="px-4 md:px-8 py-6">
        <div class="max-w-3xl mx-auto space-y-6">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div>
                    <h2 class="text-2xl font-bold text-gray-800 dark:text-white">Nova Conta a Pagar</h2>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Cadastre a despesa e gere suas parcelas.</p>
                </div>
                <a href="{{ route('accounts-payable.index') }}"
                   class="px-4 py-2 border border-gray-300 dark:border-gray-600 rounded-xl text-sm font-bold text-gray-700 dark:text-gray-200 text-center">
                    Voltar para listagem
                </a>
            </div>

            @if($errors->any())
                <div class="bg-red-100 border-l-4 border-red-500 text-red-700 dark:bg-red-900/30 dark:border-red-400 dark:text-red-300 p-4 rounded-r-xl" role="alert">
                    @foreach($errors->all() as $error)
                        <div>{{ $error }}</div>
                    @endforeach
                </div>
            @endif

            <form method="POST" action="{{ route('accounts-payable.store') }}"
                  class="bg-white dark:bg-gray-800 p-5 sm:p-6 rounded-2xl border border-gray-100 dark:border-gray-700 space-y-5">
                @csrf

                <section class="space-y-4">
                    <h3 class="font-black text-gray-800 dark:text-gray-100">Informações da conta</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <label class="block text-sm font-bold text-gray-700 dark:text-gray-300">
                            Fornecedor <span class="font-normal text-gray-500">(opcional)</span>
                            <select name="supplier_id"
                                    class="mt-1 w-full rounded-xl border-gray-200 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200">
                                <option value="">Despesa sem fornecedor</option>
                                @foreach($suppliers as $supplier)
                                    <option value="{{ $supplier->id }}" @selected(old('supplier_id') == $supplier->id)>{{ $supplier->name }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label class="block text-sm font-bold text-gray-700 dark:text-gray-300">
                            Categoria
                            <select name="category" required
                                    class="mt-1 w-full rounded-xl border-gray-200 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200">
                                <option value="">Selecione</option>
                                @foreach([
                                    'parts' => 'Peças',
                                    'utilities' => 'Contas de consumo',
                                    'rent' => 'Aluguel',
                                    'payroll' => 'Folha de pagamento',
                                    'taxes' => 'Impostos',
                                    'other' => 'Outros',
                                ] as $value => $label)
                                    <option value="{{ $value }}" @selected(old('category', 'other') === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label class="block text-sm font-bold text-gray-700 dark:text-gray-300">
                            Descrição
                            <input type="text" name="description" value="{{ old('description') }}" maxlength="255" required
                                   class="mt-1 w-full rounded-xl border-gray-200 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200">
                        </label>
                        <label class="block text-sm font-bold text-gray-700 dark:text-gray-300">
                            Número do documento
                            <input type="text" name="document_number" value="{{ old('document_number') }}" maxlength="60"
                                   class="mt-1 w-full rounded-xl border-gray-200 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200">
                        </label>
                    </div>
                </section>

                <section class="space-y-4 border-t border-gray-100 dark:border-gray-700 pt-5">
                    <h3 class="font-black text-gray-800 dark:text-gray-100">Valores e vencimentos</h3>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <label class="block text-sm font-bold text-gray-700 dark:text-gray-300">
                            Data de emissão
                            <input type="date" name="issue_date" value="{{ old('issue_date', now()->toDateString()) }}" required
                                   class="mt-1 w-full rounded-xl border-gray-200 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200">
                        </label>
                        <label class="block text-sm font-bold text-gray-700 dark:text-gray-300">
                            Valor total
                            <input type="number" name="total" value="{{ old('total') }}" min="0.01" max="9999999999.99" step="0.01" required
                                   class="mt-1 w-full rounded-xl border-gray-200 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200">
                        </label>
                        <label class="block text-sm font-bold text-gray-700 dark:text-gray-300">
                            Número de parcelas
                            <input type="number" name="installments_count" value="{{ old('installments_count', 1) }}" min="1" max="60" step="1" required
                                   class="mt-1 w-full rounded-xl border-gray-200 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200">
                        </label>
                        <label class="block text-sm font-bold text-gray-700 dark:text-gray-300">
                            Primeiro vencimento
                            <input type="date" name="first_due_date" value="{{ old('first_due_date', now()->toDateString()) }}" required
                                   class="mt-1 w-full rounded-xl border-gray-200 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200">
                        </label>
                        <label class="block text-sm font-bold text-gray-700 dark:text-gray-300 sm:col-span-2">
                            Observações
                            <textarea name="notes" rows="3"
                                      class="mt-1 w-full rounded-xl border-gray-200 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200">{{ old('notes') }}</textarea>
                        </label>
                    </div>
                </section>

                <div class="flex flex-col-reverse sm:flex-row sm:justify-end gap-3 border-t border-gray-100 dark:border-gray-700 pt-5">
                    <a href="{{ route('accounts-payable.index') }}"
                       class="px-5 py-2 border border-gray-300 dark:border-gray-600 rounded-xl font-bold text-center text-gray-700 dark:text-gray-200">
                        Cancelar
                    </a>
                    <button type="submit"
                            class="px-5 py-2 bg-orange-600 hover:bg-orange-700 text-white rounded-xl font-bold">
                        Salvar conta
                    </button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
