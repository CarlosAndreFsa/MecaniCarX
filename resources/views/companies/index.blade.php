<x-app-layout>
    <div class="space-y-6 px-4 pb-8 md:px-8">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div class="min-w-0">
                <h2 class="text-2xl font-bold tracking-tight text-gray-800 dark:text-white">Empresas</h2>
                <p class="text-sm text-gray-500 dark:text-gray-400">Gerencie os dados cadastrais e o acesso das empresas.</p>
            </div>
            <a href="{{ route('companies.create') }}"
               class="w-full rounded-xl bg-orange-600 px-5 py-2 text-center text-sm font-bold text-white shadow-lg shadow-orange-600/20 transition hover:bg-orange-700 sm:w-auto">
                + Cadastrar empresa
            </a>
        </div>

        @include('components.flash-message')

        @if (session('temporary_email') && session('temporary_password'))
            <section class="rounded-xl border-l-4 border-orange-500 bg-orange-50 p-4 text-sm text-orange-900 dark:border-orange-400 dark:bg-orange-900/30 dark:text-orange-100">
                <p class="font-bold">Credenciais iniciais do administrador (exibidas uma única vez)</p>
                <p class="mt-2">E-mail: <strong>{{ session('temporary_email') }}</strong></p>
                <p>Senha temporária: <strong>{{ session('temporary_password') }}</strong></p>
                <p class="mt-1">As credenciais também foram enviadas por e-mail. A senha deverá ser trocada no primeiro acesso.</p>
            </section>
        @endif

        <form id="filter-form" method="GET" action="{{ route('companies.index') }}"
              class="flex flex-col gap-4 rounded-2xl border border-gray-100 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-800 md:flex-row">
            <input id="search-input" name="search" value="{{ request('search') }}"
                   placeholder="Nome, CNPJ, e-mail ou telefone" autocomplete="off"
                   class="w-full min-w-0 rounded-xl border-gray-200 bg-gray-50 text-gray-700 transition-all focus:border-orange-500 focus:ring-orange-500 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200 md:flex-1">
            <select id="status-select" name="status"
                    class="w-full rounded-xl border-gray-200 bg-gray-50 text-gray-700 transition-all focus:border-orange-500 focus:ring-orange-500 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200 md:w-64">
                <option value="">Todos os status</option>
                <option value="1" @selected(request('status') === '1')>Ativas</option>
                <option value="0" @selected(request('status') === '0')>Bloqueadas</option>
            </select>
            <input type="hidden" name="per_page" value="{{ request('per_page', 10) }}">
        </form>

        <div class="space-y-3 xl:hidden">
            @forelse ($companies as $company)
                <article class="min-w-0 space-y-4 rounded-2xl border border-gray-100 bg-white p-4 dark:border-gray-700 dark:bg-gray-800">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <h3 class="break-words font-bold text-gray-800 dark:text-gray-100">{{ $company->name }}</h3>
                            @if ($company->name_fantasy)
                                <p class="break-words text-xs text-gray-500 dark:text-gray-400">{{ $company->name_fantasy }}</p>
                            @endif
                        </div>
                        <span class="shrink-0 rounded-full px-3 py-1 text-xs font-black uppercase tracking-tighter {{ $company->active ? 'bg-green-100 text-green-700 dark:bg-green-900/40 dark:text-green-400' : 'bg-red-100 text-red-700 dark:bg-red-900/40 dark:text-red-400' }}">
                            {{ $company->active ? 'Ativa' : 'Bloqueada' }}
                        </span>
                    </div>

                    <dl class="grid grid-cols-1 gap-3 text-sm sm:grid-cols-2">
                        <div>
                            <dt class="text-xs uppercase text-gray-500 dark:text-gray-400">CNPJ</dt>
                            <dd class="break-words text-gray-800 dark:text-gray-200">{{ $company->cpf_cnpj ?: '—' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs uppercase text-gray-500 dark:text-gray-400">Contato</dt>
                            <dd class="break-all text-gray-800 dark:text-gray-200">{{ $company->email ?: '—' }}</dd>
                            <dd class="text-gray-600 dark:text-gray-300">{{ $company->phone ?: '—' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs uppercase text-gray-500 dark:text-gray-400">Cidade</dt>
                            <dd class="break-words text-gray-800 dark:text-gray-200">
                                {{ $company->address?->city ? $company->address->city . ' / ' . $company->address->state : '—' }}
                            </dd>
                        </div>
                        <div>
                            <dt class="text-xs uppercase text-gray-500 dark:text-gray-400">Usuários</dt>
                            <dd class="text-gray-800 dark:text-gray-200">{{ $company->users_count }}</dd>
                        </div>
                    </dl>

                    <div class="grid grid-cols-3 gap-2 border-t border-gray-100 pt-3 dark:border-gray-700">
                        <a href="{{ route('companies.show', $company) }}"
                           class="flex items-center justify-center rounded-lg py-2 text-xs font-bold text-gray-600 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-700">
                            Ver
                        </a>
                        <a href="{{ route('companies.edit', $company) }}"
                           class="flex items-center justify-center rounded-lg py-2 text-xs font-bold text-blue-600 hover:bg-blue-50 dark:hover:bg-gray-700">
                            Editar
                        </a>
                        @if ($company->active)
                            <a href="{{ route('companies.block', $company) }}"
                               class="flex items-center justify-center rounded-lg py-2 text-xs font-bold text-red-600 hover:bg-red-50 dark:hover:bg-gray-700">
                                Bloquear
                            </a>
                        @else
                            <form method="POST" action="{{ route('companies.active', $company) }}">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="w-full rounded-lg py-2 text-xs font-bold text-green-600 hover:bg-green-50 dark:hover:bg-gray-700">
                                    Ativar
                                </button>
                            </form>
                        @endif
                    </div>
                </article>
            @empty
                <div class="rounded-2xl border border-gray-100 bg-white p-8 text-center text-gray-500 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-400">
                    Nenhuma empresa encontrada.
                </div>
            @endforelse
        </div>

        <div class="hidden overflow-hidden rounded-2xl border border-gray-100 bg-white shadow-xl dark:border-gray-700 dark:bg-gray-800 xl:block">
            <div class="overflow-x-auto">
                <table class="w-full text-left">
                    <thead class="border-b border-gray-100 bg-gray-50/50 dark:border-gray-700 dark:bg-gray-900/30">
                        <tr>
                            <th class="p-4 text-xs font-black uppercase tracking-widest text-gray-500 dark:text-gray-400">Empresa</th>
                            <th class="p-4 text-xs font-black uppercase tracking-widest text-gray-500 dark:text-gray-400">CNPJ</th>
                            <th class="p-4 text-xs font-black uppercase tracking-widest text-gray-500 dark:text-gray-400">Contato</th>
                            <th class="p-4 text-xs font-black uppercase tracking-widest text-gray-500 dark:text-gray-400">Cidade</th>
                            <th class="p-4 text-center text-xs font-black uppercase tracking-widest text-gray-500 dark:text-gray-400">Status</th>
                            <th class="p-4 text-center text-xs font-black uppercase tracking-widest text-gray-500 dark:text-gray-400">Ações</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                        @forelse ($companies as $company)
                            <tr class="transition hover:bg-gray-50/50 dark:hover:bg-gray-700/30">
                                <td class="p-4">
                                    <div class="text-sm font-bold text-gray-800 dark:text-gray-200">{{ $company->name }}</div>
                                    @if ($company->name_fantasy)
                                        <div class="text-xs text-gray-500 dark:text-gray-400">{{ $company->name_fantasy }}</div>
                                    @endif
                                </td>
                                <td class="p-4 text-sm text-gray-700 dark:text-gray-300">{{ $company->cpf_cnpj ?: '—' }}</td>
                                <td class="p-4 text-sm text-gray-700 dark:text-gray-300">
                                    <div>{{ $company->email ?: '—' }}</div>
                                    <div class="text-xs text-gray-500 dark:text-gray-400">{{ $company->phone ?: '—' }}</div>
                                </td>
                                <td class="p-4 text-sm text-gray-700 dark:text-gray-300">
                                    {{ $company->address?->city ? $company->address->city . ' / ' . $company->address->state : '—' }}
                                </td>
                                <td class="p-4 text-center">
                                    <span class="rounded-full px-3 py-1 text-xs font-black uppercase tracking-tighter {{ $company->active ? 'bg-green-100 text-green-700 dark:bg-green-900/40 dark:text-green-400' : 'bg-red-100 text-red-700 dark:bg-red-900/40 dark:text-red-400' }}">
                                        {{ $company->active ? 'Ativa' : 'Bloqueada' }}
                                    </span>
                                </td>
                                <td class="p-4">
                                    <div class="flex items-center justify-center gap-2">
                                        @if ($company->active)
                                            <a href="{{ route('companies.block', $company) }}"
                                               class="p-2 text-gray-400 transition-colors hover:text-red-500"
                                               title="Bloquear" aria-label="Bloquear {{ $company->name }}">
                                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                            </a>
                                        @else
                                            <form method="POST" action="{{ route('companies.active', $company) }}" class="m-0 inline p-0">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="p-2 text-gray-400 transition-colors hover:text-green-500" title="Ativar" aria-label="Ativar {{ $company->name }}">
                                                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                                </button>
                                            </form>
                                        @endif
                                        <a href="{{ route('companies.show', $company) }}" class="p-2 text-gray-400 transition-colors hover:text-orange-600" title="Ver" aria-label="Ver {{ $company->name }}">
                                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                        </a>
                                        <a href="{{ route('companies.edit', $company) }}" class="p-2 text-gray-400 transition-colors hover:text-blue-500" title="Editar" aria-label="Editar {{ $company->name }}">
                                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2v-5M16.5 3.5a2.121 2.121 0 113 3L7 19l-4 1 1-4L16.5 3.5z"/></svg>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="p-10 text-center italic text-gray-500 dark:text-gray-400">Nenhuma empresa encontrada.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        @if (method_exists($companies, 'links'))
            <div class="flex flex-col gap-4 pt-2 sm:flex-row sm:items-center sm:justify-between">
                <form id="company-page-size-form" method="GET" action="{{ route('companies.index') }}"
                      class="flex items-center gap-3 text-sm text-gray-600 dark:text-gray-300">
                    <input type="hidden" name="search" value="{{ request('search') }}">
                    <input type="hidden" name="status" value="{{ request('status') }}">
                    <label for="company-page-size" class="whitespace-nowrap">Exibir registros:</label>
                    <select id="company-page-size" name="per_page" onchange="this.form.submit()"
                            class="rounded-xl border-gray-200 bg-white text-gray-700 focus:border-orange-500 focus:ring-orange-500 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200">
                        @foreach ([10, 25, 50, 100] as $pageSize)
                            <option value="{{ $pageSize }}" @selected((int) request('per_page', 10) === $pageSize)>{{ $pageSize }}</option>
                        @endforeach
                    </select>
                </form>
                <div>{{ $companies->links() }}</div>
            </div>
        @endif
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
