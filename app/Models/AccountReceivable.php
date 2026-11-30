<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AccountReceivable extends Model
{
    protected $table = 'accounts_receivable';

    protected $fillable = [
        'company_id',
        'customer_id',
        'service_order_id',
        'description',
        'issue_date',
        'total',
        'status',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'issue_date' => 'date',
            'total' => 'decimal:2',
        ];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function serviceOrder(): BelongsTo
    {
        return $this->belongsTo(ServiceOrder::class);
    }

    public function installments(): HasMany
    {
        return $this->hasMany(ReceivableInstallment::class)->orderBy('number');
    }

    public function refreshStatus(): void
    {
        $installments = $this->installments()->get([
            'amount',
            'interest',
            'fine',
            'discount',
            'received_amount',
        ]);
        $totalDueCents = $installments->sum(fn (ReceivableInstallment $installment) => max(
            0,
            (int) round((float) $installment->amount * 100)
                + (int) round((float) $installment->interest * 100)
                + (int) round((float) $installment->fine * 100)
                - (int) round((float) $installment->discount * 100),
        ));
        $totalReceivedCents = $installments->sum(fn (ReceivableInstallment $installment) => (int) round((float) $installment->received_amount * 100));

        $status = 'pending';
        if ($totalDueCents <= $totalReceivedCents) {
            $status = 'paid';
        } elseif ($totalReceivedCents > 0) {
            $status = 'partially_paid';
        }

        $this->update(['status' => $status]);
    }
}
