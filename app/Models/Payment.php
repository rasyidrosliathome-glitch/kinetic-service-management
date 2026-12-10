<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Payment extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'paid_at' => 'datetime',
        ];
    }

    public function jobCard(): BelongsTo
    {
        return $this->belongsTo(JobCard::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(PaymentItem::class);
    }

    public function getMethodLabelAttribute(): string
    {
        return match ($this->method) {
            'cash' => 'Cash',
            'card' => ucfirst($this->channel ?? 'Card').' card',
            'online' => 'Bank transfer - '.match ($this->channel) {
                'maybank2u' => 'Maybank2u',
                'rhb' => 'RHB',
                'cimb_clicks' => 'CIMB Clicks',
                'bank_islam' => 'Bank Islam',
                'public_bank' => 'Public Bank',
                'hong_leong' => 'Hong Leong Connect',
                'ambank' => 'AmOnline',
                'bank_rakyat' => 'iRakyat',
                default => 'Online banking',
            },
            default => ucfirst($this->method),
        };
    }
}
