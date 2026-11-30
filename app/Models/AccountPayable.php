<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AccountPayable extends Model
{
    use HasFactory;

    protected $table = 'accounts_payable';

    protected $fillable = [
        'company_id',
        'supplier_id',
        'created_by',
        'category',
        'document_number',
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

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function installments(): HasMany
    {
        return $this->hasMany(PayableInstallment::class)->orderBy('number');
    }

    public function categoryLabel(): string
    {
        return match ($this->category) {
            'parts' => 'Peças',
            'utilities' => 'Contas de consumo',
            'rent' => 'Aluguel',
            'payroll' => 'Folha de pagamento',
            'taxes' => 'Impostos',
            'other' => 'Outros',
            default => ucfirst(str_replace('_', ' ', $this->category)),
        };
    }

    public function refreshStatus(): void
    {
        if ($this->status === 'canceled') {
            return;
        }

        $installments = $this->installments()->get(['status', 'paid_amount']);

        $status = 'pending';
        if ($installments->isNotEmpty() && $installments->every(fn ($installment) => $installment->status === 'paid')) {
            $status = 'paid';
        } elseif ($installments->contains(fn ($installment) => (float) $installment->paid_amount > 0)) {
            $status = 'partially_paid';
        }

        $this->update(['status' => $status]);
    }
}
