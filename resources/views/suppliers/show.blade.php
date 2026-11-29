<x-app-layout>
    <x-slot name="header">
        <div class="px-4 md:px-8">
            <div class="min-w-0">
                <h2 class="text-2xl font-bold text-gray-800 dark:text-white tracking-tight">
                    Dados do Fornecedor <span class="text-orange-600">{{ $supplier->name }}</span>
                </h2>
                <p class="text-sm text-gray-500 dark:text-gray-400 font-medium italic">Detalhes e informações de contato</p>
            </div>
        </div>
    </x-slot>

    <div class="pt-6 pb-12 w-full max-w-7xl mx-auto">
        <div class="px-4 md:px-8 space-y-6">
            <div class="sticky top-0 z-30 -mx-4 md:-mx-8 px-4 md:px-8 py-3 bg-gray-50/95 dark:bg-slate-950/95 backdrop-blur border-b border-gray-200 dark:border-gray-700">
                <div class="flex flex-col sm:flex-row sm:justify-end gap-3">
                <a href="{{ route('suppliers.index') }}"
                   class="w-full sm:w-auto px-5 py-2 bg-white dark:bg-gray-800 text-gray-700 dark:text-gray-300 rounded-xl border border-gray-200 dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-700 transition font-semibold text-sm shadow-sm text-center">
                    Voltar
                </a>
                <form method="POST" action="{{ route('suppliers.active', $supplier) }}" class="m-0 w-full sm:w-auto">
                    @csrf
                    @method('PATCH')
                    <button type="submit"
                            class="w-full sm:w-auto px-5 py-2 rounded-xl transition font-bold text-sm shadow-sm border {{ $supplier->active ? 'bg-red-50 text-red-600 hover:bg-red-100 border-red-200 dark:bg-red-900/20 dark:border-red-900/50 dark:hover:bg-red-900/40' : 'bg-green-50 text-green-600 hover:bg-green-100 border-green-200 dark:bg-green-900/20 dark:border-green-900/50 dark:hover:bg-green-900/40' }}">
                        {{ $supplier->active ? 'Desativar' : 'Ativar' }}
                    </button>
                </form>
                <a href="{{ route('suppliers.edit', $supplier) }}"
                   class="w-full sm:w-auto px-5 py-2 bg-orange-600 text-white rounded-xl hover:bg-orange-700 shadow-lg shadow-orange-600/20 transition font-bold text-sm text-center">
                    Editar Fornecedor
                </a>
                </div>
            </div>
            @include('suppliers.partials.flash-message')

            <section class="bg-white dark:bg-gray-800 border border-gray-100 dark:border-gray-700 rounded-2xl shadow-sm p-6 overflow-hidden relative">
                <div class="absolute top-0 left-0 w-1 h-full {{ $supplier->active ? 'bg-green-500 dark:bg-green-400' : 'bg-red-500 dark:bg-red-400' }}"></div>
                <div class="flex justify-between items-start mb-6 border-b border-gray-100 dark:border-gray-700 pb-4">
                    <h3 class="text-lg font-black text-gray-700 dark:text-gray-200 flex items-center gap-2 uppercase tracking-tighter">
                        <svg class="w-5 h-5 text-orange-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                        </svg>
                        Informações Gerais
                    </h3>
                    <span class="px-3 py-1 text-[10px] font-black rounded-lg uppercase {{ $supplier->active ? 'bg-green-100 text-green-700 dark:bg-green-900/40 dark:text-green-400' : 'bg-red-100 text-red-700 dark:bg-red-900/40 dark:text-red-400' }}">
                        {{ $supplier->active ? 'Ativo' : 'Inativo' }}
                    </span>
                </div>
                <dl class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-6">
                    <div>
                        <dt class="text-[10px] font-black text-gray-500 dark:text-gray-400 uppercase tracking-widest mb-1">CPF / CNPJ</dt>
                        <dd class="text-base font-bold text-gray-800 dark:text-gray-200">{{ $supplier->cpf_cnpj ?: '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-[10px] font-black text-gray-500 dark:text-gray-400 uppercase tracking-widest mb-1">Razão Social / Nome</dt>
                        <dd class="text-base font-bold text-gray-800 dark:text-gray-200 break-words">{{ $supplier->name }}</dd>
                    </div>
                    <div>
                        <dt class="text-[10px] font-black text-gray-500 dark:text-gray-400 uppercase tracking-widest mb-1">Nome Fantasia</dt>
                        <dd class="text-base font-bold text-gray-800 dark:text-gray-200 break-words">{{ $supplier->name_fantasy ?: '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-[10px] font-black text-gray-500 dark:text-gray-400 uppercase tracking-widest mb-1">E-mail</dt>
                        <dd class="text-base font-bold text-gray-800 dark:text-gray-200 break-all">{{ $supplier->email ?: '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-[10px] font-black text-gray-500 dark:text-gray-400 uppercase tracking-widest mb-1">Telefone</dt>
                        <dd class="text-base font-bold text-gray-800 dark:text-gray-200">{{ $supplier->phone ?: '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-[10px] font-black text-gray-500 dark:text-gray-400 uppercase tracking-widest mb-1">Website</dt>
                        <dd class="text-base font-bold text-gray-800 dark:text-gray-200 break-all">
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

            <section class="bg-white dark:bg-gray-800 border border-gray-100 dark:border-gray-700 rounded-2xl shadow-sm p-6 border-l-4 border-l-orange-600 dark:border-l-orange-400">
                <h3 class="text-lg font-black text-gray-700 dark:text-gray-200 mb-6 flex items-center gap-2 uppercase tracking-tighter border-b border-gray-100 dark:border-gray-700 pb-4">
                    <svg class="w-5 h-5 text-orange-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                    </svg>
                    Endereço
                </h3>
                @if($supplier->address && ($supplier->address->street || $supplier->address->number || $supplier->address->complement || $supplier->address->district || $supplier->address->city || $supplier->address->state || $supplier->address->zip_code || $supplier->address->country))
                    <dl class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-6">
                        <div>
                            <dt class="text-[10px] font-black text-gray-500 dark:text-gray-400 uppercase tracking-widest mb-1">CEP</dt>
                            <dd class="text-base font-bold text-gray-800 dark:text-gray-200">{{ $supplier->address->zip_code ?: '—' }}</dd>
                        </div>
                        <div class="md:col-span-2">
                            <dt class="text-[10px] font-black text-gray-500 dark:text-gray-400 uppercase tracking-widest mb-1">Logradouro</dt>
                            <dd class="text-base font-bold text-gray-800 dark:text-gray-200 break-words">{{ $supplier->address->street ?: '—' }}, {{ $supplier->address->number ?: 'S/N' }}</dd>
                        </div>
                        <div>
                            <dt class="text-[10px] font-black text-gray-500 dark:text-gray-400 uppercase tracking-widest mb-1">Complemento</dt>
                            <dd class="text-base font-bold text-gray-800 dark:text-gray-200 break-words">{{ $supplier->address->complement ?: '—' }}</dd>
                        </div>
                        <div>
                            <dt class="text-[10px] font-black text-gray-500 dark:text-gray-400 uppercase tracking-widest mb-1">Bairro</dt>
                            <dd class="text-base font-bold text-gray-800 dark:text-gray-200 break-words">{{ $supplier->address->district ?: '—' }}</dd>
                        </div>
                        <div>
                            <dt class="text-[10px] font-black text-gray-500 dark:text-gray-400 uppercase tracking-widest mb-1">Cidade / Estado</dt>
                            <dd class="text-base font-bold text-gray-800 dark:text-gray-200 break-words">{{ $supplier->address->city ?: '—' }} / {{ $supplier->address->state ?: '—' }}</dd>
                        </div>
                        <div>
                            <dt class="text-[10px] font-black text-gray-500 dark:text-gray-400 uppercase tracking-widest mb-1">País</dt>
                            <dd class="text-base font-bold text-gray-800 dark:text-gray-200">{{ $supplier->address->country ?: '—' }}</dd>
                        </div>
                    </dl>
                @else
                    <div class="text-center py-6">
                        <p class="text-gray-500 dark:text-gray-400 font-medium">Nenhum endereço cadastrado para este fornecedor.</p>
                    </div>
                @endif
            </section>
        </div>
    </div>
</x-app-layout>
