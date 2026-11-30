<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReceivableInstallment extends Model
{
    protected $fillable = [
        'account_receivable_id',
        'number',
        'due_date',
        'amount',
        'interest',
        'fine',
        'discount',
        'received_amount',
        'status',
        'payment_method',
        'paid_at',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'due_date' => 'date',
            'paid_at' => 'datetime',
            'amount' => 'decimal:2',
            'interest' => 'decimal:2',
            'fine' => 'decimal:2',
            'discount' => 'decimal:2',
            'received_amount' => 'decimal:2',
        ];
    }

    public function accountReceivable(): BelongsTo
    {
        return $this->belongsTo(AccountReceivable::class);
    }
}
