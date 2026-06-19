<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Transaction extends Model
{
    protected $fillable = ['user_id', 'name', 'description', 'amount', 'type', 'category', 'order_id', 'status', 'provider_ref', 'customer_no', 'callback_url', 'icon', 'note', 'payment_source'];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
