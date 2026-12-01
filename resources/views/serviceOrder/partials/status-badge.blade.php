@php
    $statusStyles = [
        'open' => 'bg-gray-100 text-gray-700 dark:bg-gray-700 dark:text-gray-300',
        'in_progress' => 'bg-yellow-100 text-yellow-700 dark:bg-yellow-900/40 dark:text-yellow-400',
        'completed' => 'bg-green-100 text-green-700 dark:bg-green-900/40 dark:text-green-400',
        'canceled' => 'bg-red-100 text-red-700 dark:bg-red-900/40 dark:text-red-400',
    ];
    $statusLabels = [
        'open' => 'Aberta',
        'in_progress' => 'Em andamento',
        'completed' => 'Concluída',
        'canceled' => 'Cancelada',
    ];
@endphp
<span class="shrink-0 rounded-full px-3 py-1 text-xs font-black uppercase tracking-tighter {{ $statusStyles[$status] ?? 'bg-gray-100 text-gray-700 dark:bg-gray-700 dark:text-gray-300' }}">
    {{ $statusLabels[$status] ?? $status }}
</span>
