<x-app-layout>
    {{-- Alertas Dinâmicos --}}
    <div class="space-y-4 mb-4 px-4 md:px-8 pt-4">
        @if(session('temporary_password'))
            <div x-data="{
                     show: true,
                     copyPassword() {
                         navigator.clipboard.writeText(document.getElementById('temporary-password').textContent)
                             .finally(() => this.show = false);
                     }
                 }"
                 x-show="show"
                 x-init="setTimeout(() => show = false, 15000)"
                 x-transition:leave="transition ease-in duration-500"
                 x-transition:leave-start="opacity-100"
                 x-transition:leave-end="opacity-0"
                 class="bg-blue-50 dark:bg-blue-900/30 border-l-4 border-blue-500 dark:border-blue-400 text-blue-800 dark:text-blue-300 p-4 shadow-sm rounded-r-xl flex justify-between items-start"
                 role="alert">
                <div>
                    <p class="font-bold">Acesso temporário criado</p>
                    <p class="text-sm mt-1">Email: <strong>{{ session('temporary_email') }}</strong></p>
                    <p class="text-sm">Senha temporária:
                        <strong id="temporary-password">{{ session('temporary_password') }}</strong>
                        <button type="button"
                            @click="copyPassword"
                            class="ml-2 underline font-bold">Copiar senha</button>
                    </p>
                </div>
                <button type="button" @click="show = false" aria-label="Fechar notificação"
                    class="ml-4 text-xl font-bold leading-none">&times;</button>
            </div>
        @endif

        @foreach (['success' => 'bg-green-100 border-green-500 text-green-700 dark:bg-green-900/30 dark:border-green-400 dark:text-green-400',
                   'edit' => 'bg-yellow-100 border-yellow-500 text-yellow-700 dark:bg-yellow-900/30 dark:border-yellow-400 dark:text-yellow-400',
                   'delete' => 'bg-red-100 border-red-500 text-red-700 dark:bg-red-900/30 dark:border-red-400 dark:text-red-400',
                   'error' => 'bg-red-100 border-red-500 text-red-700 dark:bg-red-900/30 dark:border-red-400 dark:text-red-400'] as $key => $style)
            
            @if(session($key))
                <div x-data="{ show: true }" 
                     x-show="show" 
                     x-init="setTimeout(() => show = false, 3000)"
                     x-transition:leave="transition ease-in duration-1000"
                     x-transition:leave-start="opacity-100"
                     x-transition:leave-end="opacity-0"
                     class="{{ $style }} border-l-4 p-4 shadow-sm flex justify-between items-center rounded-r-xl" 
                     role="alert">
                    <div>
                        <p class="font-bold">{{ ucfirst($key === 'delete' ? 'Excluído' : ($key === 'error' ? 'Erro' : ($key === 'edit' ? 'Editado' : 'Sucesso'))) }}</p>
                        <p class="text-sm">{{ session($key) }}</p>
                    </div>
                    <button type="button" @click="show = false" aria-label="Fechar notificação"
                        class="ml-4 text-xl font-bold leading-none">&times;</button>
                </div>
            @endif
        @endforeach
    </div>

    <div class="px-4 md:px-8 space-y-6 pb-8">
        {{-- HEADER --}}
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <h2 class="text-2xl font-bold text-gray-800 dark:text-white tracking-tight">Clientes</h2>
                <p class="text-sm text-gray-500 dark:text-gray-400">Gerencie os clientes da sua oficina</p>
            </div>
            <div class="flex flex-col sm:flex-row gap-3">
                <a href="{{ route('customer.create') }}"
                    class="w-full sm:w-auto px-5 py-2 bg-orange-600 text-white rounded-xl hover:bg-orange-700 shadow-lg shadow-orange-600/20 transition font-bold text-sm text-center">
                    + Novo Cliente
                </a>
            </div>
        </div>

        {{-- FILTRO --}}
        <div class="bg-white dark:bg-gray-800 p-5 rounded-2xl border border-gray-100 dark:border-gray-700 shadow-sm">
            <form id="filter-form" action="{{ route('customer.index') }}" method="GET" class="flex flex-col md:flex-row gap-4">
                <div class="flex-1 relative">
                    <input type="text" 
                        id="search-input"
                        name="search" 
                        value="{{ request('search') }}" 
                        placeholder="Nome, Email ou Documento do Cliente..." 
                        class="w-full bg-gray-50 dark:bg-gray-900 border-gray-200 dark:border-gray-700 rounded-xl focus:ring-orange-500 focus:border-orange-500 text-gray-700 dark:text-gray-200 transition-all">
                </div>

                <div class="w-full md:w-64">
                    <select name="status" id="status-select" class="w-full bg-gray-50 dark:bg-gray-900 border-gray-200 dark:border-gray-700 rounded-xl focus:ring-orange-500 focus:border-orange-500 text-gray-700 dark:text-gray-200 transition-all">
                        <option value="">Todos os Status</option>
                        <option value="1" {{ request('status') == '1' ? 'selected' : '' }}>Ativo</option>
                        <option value="0" {{ request('status') == '0' ? 'selected' : '' }}>Inativo</option>
                    </select>
                </div>
                <input type="hidden" name="per_page" value="{{ request('per_page', 10) }}">
            </form>
        </div>

        <div class="xl:hidden space-y-3">
            @forelse ($customers as $customer)
                <article class="min-w-0 bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700 p-4 space-y-4">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <h3 class="font-bold text-gray-800 dark:text-gray-200 break-words">{{ $customer->name }}</h3>
                            @if($customer->name_fantasy)
                                <p class="text-xs text-gray-500 dark:text-gray-400 break-words">{{ $customer->name_fantasy }}</p>
                            @endif
                        </div>
                        <span class="shrink-0 px-3 py-1 text-xs font-black rounded-full uppercase tracking-tighter {{ $customer->active ? 'bg-green-100 text-green-700 dark:bg-green-900/40 dark:text-green-400' : 'bg-red-100 text-red-700 dark:bg-red-900/40 dark:text-red-400' }}">
                            {{ $customer->active ? 'Ativo' : 'Inativo' }}
                        </span>
                    </div>

                    <dl class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-sm text-gray-700 dark:text-gray-300">
                        <div>
                            <dt class="text-xs uppercase text-gray-500 dark:text-gray-400">Documento</dt>
                            <dd class="break-words">{{ $customer->cpf_cnpj ?: '—' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs uppercase text-gray-500 dark:text-gray-400">Telefone</dt>
                            <dd class="break-words">{{ $customer->phone ?: '—' }}</dd>
                        </div>
                        <div class="min-w-0">
                            <dt class="text-xs uppercase text-gray-500 dark:text-gray-400">E-mail</dt>
                            <dd class="break-all">{{ $customer->email ?: '—' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs uppercase text-gray-500 dark:text-gray-400">Cidade</dt>
                            <dd class="break-words">{{ $customer->address?->city ? $customer->address->city . ' / ' . $customer->address->state : '—' }}</dd>
                        </div>
                    </dl>

                    <div class="grid grid-cols-3 gap-2 border-t border-gray-100 dark:border-gray-700 pt-3">
                        <a href="{{ route('customer.show', $customer) }}"
                           class="flex items-center justify-center gap-1 rounded-lg py-2 text-xs font-bold text-gray-600 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-700">
                            Ver
                        </a>
                        <a href="{{ route('customer.edit', $customer) }}"
                           class="flex items-center justify-center gap-1 rounded-lg py-2 text-xs font-bold text-blue-600 hover:bg-blue-50 dark:text-blue-400 dark:hover:bg-gray-700">
                            Editar
                        </a>
                        <form method="POST" action="{{ route('customer.active', $customer) }}">
                            @csrf
                            @method('PATCH')
                            <button type="submit"
                                    class="w-full flex items-center justify-center gap-1 rounded-lg py-2 text-xs font-bold {{ $customer->active ? 'text-red-600 hover:bg-red-50 dark:text-red-400 dark:hover:bg-gray-700' : 'text-green-600 hover:bg-green-50 dark:text-green-400 dark:hover:bg-gray-700' }}">
                                {{ $customer->active ? 'Desativar' : 'Ativar' }}
                            </button>
                        </form>
                    </div>
                </article>
            @empty
                <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700 p-8 text-center text-gray-500 dark:text-gray-400">
                    Nenhum cliente encontrado.
                </div>
            @endforelse
        </div>

        {{-- TABELA --}}
        <div class="hidden xl:block bg-white dark:bg-gray-800 shadow-xl rounded-2xl border border-gray-100 dark:border-gray-700 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left">
                    <thead class="bg-gray-50/50 dark:bg-gray-900/30 border-b border-gray-100 dark:border-gray-700">
                        <tr>
                            <th class="p-4 text-xs font-black text-gray-500 dark:text-gray-400 uppercase tracking-widest">Cliente</th>
                            <th class="p-4 text-xs font-black text-gray-500 dark:text-gray-400 uppercase tracking-widest">Documento</th>
                            <th class="p-4 text-xs font-black text-gray-500 dark:text-gray-400 uppercase tracking-widest">Contato</th>
                            <th class="p-4 text-xs font-black text-gray-500 dark:text-gray-400 uppercase tracking-widest">Cidade</th>
                            <th class="p-4 text-xs font-black text-gray-500 dark:text-gray-400 uppercase tracking-widest text-center">Status</th>
                            <th class="p-4 text-xs font-black text-gray-500 dark:text-gray-400 uppercase tracking-widest text-center">Ações</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                        @forelse ($customers as $customer)
                            <tr class="hover:bg-gray-50/50 dark:hover:bg-gray-700/30 transition">
                                <td class="p-4">
                                    <div class="text-sm font-bold text-gray-800 dark:text-gray-200">{{ $customer->name }}</div>
                                    @if($customer->name_fantasy)
                                        <div class="text-xs text-gray-500 dark:text-gray-400">{{ $customer->name_fantasy }}</div>
                                    @endif
                                </td>
                                <td class="p-4 text-sm text-gray-700 dark:text-gray-300">{{ $customer->cpf_cnpj ?: '—' }}</td>
                                <td class="p-4">
                                    <div class="text-sm font-semibold text-gray-800 dark:text-gray-200">{{ $customer->email }}</div>
                                    @if($customer->phone)
                                        <div class="text-xs text-gray-500 dark:text-gray-400">{{ $customer->phone }}</div>
                                    @endif
                                </td>
                                <td class="p-4 text-sm text-gray-700 dark:text-gray-300">
                                    {{ $customer->address?->city ? $customer->address->city . ' / ' . $customer->address->state : '—' }}
                                </td>
                                <td class="p-4 text-center">
                                    @if($customer->active)
                                        <span class="px-3 py-1 text-xs font-black rounded-full uppercase tracking-tighter bg-green-100 text-green-700 dark:bg-green-900/40 dark:text-green-400">
                                            Ativo
                                        </span>
                                    @else
                                        <span class="px-3 py-1 text-xs font-black rounded-full uppercase tracking-tighter bg-red-100 text-red-700 dark:bg-red-900/40 dark:text-red-400">
                                            Inativo
                                        </span>
                                    @endif
                                </td>
                                <td class="p-4">
                                    <div class="flex justify-center gap-2 items-center">
                                        <form method="POST" action="{{ route('customer.active', $customer) }}" class="inline m-0 p-0">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="p-2 transition-colors {{ $customer->active ? 'text-gray-400 hover:text-red-500' : 'text-gray-400 hover:text-green-500' }}" title="{{ $customer->active ? 'Desativar' : 'Ativar' }}">
                                                @if($customer->active)
                                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                                                @else
                                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                                                @endif
                                            </button>
                                        </form>
                                        <a href="{{ route('customer.show', $customer) }}" class="p-2 text-gray-400 hover:text-orange-600 transition-colors" title="Ver" aria-label="Ver cliente">
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                        </a>
                                        <a href="{{ route('customer.edit', $customer) }}" class="p-2 text-gray-400 hover:text-blue-500 transition-colors" title="Editar" aria-label="Editar cliente">
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2v-5M16.5 3.5a2.121 2.121 0 113 3L7 19l-4 1 1-4L16.5 3.5z"/></svg>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="p-10 text-center text-gray-500 dark:text-gray-400 italic">Nenhum cliente encontrado.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        @if(method_exists($customers, 'links'))
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pt-2">
            <form id="customer-page-size-form" method="GET" action="{{ route('customer.index') }}"
                  class="flex items-center gap-3 text-sm text-gray-600 dark:text-gray-300">
                <input type="hidden" name="search" value="{{ request('search') }}">
                <input type="hidden" name="status" value="{{ request('status') }}">
                <label for="customer-page-size" class="whitespace-nowrap">Exibir registros:</label>
                <select id="customer-page-size" name="per_page" onchange="this.form.submit()"
                        class="rounded-xl border-gray-200 bg-white text-gray-700 focus:border-orange-500 focus:ring-orange-500 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200">
                    @foreach([10, 25, 50, 100] as $pageSize)
                        <option value="{{ $pageSize }}" @selected((int) request('per_page', 10) === $pageSize)>{{ $pageSize }}</option>
                    @endforeach
                </select>
            </form>
            <div>
                {{ $customers->links() }}
            </div>
        </div>
        @endif
    </div>

    {{-- Script de Filtro --}}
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

                if (searchInput.value !== '') {
                    searchInput.focus();
                    const val = searchInput.value;
                    searchInput.value = '';
                    searchInput.value = val;
                }
            }

            if (statusSelect) {
                statusSelect.addEventListener('change', () => form.submit());
            }
        });
    </script>
</x-app-layout>