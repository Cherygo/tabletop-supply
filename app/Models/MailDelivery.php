<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['key', 'kind', 'order_id', 'restock_subscription_id', 'subscription_cycle', 'status', 'attempts', 'attempted_at', 'sent_at', 'last_error'])]
class MailDelivery extends Model
{
    protected $attributes = ['status' => 'pending', 'attempts' => 0];

    protected function casts(): array
    {
        return ['attempted_at' => 'datetime', 'sent_at' => 'datetime', 'attempts' => 'integer'];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function subscription(): BelongsTo
    {
        return $this->belongsTo(RestockSubscription::class, 'restock_subscription_id');
    }
}
