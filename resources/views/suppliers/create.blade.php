<x-app-layout>
    <div class="px-4 md:px-8 py-6 space-y-6 max-w-5xl mx-auto">
        <div>
            <h2 class="text-2xl font-bold text-gray-800 dark:text-white">Novo fornecedor</h2>
            <p class="text-sm text-gray-500 dark:text-gray-400">Cadastre os dados comerciais e o endereço do fornecedor.</p>
        </div>

        @include('suppliers.partials.form')
    </div>
</x-app-layout>
