<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WalletTransaction extends Model
{
    protected $fillable = ['wallet_id', 'kind', 'type', 'payment_transaction_id', 'amount', 'reason', 'created_by'];

    public function wallet()
    {
        return $this->belongsTo(Wallet::class);
    }
}
