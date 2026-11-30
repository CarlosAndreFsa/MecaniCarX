@php
    $labelClasses = 'block text-sm font-bold text-gray-700 dark:text-gray-300 mb-2';
    $inputClasses = 'w-full bg-gray-50 dark:bg-gray-900 border-gray-200 dark:border-gray-700 rounded-xl focus:ring-orange-500 focus:border-orange-500 text-gray-700 dark:text-gray-200 shadow-sm text-sm';
@endphp

@if ($errors->any())
    <div class="mb-6 rounded-r-xl border-l-4 border-red-500 bg-red-100 p-4 text-red-700 dark:bg-red-900/30 dark:text-red-300">
        @foreach ($errors->all() as $error)
            <p>{{ $error }}</p>
        @endforeach
    </div>
@endif

<form id="main-form" method="POST"
      action="{{ $isCreate ? route('companies.store') : ($isSuperAdmin ? route('companies.update', $company) : route('company.update')) }}"
      class="space-y-6">
    @csrf
    @unless ($isCreate)
        @method('PUT')
    @endunless

    <section class="rounded-2xl border border-l-4 border-gray-100 border-l-green-500 bg-white p-6 shadow-sm dark:border-gray-700 dark:border-l-green-400 dark:bg-gray-800">
        <h3 class="mb-6 flex items-center gap-2 border-b border-gray-100 pb-2 text-lg font-bold text-gray-700 dark:border-gray-700 dark:text-gray-200">
            <svg class="h-5 w-5 text-orange-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
            </svg>
            Informações Gerais
        </h3>
        <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
            <div>
                <label for="cpf_cnpj" class="{{ $labelClasses }}">CNPJ</label>
                <input id="cpf_cnpj" name="cpf_cnpj" value="{{ old('cpf_cnpj', $company?->cpf_cnpj) }}"
                       maxlength="20" inputmode="text" autocomplete="off" placeholder="Digite o CNPJ"
                       @disabled(! $isSuperAdmin)
                       aria-describedby="supplier-document-feedback" class="{{ $inputClasses }}">
                @error('cpf_cnpj') <p class="mt-1 text-xs font-bold text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                <p id="supplier-document-feedback" aria-live="polite" class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                    @if ($isSuperAdmin)
                        CNPJs numéricos válidos consultam dados públicos na BrasilAPI. O CEP preenche o endereço automaticamente.
                    @else
                        O CNPJ não pode ser alterado por usuários da empresa.
                    @endif
                </p>
            </div>
            <div>
                <label for="name" class="{{ $labelClasses }}">Razão Social *</label>
                <input id="name" name="name" value="{{ old('name', $company?->name) }}" required maxlength="255"
                       class="{{ $inputClasses }}">
                @error('name') <p class="mt-1 text-xs font-bold text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="name_fantasy" class="{{ $labelClasses }}">Nome Fantasia *</label>
                <input id="name_fantasy" name="name_fantasy" value="{{ old('name_fantasy', $company?->name_fantasy) }}" required maxlength="255"
                       class="{{ $inputClasses }}">
                @error('name_fantasy') <p class="mt-1 text-xs font-bold text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="email" class="{{ $labelClasses }}">E-mail</label>
                <input id="email" type="email" name="email" value="{{ old('email', $company?->email) }}" maxlength="255"
                       class="{{ $inputClasses }}">
                @error('email') <p class="mt-1 text-xs font-bold text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="phone" class="{{ $labelClasses }}">Telefone</label>
                <input id="phone" name="phone" value="{{ old('phone', $company?->phone) }}" maxlength="30"
                       class="{{ $inputClasses }}">
                @error('phone') <p class="mt-1 text-xs font-bold text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="website" class="{{ $labelClasses }}">Site</label>
                <input id="website" name="website" value="{{ old('website', $company?->website) }}" maxlength="255"
                       class="{{ $inputClasses }}">
                @error('website') <p class="mt-1 text-xs font-bold text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
            </div>
        </div>
    </section>

    <section class="rounded-2xl border border-l-4 border-gray-100 border-l-orange-600 bg-white p-6 shadow-sm dark:border-gray-700 dark:border-l-orange-400 dark:bg-gray-800">
        <h3 class="mb-6 flex items-center gap-2 border-b border-gray-100 pb-2 text-lg font-bold text-gray-700 dark:border-gray-700 dark:text-gray-200">
            <svg class="h-5 w-5 text-orange-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
            </svg>
            Endereço
        </h3>
        <div class="grid grid-cols-1 gap-6 md:grid-cols-3">
            <div>
                <label for="address_zip_code" class="{{ $labelClasses }}">CEP</label>
                <input id="address_zip_code" name="address[zip_code]" value="{{ old('address.zip_code', $company?->address?->zip_code) }}"
                       maxlength="9" inputmode="numeric" placeholder="00000-000" aria-describedby="supplier-cep-feedback"
                       class="{{ $inputClasses }}">
                @error('address.zip_code') <p class="mt-1 text-xs font-bold text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                <p id="supplier-cep-feedback" aria-live="polite" class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                    Digite os 8 números do CEP para buscar o endereço.
                </p>
            </div>
            <div class="md:col-span-2">
                <label for="address_street" class="{{ $labelClasses }}">Rua / Logradouro</label>
                <input id="address_street" name="address[street]" value="{{ old('address.street', $company?->address?->street) }}" maxlength="255"
                       class="{{ $inputClasses }}">
                @error('address.street') <p class="mt-1 text-xs font-bold text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="address_number" class="{{ $labelClasses }}">Número</label>
                <input id="address_number" name="address[number]" value="{{ old('address.number', $company?->address?->number) }}" maxlength="20"
                       class="{{ $inputClasses }}">
                @error('address.number') <p class="mt-1 text-xs font-bold text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="address_complement" class="{{ $labelClasses }}">Complemento</label>
                <input id="address_complement" name="address[complement]" value="{{ old('address.complement', $company?->address?->complement) }}" maxlength="255"
                       class="{{ $inputClasses }}">
                @error('address.complement') <p class="mt-1 text-xs font-bold text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="address_district" class="{{ $labelClasses }}">Bairro</label>
                <input id="address_district" name="address[district]" value="{{ old('address.district', $company?->address?->district) }}" maxlength="255"
                       class="{{ $inputClasses }}">
                @error('address.district') <p class="mt-1 text-xs font-bold text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="address_city" class="{{ $labelClasses }}">Cidade</label>
                <input id="address_city" name="address[city]" value="{{ old('address.city', $company?->address?->city) }}" maxlength="255"
                       class="{{ $inputClasses }}">
                @error('address.city') <p class="mt-1 text-xs font-bold text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="address_state" class="{{ $labelClasses }}">Estado</label>
                <input id="address_state" name="address[state]" value="{{ old('address.state', $company?->address?->state) }}" maxlength="50"
                       class="{{ $inputClasses }}">
                @error('address.state') <p class="mt-1 text-xs font-bold text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="address_country" class="{{ $labelClasses }}">País</label>
                <input id="address_country" name="address[country]" value="{{ old('address.country', $company?->address?->country ?? 'Brasil') }}" maxlength="100"
                       class="{{ $inputClasses }}">
                @error('address.country') <p class="mt-1 text-xs font-bold text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
            </div>
        </div>
    </section>

    @if ($isCreate)
        <section class="rounded-2xl border border-l-4 border-gray-100 border-l-orange-600 bg-white p-6 shadow-sm dark:border-gray-700 dark:border-l-orange-400 dark:bg-gray-800">
            <h3 class="mb-6 border-b border-gray-100 pb-2 text-lg font-bold text-gray-700 dark:border-gray-700 dark:text-gray-200">
                Primeiro administrador
            </h3>
            <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                <div>
                    <label for="admin_name" class="{{ $labelClasses }}">Nome *</label>
                    <input id="admin_name" name="admin[name]" value="{{ old('admin.name') }}" required maxlength="255"
                           class="{{ $inputClasses }}">
                    @error('admin.name') <p class="mt-1 text-xs font-bold text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="admin_email" class="{{ $labelClasses }}">E-mail de acesso *</label>
                    <input id="admin_email" type="email" name="admin[email]" value="{{ old('admin.email') }}" required maxlength="255"
                           class="{{ $inputClasses }}">
                    @error('admin.email') <p class="mt-1 text-xs font-bold text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                </div>
            </div>
        </section>
    @elseif ($isSuperAdmin)
        <section class="rounded-2xl border border-l-4 border-gray-100 border-l-orange-600 bg-white p-6 shadow-sm dark:border-gray-700 dark:border-l-orange-400 dark:bg-gray-800">
            <h3 class="mb-4 text-lg font-bold text-gray-700 dark:text-gray-200">Acesso à empresa</h3>
            <p class="text-sm text-gray-600 dark:text-gray-300">
                Status atual:
                <span class="font-bold {{ $company->active ? 'text-green-700 dark:text-green-400' : 'text-red-700 dark:text-red-400' }}">
                    {{ $company->active ? 'Ativa' : 'Bloqueada' }}
                </span>
            </p>
            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                O bloqueio e a reativação são realizados pela listagem ou pelos detalhes da empresa.
            </p>
        </section>
    @endif
</form>
