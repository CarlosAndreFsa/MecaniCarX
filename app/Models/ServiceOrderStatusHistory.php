<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ServiceOrderStatusHistory extends Model
{
    protected $fillable = [
        'service_order_id',
        'from_status',
        'to_status',
        'changed_by',
        'changed_at',
        'vehicle_exit_at',
        'is_baseline',
    ];

    protected function casts(): array
    {
        return [
            'changed_at' => 'datetime',
            'vehicle_exit_at' => 'datetime',
            'is_baseline' => 'boolean',
        ];
    }

    public function serviceOrder(): BelongsTo
    {
        return $this->belongsTo(ServiceOrder::class);
    }

    public function changedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
