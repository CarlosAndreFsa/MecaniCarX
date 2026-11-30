<x-app-layout>
    <x-slot name="header">
        <div class="px-4 md:px-8">
            <div class="min-w-0">
                <h2 class="text-2xl font-bold tracking-tight text-gray-800 dark:text-white">
                    Editar empresa <span class="text-orange-600">{{ $company->name }}</span>
                </h2>
                <p class="text-sm font-medium italic text-gray-500 dark:text-gray-400">Atualize os dados cadastrais e o endereço da empresa</p>
            </div>
        </div>
    </x-slot>

    <div class="mx-auto w-full max-w-7xl px-4 pb-8 pt-4 md:px-8">
        <div class="sticky top-0 z-30 -mx-4 mb-4 border-b border-gray-200 bg-gray-50/95 px-4 py-3 backdrop-blur dark:border-gray-700 dark:bg-slate-950/95 md:-mx-8 md:px-8">
            <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                <a href="{{ $isSuperAdmin ? route('companies.show', $company) : route('company.show') }}"
                   class="w-full rounded-xl border border-gray-200 bg-white px-5 py-2 text-center text-sm font-semibold text-gray-700 shadow-sm transition hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-gray-700 sm:w-auto">
                    Cancelar
                </a>
                <button type="submit" form="main-form"
                        class="w-full rounded-xl bg-orange-600 px-5 py-2 text-sm font-bold text-white shadow-lg shadow-orange-600/20 transition hover:bg-orange-700 sm:w-auto">
                    Atualizar empresa
                </button>
            </div>
        </div>
        @include('companies.partials.form', [
            'company' => $company,
            'isCreate' => false,
            'isSuperAdmin' => $isSuperAdmin,
        ])
    </div>
</x-app-layout>
