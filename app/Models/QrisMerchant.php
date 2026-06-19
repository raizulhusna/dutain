<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class QrisMerchant extends Model
{
    protected $fillable = [
        'user_id', 'business_name', 'business_type',
        'photo_product', 'photo_place', 'status', 'reject_reason',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
