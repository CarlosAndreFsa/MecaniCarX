<?php

namespace App\Models;

use App\Models\Traits\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class ServiceOrder extends Model
{
    protected $fillable = [
        'company_id',
        'customer_id',
        'vehicle_id',
        'mechanic_id',
        'number',
        'title',
        'technical_description',
        'customer_description',
        'parts_request',
        'labor_cost',
        'parts_cost',
        'total',
        'status',
        'entry_date',
        'entry_time',
        'delivery_date',
        'delivery_time',
    ];

    protected static function booted()
    {
        static::creating(function ($serviceOrder) {
            if (auth()->check()) {
                $serviceOrder->company_id = auth()->user()->company_id;
            }
        });
    }

    public function customer() : BelongsTo
    {
        return $this->belongsTo(Customer::class);
        
    }

    public function company() : BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function vehicle() : BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function mechanic(): BelongsTo
    {
        return $this->belongsTo(User::class, 'mechanic_id');
    }

    public function statusHistories(): HasMany
    {
        return $this->hasMany(ServiceOrderStatusHistory::class)
            ->orderBy('changed_at')
            ->orderBy('id');
    }

    public function accountReceivable(): HasOne
    {
        return $this->hasOne(AccountReceivable::class);
    }

}
