<x-app-layout>
    <x-slot name="header">
        <div class="px-4 md:px-8">
            <h2 class="text-2xl font-bold tracking-tight text-gray-800 dark:text-white">
                Bloquear empresa <span class="text-orange-600">{{ $company->name }}</span>
            </h2>
            <p class="text-sm font-medium italic text-gray-500 dark:text-gray-400">Informe o motivo que será registrado e enviado por e-mail aos administradores.</p>
        </div>
    </x-slot>

    <div class="mx-auto w-full max-w-4xl px-4 pb-8 pt-4 md:px-8">
        <div class="sticky top-0 z-30 -mx-4 mb-4 border-b border-gray-200 bg-gray-50/95 px-4 py-3 backdrop-blur dark:border-gray-700 dark:bg-slate-950/95 md:-mx-8 md:px-8">
            <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                <a href="{{ route('companies.show', $company) }}"
                   class="w-full rounded-xl border border-gray-200 bg-white px-5 py-2 text-center text-sm font-semibold text-gray-700 shadow-sm transition hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-gray-700 sm:w-auto">
                    Cancelar
                </a>
                <button type="submit" form="company-block-form"
                        class="w-full rounded-xl bg-red-600 px-5 py-2 text-sm font-bold text-white shadow-sm transition hover:bg-red-700 sm:w-auto">
                    Bloquear e notificar
                </button>
            </div>
        </div>

        @if ($errors->any())
            <div class="mb-5 rounded-r-xl border-l-4 border-red-500 bg-red-100 p-4 text-sm text-red-700 dark:bg-red-900/30 dark:text-red-300">
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        <section class="mb-5 rounded-2xl border border-red-200 bg-red-50 p-5 text-sm text-red-900 dark:border-red-900/50 dark:bg-red-900/20 dark:text-red-200">
            <p class="font-bold">O bloqueio impede o acesso de todos os usuários desta empresa.</p>
            <p class="mt-1">O motivo será armazenado no cadastro e enviado por e-mail aos administradores.</p>
        </section>

        <form id="company-block-form" method="POST" action="{{ route('companies.block.submit', $company) }}">
            @csrf
            @method('PATCH')
            <section class="rounded-2xl border border-l-4 border-gray-100 border-l-red-500 bg-white p-6 shadow-sm dark:border-gray-700 dark:border-l-red-400 dark:bg-gray-800">
                <label for="reason" class="mb-2 block text-sm font-bold text-gray-700 dark:text-gray-300">Motivo do bloqueio *</label>
                <textarea id="reason" name="reason" rows="6" required maxlength="2000"
                          aria-describedby="reason-help"
                          class="w-full rounded-xl border-gray-200 bg-gray-50 text-sm text-gray-700 shadow-sm focus:border-orange-500 focus:ring-orange-500 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200">{{ old('reason') }}</textarea>
                <p id="reason-help" class="mt-2 text-xs text-gray-500 dark:text-gray-400">Máximo de 2.000 caracteres. O administrador receberá este texto no e-mail de notificação.</p>
                @error('reason') <p class="mt-2 text-xs font-bold text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
            </section>
        </form>
    </div>
</x-app-layout>
