@if($service_order->status === 'open')
    <form method="POST" action="{{ route('service-orders.advance-status', $service_order) }}" class="m-0 p-0">
        @csrf
        @method('PATCH')
        <button type="submit"
                class="w-full rounded-lg px-2 py-2 text-xs font-bold text-orange-700 hover:bg-orange-50 dark:text-orange-400 dark:hover:bg-gray-700"
                title="Avançar para Em andamento">
            Iniciar
        </button>
    </form>
@elseif($service_order->status === 'in_progress')
    <button type="button"
            data-open-completion
            data-order-id="{{ $service_order->id }}"
            data-action="{{ route('service-orders.advance-status', $service_order) }}"
            data-entry-at="{{ \Carbon\Carbon::parse($service_order->entry_date.' '.($service_order->entry_time ?: '00:00'))->format('Y-m-d\TH:i') }}"
            data-total="{{ number_format((float) $service_order->total, 2, '.', '') }}"
            class="rounded-lg px-2 py-2 text-xs font-bold text-green-700 hover:bg-green-50 dark:text-green-400 dark:hover:bg-gray-700">
        Concluir
    </button>
@endif
