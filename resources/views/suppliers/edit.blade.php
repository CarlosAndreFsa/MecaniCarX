<x-app-layout>
    <div class="px-4 md:px-8 py-6 space-y-6 max-w-5xl mx-auto">
        <div>
            <h2 class="text-2xl font-bold text-gray-800 dark:text-white">Editar fornecedor</h2>
            <p class="text-sm text-gray-500 dark:text-gray-400">{{ $supplier->name }}</p>
        </div>

        @include('suppliers.partials.form', ['supplier' => $supplier])
    </div>
</x-app-layout>
