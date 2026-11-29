<?php

use App\Livewire\Actions\Logout;
use Livewire\Volt\Component;

new class extends Component
{
    /**
     * Log the current user out of the application.
     */
    public function logout(Logout $logout): void
    {
        $logout();

        $this->redirect('/', navigate: true);
    }
}; ?>

<nav class="flex min-w-0 items-center" aria-label="Conta do usuário">
    <x-dropdown align="right" width="48">
        <x-slot name="trigger">
            <button type="button"
                    class="inline-flex max-w-full items-center gap-1 rounded-xl px-2 py-2 text-sm font-medium text-gray-600 transition hover:bg-gray-100 hover:text-gray-900 focus:outline-none focus:ring-2 focus:ring-orange-500 dark:text-gray-300 dark:hover:bg-gray-700 dark:hover:text-white sm:gap-2 sm:px-3">
                <span class="max-w-[7rem] truncate text-left sm:max-w-[12rem]"
                      x-data="{{ json_encode(['name' => auth()->user()->name]) }}"
                      x-text="name"
                      x-on:profile-updated.window="name = $event.detail.name">{{ auth()->user()->name }}</span>
                <svg class="h-4 w-4 shrink-0 fill-current" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" aria-hidden="true">
                    <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                </svg>
            </button>
        </x-slot>

        <x-slot name="content">
            <x-dropdown-link :href="route('profile')" wire:navigate>
                Meu perfil
            </x-dropdown-link>

            <button wire:click="logout" class="w-full text-start">
                <x-dropdown-link>
                    Sair
                </x-dropdown-link>
            </button>
        </x-slot>
    </x-dropdown>
</nav>
