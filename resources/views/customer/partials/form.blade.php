@php
    $customer = $customer ?? null;
    $labelClasses = 'block text-sm font-bold text-gray-700 dark:text-gray-300 mb-2';
    $inputClasses = 'w-full bg-gray-50 dark:bg-gray-900 border-gray-200 dark:border-gray-700 rounded-xl focus:ring-orange-500 focus:border-orange-500 text-gray-700 dark:text-gray-200 shadow-sm text-sm';
@endphp

@if($errors->any())
    <div class="mb-6 rounded-xl border-l-4 border-red-500 bg-red-50 p-4 text-red-700 dark:border-red-400 dark:bg-red-900/20 dark:text-red-300" role="alert">
        <p class="font-bold">Não foi possível salvar os dados do cliente.</p>
        <p class="mt-1 text-sm">Revise as informações abaixo e tente novamente:</p>
        <ul class="mt-2 list-inside list-disc space-y-1 text-sm">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<form id="main-form" method="POST"
      action="{{ $customer ? route('customer.update', $customer) : route('customer.store') }}"
      class="space-y-6">
    @csrf
    @if($customer)
        @method('PUT')
    @elseif(request()->boolean('return_to_service_order'))
        <input type="hidden" name="return_to_service_order" value="1">
    @endif

    <section class="bg-white dark:bg-gray-800 border border-l-4 border-gray-100 dark:border-gray-700 border-l-green-500 dark:border-l-green-400 rounded-2xl shadow-sm p-6">
        <h3 class="text-lg font-bold text-gray-700 dark:text-gray-200 mb-6 border-b border-gray-100 dark:border-gray-700 pb-2 flex items-center gap-2">
            <svg class="w-5 h-5 text-orange-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
            </svg>
            Informações Gerais
        </h3>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div>
                <label for="cpf_cnpj" class="{{ $labelClasses }}">CPF / CNPJ</label>
                <input id="cpf_cnpj" name="cpf_cnpj" value="{{ old('cpf_cnpj', $customer?->cpf_cnpj) }}" maxlength="18"
                       inputmode="text" autocomplete="off" placeholder="Digite o CPF ou CNPJ"
                       aria-describedby="customer-document-feedback" class="{{ $inputClasses }}">
                @error('cpf_cnpj') <p class="text-red-600 dark:text-red-400 text-xs mt-1 font-bold">{{ $message }}</p> @enderror
                <p id="customer-document-feedback" aria-live="polite" class="text-xs mt-1 text-gray-500 dark:text-gray-400">
                    Informe um CPF ou CNPJ válido. CNPJs numéricos podem preencher os dados automaticamente.
                </p>
            </div>
            <div>
                <label for="name" class="{{ $labelClasses }}">Razão Social / Nome *</label>
                <input id="name" name="name" value="{{ old('name', $customer?->name) }}" required maxlength="255"
                       class="{{ $inputClasses }}">
                @error('name') <p class="text-red-600 dark:text-red-400 text-xs mt-1 font-bold">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="name_fantasy" class="{{ $labelClasses }}">Nome Fantasia</label>
                <input id="name_fantasy" name="name_fantasy" value="{{ old('name_fantasy', $customer?->name_fantasy) }}" maxlength="255"
                       class="{{ $inputClasses }}">
                @error('name_fantasy') <p class="text-red-600 dark:text-red-400 text-xs mt-1 font-bold">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="email" class="{{ $labelClasses }}">E-mail</label>
                <input id="email" type="email" name="email" value="{{ old('email', $customer?->email) }}" maxlength="255"
                       class="{{ $inputClasses }}">
                @error('email') <p class="text-red-600 dark:text-red-400 text-xs mt-1 font-bold">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="phone" class="{{ $labelClasses }}">Telefone</label>
                <input id="phone" name="phone" value="{{ old('phone', $customer?->phone) }}" maxlength="30"
                       class="{{ $inputClasses }}">
                @error('phone') <p class="text-red-600 dark:text-red-400 text-xs mt-1 font-bold">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="website" class="{{ $labelClasses }}">Website</label>
                <input id="website" name="website" value="{{ old('website', $customer?->website) }}" maxlength="255"
                       class="{{ $inputClasses }}">
                @error('website') <p class="text-red-600 dark:text-red-400 text-xs mt-1 font-bold">{{ $message }}</p> @enderror
            </div>
        </div>
    </section>

    @if(!$customer)
        <section class="bg-white dark:bg-gray-800 border border-gray-100 dark:border-gray-700 rounded-2xl shadow-sm p-6">
            <label for="create-user" class="flex items-start gap-3 cursor-pointer">
                <input type="checkbox" id="create-user" name="create_user" value="1" @checked(old('create_user', true))
                       class="mt-1 w-5 h-5 text-orange-600 bg-gray-100 dark:bg-gray-700 border-gray-300 dark:border-gray-600 rounded focus:ring-orange-500">
                <span>
                    <span class="block text-sm font-bold text-gray-700 dark:text-gray-300">Criar usuário de acesso para este cliente</span>
                    <span class="block text-xs text-gray-500 dark:text-gray-400 mt-1">O usuário terá acesso somente aos veículos vinculados ao cliente.</span>
                </span>
            </label>
            <div id="client-user-fields" class="mt-5 hidden">
                @error('create_user') <p class="text-red-600 dark:text-red-400 text-xs mt-1 font-bold">{{ $message }}</p> @enderror
                <p class="text-xs text-gray-500 dark:text-gray-400 mt-2">Uma senha temporária será gerada e enviada para o e-mail informado. Ela também será exibida após confirmar o cadastro.</p>
            </div>
        </section>
    @endif

    <section class="bg-white dark:bg-gray-800 border border-l-4 border-gray-100 dark:border-gray-700 border-l-orange-600 dark:border-l-orange-400 rounded-2xl shadow-sm p-6">
        <h3 class="text-lg font-bold text-gray-700 dark:text-gray-200 mb-6 border-b border-gray-100 dark:border-gray-700 pb-2 flex items-center gap-2">
            <svg class="w-5 h-5 text-orange-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
            </svg>
            Endereço
        </h3>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <div>
                <label for="address_zip_code" class="{{ $labelClasses }}">CEP</label>
                <input id="address_zip_code" name="address[zip_code]" value="{{ old('address.zip_code', $customer?->address?->zip_code) }}" maxlength="9"
                       inputmode="numeric" placeholder="00000-000" aria-describedby="customer-cep-feedback"
                       class="{{ $inputClasses }}">
                @error('address.zip_code') <p class="text-red-600 dark:text-red-400 text-xs mt-1 font-bold">{{ $message }}</p> @enderror
                <p id="customer-cep-feedback" aria-live="polite" class="text-xs mt-1 text-gray-500 dark:text-gray-400">
                    Digite os 8 números do CEP para buscar o endereço.
                </p>
            </div>
            <div class="md:col-span-2">
                <label for="address_street" class="{{ $labelClasses }}">Rua / Logradouro</label>
                <input id="address_street" name="address[street]" value="{{ old('address.street', $customer?->address?->street) }}" maxlength="255"
                       class="{{ $inputClasses }}">
                @error('address.street') <p class="text-red-600 dark:text-red-400 text-xs mt-1 font-bold">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="address_number" class="{{ $labelClasses }}">Número</label>
                <input id="address_number" name="address[number]" value="{{ old('address.number', $customer?->address?->number) }}" maxlength="20"
                       class="{{ $inputClasses }}">
                @error('address.number') <p class="text-red-600 dark:text-red-400 text-xs mt-1 font-bold">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="address_complement" class="{{ $labelClasses }}">Complemento</label>
                <input id="address_complement" name="address[complement]" value="{{ old('address.complement', $customer?->address?->complement) }}" maxlength="255"
                       class="{{ $inputClasses }}">
                @error('address.complement') <p class="text-red-600 dark:text-red-400 text-xs mt-1 font-bold">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="address_district" class="{{ $labelClasses }}">Bairro</label>
                <input id="address_district" name="address[district]" value="{{ old('address.district', $customer?->address?->district) }}" maxlength="255"
                       class="{{ $inputClasses }}">
                @error('address.district') <p class="text-red-600 dark:text-red-400 text-xs mt-1 font-bold">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="address_city" class="{{ $labelClasses }}">Cidade</label>
                <input id="address_city" name="address[city]" value="{{ old('address.city', $customer?->address?->city) }}" maxlength="255"
                       class="{{ $inputClasses }}">
                @error('address.city') <p class="text-red-600 dark:text-red-400 text-xs mt-1 font-bold">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="address_state" class="{{ $labelClasses }}">Estado</label>
                <input id="address_state" name="address[state]" value="{{ old('address.state', $customer?->address?->state) }}" maxlength="50"
                       class="{{ $inputClasses }}">
                @error('address.state') <p class="text-red-600 dark:text-red-400 text-xs mt-1 font-bold">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="address_country" class="{{ $labelClasses }}">País</label>
                <input id="address_country" name="address[country]" value="{{ old('address.country', $customer?->address?->country ?? 'Brasil') }}" maxlength="100"
                       class="{{ $inputClasses }}">
                @error('address.country') <p class="text-red-600 dark:text-red-400 text-xs mt-1 font-bold">{{ $message }}</p> @enderror
            </div>
        </div>
    </section>

    @if(!$customer)
        @include('customer.partials.new-customer-vehicles')
    @endif
</form>
