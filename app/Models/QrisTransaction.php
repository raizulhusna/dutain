<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class QrisTransaction extends Model
{
    protected $fillable = [
        'merchant_user_id', 'payer_user_id', 'payer_name',
        'amount', 'status', 'reference_id', 'onixpayz_id',
        'qris_string', 'expires_at', 'paid_at', 'note',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'expires_at' => 'datetime',
            'paid_at' => 'datetime',
        ];
    }

    public function merchant()
    {
        return $this->belongsTo(User::class, 'merchant_user_id');
    }

    public function payer()
    {
        return $this->belongsTo(User::class, 'payer_user_id');
    }
}
