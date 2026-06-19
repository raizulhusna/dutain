<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Topup extends Model
{
    protected $fillable = ['user_id', 'amount', 'type', 'payment_method', 'bank_name', 'phone_number', 'status', 'onixpayz_id', 'reference_id', 'qris_string', 'va_number', 'payment_url', 'expires_at'];

    protected function casts(): array
    {
        return [
            'amount'     => 'decimal:2',
            'expires_at' => 'datetime',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
