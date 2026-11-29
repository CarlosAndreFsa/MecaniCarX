<x-app-layout>
    <x-slot name="header">
        <div class="px-4 md:px-8">
            <div class="min-w-0">
                <h2 class="text-2xl font-bold text-gray-800 dark:text-white tracking-tight">
                    Editar Fornecedor <span class="text-orange-600">{{ $supplier->name }}</span>
                </h2>
                <p class="text-sm text-gray-500 dark:text-gray-400 font-medium italic">Atualize os dados do fornecedor</p>
            </div>
        </div>
    </x-slot>

    <div class="pt-4 pb-8 w-full max-w-7xl mx-auto">
        <div class="px-4 md:px-8">
            <div class="sticky top-0 z-30 -mx-4 md:-mx-8 mb-4 px-4 md:px-8 py-3 bg-gray-50/95 dark:bg-slate-950/95 backdrop-blur border-b border-gray-200 dark:border-gray-700">
                <div class="flex flex-col-reverse sm:flex-row sm:justify-end gap-3">
                <a href="{{ route('suppliers.index') }}"
                   class="w-full sm:w-auto px-5 py-2 bg-white dark:bg-gray-800 text-gray-700 dark:text-gray-300 rounded-xl border border-gray-200 dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-700 transition font-semibold text-sm shadow-sm text-center">
                    Cancelar
                </a>
                <button type="submit" form="main-form"
                        class="w-full sm:w-auto px-5 py-2 bg-orange-600 text-white rounded-xl hover:bg-orange-700 shadow-lg shadow-orange-600/20 transition font-bold text-sm">
                    Atualizar Fornecedor
                </button>
                </div>
            </div>
            @include('suppliers.partials.form', ['supplier' => $supplier])
        </div>
    </div>
</x-app-layout>
