@php($supplier = $supplier ?? null)

@if($errors->any())
    <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 rounded-r-xl">
        @foreach($errors->all() as $error)
            <p>{{ $error }}</p>
        @endforeach
    </div>
@endif

<form method="POST"
      action="{{ $supplier ? route('suppliers.update', $supplier) : route('suppliers.store') }}"
      class="space-y-6">
    @csrf
    @if($supplier)
        @method('PUT')
    @endif

    <section class="bg-white dark:bg-gray-800 border border-gray-100 dark:border-gray-700 rounded-2xl p-6 space-y-5">
        <h3 class="text-lg font-bold border-b border-gray-100 dark:border-gray-700 pb-3">Dados cadastrais</h3>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
            <div>
                <label for="name" class="block text-sm font-bold mb-2">Razão social / Nome *</label>
                <input id="name" name="name" value="{{ old('name', $supplier?->name) }}" required maxlength="255"
                       class="w-full rounded-xl border-gray-200 dark:border-gray-700 dark:bg-gray-900">
                @error('name') <p class="text-red-600 text-xs mt-1">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="name_fantasy" class="block text-sm font-bold mb-2">Nome fantasia</label>
                <input id="name_fantasy" name="name_fantasy" value="{{ old('name_fantasy', $supplier?->name_fantasy) }}" maxlength="255"
                       class="w-full rounded-xl border-gray-200 dark:border-gray-700 dark:bg-gray-900">
                @error('name_fantasy') <p class="text-red-600 text-xs mt-1">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="cpf_cnpj" class="block text-sm font-bold mb-2">CPF / CNPJ</label>
                <input id="cpf_cnpj" name="cpf_cnpj" value="{{ old('cpf_cnpj', $supplier?->cpf_cnpj) }}" maxlength="20"
                       class="w-full rounded-xl border-gray-200 dark:border-gray-700 dark:bg-gray-900">
                @error('cpf_cnpj') <p class="text-red-600 text-xs mt-1">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="email" class="block text-sm font-bold mb-2">E-mail</label>
                <input id="email" type="email" name="email" value="{{ old('email', $supplier?->email) }}" maxlength="255"
                       class="w-full rounded-xl border-gray-200 dark:border-gray-700 dark:bg-gray-900">
                @error('email') <p class="text-red-600 text-xs mt-1">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="phone" class="block text-sm font-bold mb-2">Telefone</label>
                <input id="phone" name="phone" value="{{ old('phone', $supplier?->phone) }}" maxlength="30"
                       class="w-full rounded-xl border-gray-200 dark:border-gray-700 dark:bg-gray-900">
                @error('phone') <p class="text-red-600 text-xs mt-1">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="website" class="block text-sm font-bold mb-2">Site</label>
                <input id="website" name="website" value="{{ old('website', $supplier?->website) }}" maxlength="255"
                       class="w-full rounded-xl border-gray-200 dark:border-gray-700 dark:bg-gray-900">
                @error('website') <p class="text-red-600 text-xs mt-1">{{ $message }}</p> @enderror
            </div>
        </div>
    </section>

    <section class="bg-white dark:bg-gray-800 border border-gray-100 dark:border-gray-700 rounded-2xl p-6 space-y-5">
        <h3 class="text-lg font-bold border-b border-gray-100 dark:border-gray-700 pb-3">Endereço</h3>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
            <div class="md:col-span-2">
                <label for="address_street" class="block text-sm font-bold mb-2">Logradouro</label>
                <input id="address_street" name="address[street]" value="{{ old('address.street', $supplier?->address?->street) }}" maxlength="255"
                       class="w-full rounded-xl border-gray-200 dark:border-gray-700 dark:bg-gray-900">
                @error('address.street') <p class="text-red-600 text-xs mt-1">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="address_number" class="block text-sm font-bold mb-2">Número</label>
                <input id="address_number" name="address[number]" value="{{ old('address.number', $supplier?->address?->number) }}" maxlength="20"
                       class="w-full rounded-xl border-gray-200 dark:border-gray-700 dark:bg-gray-900">
                @error('address.number') <p class="text-red-600 text-xs mt-1">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="address_complement" class="block text-sm font-bold mb-2">Complemento</label>
                <input id="address_complement" name="address[complement]" value="{{ old('address.complement', $supplier?->address?->complement) }}" maxlength="255"
                       class="w-full rounded-xl border-gray-200 dark:border-gray-700 dark:bg-gray-900">
                @error('address.complement') <p class="text-red-600 text-xs mt-1">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="address_district" class="block text-sm font-bold mb-2">Bairro</label>
                <input id="address_district" name="address[district]" value="{{ old('address.district', $supplier?->address?->district) }}" maxlength="255"
                       class="w-full rounded-xl border-gray-200 dark:border-gray-700 dark:bg-gray-900">
                @error('address.district') <p class="text-red-600 text-xs mt-1">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="address_city" class="block text-sm font-bold mb-2">Cidade</label>
                <input id="address_city" name="address[city]" value="{{ old('address.city', $supplier?->address?->city) }}" maxlength="255"
                       class="w-full rounded-xl border-gray-200 dark:border-gray-700 dark:bg-gray-900">
                @error('address.city') <p class="text-red-600 text-xs mt-1">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="address_state" class="block text-sm font-bold mb-2">Estado</label>
                <input id="address_state" name="address[state]" value="{{ old('address.state', $supplier?->address?->state) }}" maxlength="50"
                       class="w-full rounded-xl border-gray-200 dark:border-gray-700 dark:bg-gray-900">
                @error('address.state') <p class="text-red-600 text-xs mt-1">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="address_zip_code" class="block text-sm font-bold mb-2">CEP</label>
                <input id="address_zip_code" name="address[zip_code]" value="{{ old('address.zip_code', $supplier?->address?->zip_code) }}" maxlength="20"
                       class="w-full rounded-xl border-gray-200 dark:border-gray-700 dark:bg-gray-900">
                @error('address.zip_code') <p class="text-red-600 text-xs mt-1">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="address_country" class="block text-sm font-bold mb-2">País</label>
                <input id="address_country" name="address[country]" value="{{ old('address.country', $supplier?->address?->country ?? 'Brasil') }}" maxlength="100"
                       class="w-full rounded-xl border-gray-200 dark:border-gray-700 dark:bg-gray-900">
                @error('address.country') <p class="text-red-600 text-xs mt-1">{{ $message }}</p> @enderror
            </div>
        </div>
    </section>

    <div class="flex justify-end gap-3">
        <a href="{{ $supplier ? route('suppliers.show', $supplier) : route('suppliers.index') }}"
           class="px-5 py-2 border rounded-xl font-bold">Cancelar</a>
        <button class="px-5 py-2 bg-orange-600 text-white rounded-xl font-bold">
            {{ $supplier ? 'Salvar alterações' : 'Cadastrar fornecedor' }}
        </button>
    </div>
</form>
