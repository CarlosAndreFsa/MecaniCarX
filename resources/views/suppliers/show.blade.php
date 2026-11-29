<x-app-layout>
    <div class="px-4 md:px-8 py-6 space-y-6 max-w-5xl mx-auto">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h2 class="text-2xl font-bold text-gray-800 dark:text-white">{{ $supplier->name }}</h2>
                <p class="text-sm text-gray-500 dark:text-gray-400">Dados cadastrais e endereço do fornecedor.</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('suppliers.index') }}" class="px-4 py-2 border rounded-xl text-sm font-bold">Voltar</a>
                <a href="{{ route('suppliers.edit', $supplier) }}" class="px-4 py-2 bg-orange-600 text-white rounded-xl text-sm font-bold">Editar</a>
                <form method="POST" action="{{ route('suppliers.active', $supplier) }}">
                    @csrf
                    @method('PATCH')
                    <button class="px-4 py-2 border rounded-xl text-sm font-bold">
                        {{ $supplier->active ? 'Desativar' : 'Ativar' }}
                    </button>
                </form>
            </div>
        </div>

        @if(session('success'))
            <div class="bg-green-100 border-l-4 border-green-500 text-green-700 p-4 rounded-r-xl">{{ session('success') }}</div>
        @endif

        <section class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700 p-6">
            <div class="flex items-center justify-between border-b border-gray-100 dark:border-gray-700 pb-4 mb-5">
                <h3 class="text-lg font-bold">Dados cadastrais</h3>
                <span class="px-3 py-1 rounded-full text-xs font-bold {{ $supplier->active ? 'bg-green-100 text-green-700 dark:bg-green-900/40 dark:text-green-400' : 'bg-red-100 text-red-700 dark:bg-red-900/40 dark:text-red-400' }}">
                    {{ $supplier->active ? 'Ativo' : 'Inativo' }}
                </span>
            </div>
            <dl class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div><dt class="text-xs uppercase text-gray-500">Razão social / Nome</dt><dd class="font-bold mt-1">{{ $supplier->name }}</dd></div>
                <div><dt class="text-xs uppercase text-gray-500">Nome fantasia</dt><dd class="font-bold mt-1">{{ $supplier->name_fantasy ?: '—' }}</dd></div>
                <div><dt class="text-xs uppercase text-gray-500">CPF / CNPJ</dt><dd class="font-bold mt-1">{{ $supplier->cpf_cnpj ?: '—' }}</dd></div>
                <div><dt class="text-xs uppercase text-gray-500">E-mail</dt><dd class="font-bold mt-1">{{ $supplier->email ?: '—' }}</dd></div>
                <div><dt class="text-xs uppercase text-gray-500">Telefone</dt><dd class="font-bold mt-1">{{ $supplier->phone ?: '—' }}</dd></div>
                <div>
                    <dt class="text-xs uppercase text-gray-500">Site</dt>
                    <dd class="font-bold mt-1">
                        @if($supplier->website)
                            <a href="{{ str_starts_with($supplier->website, 'http') ? $supplier->website : 'https://' . $supplier->website }}"
                               target="_blank" rel="noopener noreferrer" class="text-orange-600 hover:underline">{{ $supplier->website }}</a>
                        @else
                            —
                        @endif
                    </dd>
                </div>
            </dl>
        </section>

        <section class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700 p-6">
            <h3 class="text-lg font-bold border-b border-gray-100 dark:border-gray-700 pb-4 mb-5">Endereço</h3>
            @if($supplier->address && ($supplier->address->street || $supplier->address->city || $supplier->address->zip_code))
                <dl class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <div><dt class="text-xs uppercase text-gray-500">Logradouro</dt><dd class="font-bold mt-1">{{ $supplier->address->street ?: '—' }}, {{ $supplier->address->number ?: 'S/N' }}</dd></div>
                    <div><dt class="text-xs uppercase text-gray-500">Complemento</dt><dd class="font-bold mt-1">{{ $supplier->address->complement ?: '—' }}</dd></div>
                    <div><dt class="text-xs uppercase text-gray-500">Bairro</dt><dd class="font-bold mt-1">{{ $supplier->address->district ?: '—' }}</dd></div>
                    <div><dt class="text-xs uppercase text-gray-500">Cidade / Estado</dt><dd class="font-bold mt-1">{{ $supplier->address->city ?: '—' }} / {{ $supplier->address->state ?: '—' }}</dd></div>
                    <div><dt class="text-xs uppercase text-gray-500">CEP</dt><dd class="font-bold mt-1">{{ $supplier->address->zip_code ?: '—' }}</dd></div>
                    <div><dt class="text-xs uppercase text-gray-500">País</dt><dd class="font-bold mt-1">{{ $supplier->address->country ?: '—' }}</dd></div>
                </dl>
            @else
                <p class="text-sm text-gray-500">Nenhum endereço cadastrado.</p>
            @endif
        </section>
    </div>
</x-app-layout>
