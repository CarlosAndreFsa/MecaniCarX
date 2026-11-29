<x-app-layout>
    <div class="px-4 md:px-8 space-y-6 pb-8">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="min-w-0">
                <h2 class="text-2xl font-bold text-gray-800 dark:text-white tracking-tight">Fornecedores</h2>
                <p class="text-sm text-gray-500 dark:text-gray-400">Gerencie os dados cadastrais e endereços dos fornecedores.</p>
            </div>
            <a href="{{ route('suppliers.create') }}"
               class="w-full sm:w-auto px-5 py-2 bg-orange-600 text-white rounded-xl hover:bg-orange-700 shadow-lg shadow-orange-600/20 transition font-bold text-sm text-center">+ Novo fornecedor</a>
        </div>

        @if(session('success'))
            <div class="bg-green-100 border-l-4 border-green-500 text-green-700 p-4 rounded-r-xl">{{ session('success') }}</div>
        @endif

        <form id="filter-form" method="GET" action="{{ route('suppliers.index') }}"
              class="bg-white dark:bg-gray-800 p-5 rounded-2xl border border-gray-100 dark:border-gray-700 shadow-sm flex flex-col md:flex-row gap-4">
            <input name="search" value="{{ request('search') }}" placeholder="Nome, documento, e-mail ou telefone"
                   id="search-input"
                   class="w-full md:flex-1 min-w-0 bg-gray-50 dark:bg-gray-900 border-gray-200 dark:border-gray-700 rounded-xl focus:ring-orange-500 focus:border-orange-500 text-gray-700 dark:text-gray-200 transition-all">
            <select name="status" id="status-select" class="w-full md:w-64 bg-gray-50 dark:bg-gray-900 border-gray-200 dark:border-gray-700 rounded-xl focus:ring-orange-500 focus:border-orange-500 text-gray-700 dark:text-gray-200 transition-all">
                <option value="">Todos os status</option>
                <option value="1" @selected(request('status') === '1')>Ativos</option>
                <option value="0" @selected(request('status') === '0')>Inativos</option>
            </select>
            <input type="hidden" name="per_page" value="{{ request('per_page', 10) }}">
        </form>

        <div class="xl:hidden space-y-3">
            @forelse($suppliers as $supplier)
                <article class="min-w-0 bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700 p-4 space-y-4">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <h3 class="font-bold break-words">{{ $supplier->name }}</h3>
                            @if($supplier->name_fantasy)
                                <p class="text-xs text-gray-500 break-words">{{ $supplier->name_fantasy }}</p>
                            @endif
                        </div>
                        <span class="shrink-0 px-3 py-1 text-xs font-black rounded-full uppercase tracking-tighter {{ $supplier->active ? 'bg-green-100 text-green-700 dark:bg-green-900/40 dark:text-green-400' : 'bg-red-100 text-red-700 dark:bg-red-900/40 dark:text-red-400' }}">
                            {{ $supplier->active ? 'Ativo' : 'Inativo' }}
                        </span>
                    </div>

                    <dl class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-sm">
                        <div>
                            <dt class="text-xs uppercase text-gray-500">Documento</dt>
                            <dd class="break-words">{{ $supplier->cpf_cnpj ?: '—' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs uppercase text-gray-500">Telefone</dt>
                            <dd class="break-words">{{ $supplier->phone ?: '—' }}</dd>
                        </div>
                        <div class="min-w-0">
                            <dt class="text-xs uppercase text-gray-500">E-mail</dt>
                            <dd class="break-all">{{ $supplier->email ?: '—' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs uppercase text-gray-500">Cidade</dt>
                            <dd class="break-words">{{ $supplier->address?->city ? $supplier->address->city . ' / ' . $supplier->address->state : '—' }}</dd>
                        </div>
                    </dl>

                    <div class="grid grid-cols-3 gap-2 border-t border-gray-100 dark:border-gray-700 pt-3">
                        <a href="{{ route('suppliers.show', $supplier) }}"
                           class="flex items-center justify-center gap-1 rounded-lg py-2 text-xs font-bold text-gray-600 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-700">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                            Ver
                        </a>
                        <a href="{{ route('suppliers.edit', $supplier) }}"
                           class="flex items-center justify-center gap-1 rounded-lg py-2 text-xs font-bold text-blue-600 hover:bg-blue-50 dark:hover:bg-gray-700">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2v-5M16.5 3.5a2.121 2.121 0 113 3L7 19l-4 1 1-4L16.5 3.5z"/></svg>
                            Editar
                        </a>
                        <form method="POST" action="{{ route('suppliers.active', $supplier) }}">
                            @csrf
                            @method('PATCH')
                            <button type="submit"
                                    class="w-full flex items-center justify-center gap-1 rounded-lg py-2 text-xs font-bold {{ $supplier->active ? 'text-red-600 hover:bg-red-50 dark:hover:bg-gray-700' : 'text-green-600 hover:bg-green-50 dark:hover:bg-gray-700' }}">
                                {{ $supplier->active ? 'Desativar' : 'Ativar' }}
                            </button>
                        </form>
                    </div>
                </article>
            @empty
                <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700 p-8 text-center text-gray-500">
                    Nenhum fornecedor encontrado.
                </div>
            @endforelse
        </div>

        <div class="hidden xl:block bg-white dark:bg-gray-800 shadow-xl rounded-2xl border border-gray-100 dark:border-gray-700 overflow-hidden">
            <div class="overflow-x-auto">
            <table class="w-full text-left">
                <thead class="bg-gray-50/50 dark:bg-gray-900/30 border-b border-gray-100 dark:border-gray-700">
                    <tr>
                        <th class="p-4 text-xs font-black text-gray-500 dark:text-gray-400 uppercase tracking-widest">Fornecedor</th>
                        <th class="p-4 text-xs font-black text-gray-500 dark:text-gray-400 uppercase tracking-widest">Documento</th>
                        <th class="p-4 text-xs font-black text-gray-500 dark:text-gray-400 uppercase tracking-widest">Contato</th>
                        <th class="p-4 text-xs font-black text-gray-500 dark:text-gray-400 uppercase tracking-widest">Cidade</th>
                        <th class="p-4 text-xs font-black text-gray-500 dark:text-gray-400 uppercase tracking-widest text-center">Status</th>
                        <th class="p-4 text-xs font-black text-gray-500 dark:text-gray-400 uppercase tracking-widest text-center">Ações</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                    @forelse($suppliers as $supplier)
                        <tr class="hover:bg-gray-50/50 dark:hover:bg-gray-700/30 transition">
                            <td class="p-4">
                                <div class="text-sm font-bold text-gray-800 dark:text-gray-200">{{ $supplier->name }}</div>
                                @if($supplier->name_fantasy)
                                    <div class="text-xs text-gray-500 dark:text-gray-400">{{ $supplier->name_fantasy }}</div>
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
                            <td class="p-4 text-center">
                                <span class="px-3 py-1 text-xs font-black rounded-full uppercase tracking-tighter {{ $supplier->active ? 'bg-green-100 text-green-700 dark:bg-green-900/40 dark:text-green-400' : 'bg-red-100 text-red-700 dark:bg-red-900/40 dark:text-red-400' }}">
                                    {{ $supplier->active ? 'Ativo' : 'Inativo' }}
                                </span>
                            </td>
                            <td class="p-4">
                                <div class="flex justify-center gap-2 items-center">
                                    <form method="POST" action="{{ route('suppliers.active', $supplier) }}" class="inline m-0 p-0">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit"
                                                class="p-2 transition-colors {{ $supplier->active ? 'text-gray-400 hover:text-red-500' : 'text-gray-400 hover:text-green-500' }}"
                                                title="{{ $supplier->active ? 'Desativar' : 'Ativar' }}">
                                            @if($supplier->active)
                                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                            @else
                                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                            @endif
                                        </button>
                                    </form>
                                    <a href="{{ route('suppliers.show', $supplier) }}" class="p-2 text-gray-400 hover:text-orange-600 transition-colors" title="Ver">
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                    </a>
                                    <a href="{{ route('suppliers.edit', $supplier) }}" class="p-2 text-gray-400 hover:text-blue-500 transition-colors" title="Editar">
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2v-5M16.5 3.5a2.121 2.121 0 113 3L7 19l-4 1 1-4L16.5 3.5z"/></svg>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="p-10 text-center text-gray-500 dark:text-gray-400 italic">Nenhum fornecedor encontrado.</td></tr>
                    @endforelse
                </tbody>
            </table>
            </div>
        </div>

        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <p class="text-sm text-gray-500 dark:text-gray-400 text-center sm:text-left">
                @if($suppliers->total())
                    Exibindo {{ $suppliers->firstItem() }}–{{ $suppliers->lastItem() }} de {{ $suppliers->total() }} fornecedores
                @else
                    Nenhum fornecedor para exibir
                @endif
            </p>

            <form id="supplier-page-size-form" method="GET" action="{{ route('suppliers.index') }}"
                  class="flex items-center justify-center gap-2 text-sm">
                @if(request()->filled('search'))
                    <input type="hidden" name="search" value="{{ request('search') }}">
                @endif
                @if(request()->has('status'))
                    <input type="hidden" name="status" value="{{ request('status') }}">
                @endif
                <label for="supplier-page-size" class="font-bold text-gray-600 dark:text-gray-300">Registros por página</label>
                <select id="supplier-page-size" name="per_page" onchange="this.form.submit()"
                        class="rounded-xl border-gray-200 dark:border-gray-700 dark:bg-gray-900">
                    @foreach([10, 25, 50, 100] as $pageSize)
                        <option value="{{ $pageSize }}" @selected((int) request('per_page', 10) === $pageSize)>{{ $pageSize }}</option>
                    @endforeach
                </select>
            </form>
        </div>

        <div class="w-full overflow-x-auto">
            {{ $suppliers->links() }}
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const form = document.getElementById('filter-form');
            const searchInput = document.getElementById('search-input');
            const statusSelect = document.getElementById('status-select');
            let timer;

            if (searchInput) {
                searchInput.addEventListener('input', () => {
                    clearTimeout(timer);
                    timer = setTimeout(() => form.submit(), 500);
                });
            }

            if (statusSelect) {
                statusSelect.addEventListener('change', () => form.submit());
            }
        });
    </script>
</x-app-layout>
