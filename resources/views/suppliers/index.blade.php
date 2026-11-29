<x-app-layout>
    <div class="px-4 md:px-8 py-6 space-y-6">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <h2 class="text-2xl font-bold text-gray-800 dark:text-white">Fornecedores</h2>
                <p class="text-sm text-gray-500 dark:text-gray-400">Gerencie os dados cadastrais e endereços dos fornecedores.</p>
            </div>
            <a href="{{ route('suppliers.create') }}"
               class="px-5 py-2 bg-orange-600 text-white rounded-xl hover:bg-orange-700 text-sm font-bold">+ Novo fornecedor</a>
        </div>

        @if(session('success'))
            <div class="bg-green-100 border-l-4 border-green-500 text-green-700 p-4 rounded-r-xl">{{ session('success') }}</div>
        @endif

        <form method="GET" action="{{ route('suppliers.index') }}"
              class="bg-white dark:bg-gray-800 p-4 rounded-2xl border border-gray-100 dark:border-gray-700 flex flex-col md:flex-row gap-3">
            <input name="search" value="{{ request('search') }}" placeholder="Nome, documento, e-mail ou telefone"
                   class="flex-1 rounded-xl border-gray-200 dark:border-gray-700 dark:bg-gray-900">
            <select name="status" class="rounded-xl border-gray-200 dark:border-gray-700 dark:bg-gray-900">
                <option value="">Todos os status</option>
                <option value="1" @selected(request('status') === '1')>Ativos</option>
                <option value="0" @selected(request('status') === '0')>Inativos</option>
            </select>
            <button class="px-5 py-2 bg-gray-800 text-white rounded-xl font-bold">Filtrar</button>
            <a href="{{ route('suppliers.index') }}" class="px-4 py-2 text-sm font-bold text-gray-500 self-center">Limpar</a>
        </form>

        <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700 overflow-x-auto">
            <table class="w-full text-left">
                <thead class="bg-gray-50 dark:bg-gray-900/30">
                    <tr>
                        <th class="p-4 text-xs uppercase text-gray-500">Fornecedor</th>
                        <th class="p-4 text-xs uppercase text-gray-500">Documento</th>
                        <th class="p-4 text-xs uppercase text-gray-500">Contato</th>
                        <th class="p-4 text-xs uppercase text-gray-500">Cidade</th>
                        <th class="p-4 text-xs uppercase text-gray-500">Status</th>
                        <th class="p-4 text-xs uppercase text-gray-500 text-right">Ações</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                    @forelse($suppliers as $supplier)
                        <tr>
                            <td class="p-4">
                                <div class="font-bold">{{ $supplier->name }}</div>
                                @if($supplier->name_fantasy)
                                    <div class="text-xs text-gray-500">{{ $supplier->name_fantasy }}</div>
                                @endif
                            </td>
                            <td class="p-4 text-sm">{{ $supplier->cpf_cnpj ?: '—' }}</td>
                            <td class="p-4 text-sm">
                                <div>{{ $supplier->email ?: '—' }}</div>
                                <div class="text-xs text-gray-500">{{ $supplier->phone }}</div>
                            </td>
                            <td class="p-4 text-sm">
                                {{ $supplier->address?->city ? $supplier->address->city . ' / ' . $supplier->address->state : '—' }}
                            </td>
                            <td class="p-4">
                                <span class="px-3 py-1 rounded-full text-xs font-bold {{ $supplier->active ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-600' }}">
                                    {{ $supplier->active ? 'Ativo' : 'Inativo' }}
                                </span>
                            </td>
                            <td class="p-4">
                                <div class="flex justify-end gap-3">
                                    <a href="{{ route('suppliers.show', $supplier) }}" class="text-orange-600 font-bold text-sm">Ver</a>
                                    <a href="{{ route('suppliers.edit', $supplier) }}" class="text-blue-600 font-bold text-sm">Editar</a>
                                    <form method="POST" action="{{ route('suppliers.active', $supplier) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button class="text-sm font-bold {{ $supplier->active ? 'text-red-600' : 'text-green-600' }}">
                                            {{ $supplier->active ? 'Desativar' : 'Ativar' }}
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="p-10 text-center text-gray-500">Nenhum fornecedor encontrado.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{ $suppliers->links() }}
    </div>
</x-app-layout>
