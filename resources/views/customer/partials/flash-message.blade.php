@if(session('success'))
    <div x-data="{ show: true }"
         x-show="show"
         x-init="setTimeout(() => show = false, 3000)"
         x-transition:leave="transition ease-in duration-1000"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="bg-green-100 border-l-4 border-green-500 text-green-700 dark:bg-green-900/30 dark:border-green-400 dark:text-green-400 p-4 shadow-sm flex justify-between items-center rounded-r-xl"
         role="alert">
        <div>
            <p class="font-bold">Sucesso</p>
            <p class="text-sm">{{ session('success') }}</p>
        </div>
        <button type="button"
                @click="show = false"
                aria-label="Fechar notificação"
                class="ml-4 text-xl font-bold leading-none text-green-700 hover:text-green-900 dark:text-green-400 dark:hover:text-green-200">
            &times;
        </button>
    </div>
@endif
