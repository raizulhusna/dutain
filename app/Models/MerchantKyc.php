<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MerchantKyc extends Model
{
    protected $table = "merchant_kyc";

    protected $fillable = [
        "user_id",
        "store_name",
        "owner_name",
        "phone",
        "account_number",
        "bank_name",
        "address",
        "ktp_photo",
        "selfie_photo",
        "business_type",
        "status",
        "kredit_limit",
        "rejected_reason",
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isPending(): bool
    {
        return $this->status === "pending";
    }

    public function isApproved(): bool
    {
        return $this->status === "approved";
    }

    public function isRejected(): bool
    {
        return $this->status === "rejected";
    }
}
