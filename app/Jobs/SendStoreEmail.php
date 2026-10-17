<?php

namespace App\Jobs;

use App\Mail\BackInStock;
use App\Mail\OrderConfirmation;
use App\Models\MailDelivery;
use App\Models\ProductVariant;
use App\Models\RestockSubscription;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Throwable;

class SendStoreEmail implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $timeout = 60;

    public function __construct(public int $deliveryId)
    {
        $this->afterCommit();
    }

    public function backoff(): array
    {
        return [10, 60, 180];
    }

    public function handle(): void
    {
        $message = DB::transaction(function (): ?array {
            $source = MailDelivery::find($this->deliveryId);
            if (! $source) {
                return null;
            }
            $subscription = null;
            $variant = null;
            if ($source->kind === 'restock') {
                $variantId = $source->subscription?->product_variant_id;
                $variant = ProductVariant::whereKey($variantId)->lockForUpdate()->first();
                $subscription = RestockSubscription::whereKey($source->restock_subscription_id)->lockForUpdate()->first();
            }
            $delivery = MailDelivery::whereKey($this->deliveryId)->lockForUpdate()->firstOrFail();
            if (! in_array($delivery->status, ['pending', 'failed'])) {
                return null;
            }
            if ($delivery->kind === 'order') {
                $order = $delivery->order()->with('items')->firstOrFail();
                $mail = new OrderConfirmation($order, $delivery->id);
                $recipient = $order->contact_email;
            } else {
                if (! $subscription || ! $subscription->isActive() || $subscription->cycle !== $delivery->subscription_cycle || ! $variant?->is_active || $variant->stock_quantity < 1 || ! $variant->product->is_published) {
                    $delivery->update(['status' => 'cancelled']);

                    return null;
                }
                $mail = new BackInStock($subscription, $delivery->id);
                $recipient = $subscription->user->email;
            }
            // Rendering errors are safe to retry: no transport has been called yet.
            (clone $mail)->render();
            $delivery->update(['status' => 'sending', 'attempted_at' => now(), 'attempts' => $delivery->attempts + 1, 'last_error' => null]);

            return [$mail, $recipient, $delivery->subscription_cycle];
        }, 3);
        if (! $message) {
            return;
        }
        try {
            Mail::to($message[1])->send($message[0]);
            DB::transaction(function () use ($message): void {
                $delivery = MailDelivery::whereKey($this->deliveryId)->lockForUpdate()->firstOrFail();
                $delivery->update(['status' => 'sent', 'sent_at' => now(), 'last_error' => null]);
                if ($delivery->kind === 'restock') {
                    RestockSubscription::whereKey($delivery->restock_subscription_id)->where('cycle', $message[2])->whereNull('cancelled_at')->update(['notified_at' => now()]);
                }
            });
        } catch (Throwable $error) {
            // SMTP/SES may have accepted the message before a timeout. Do not
            // automatically send it again; an administrator must review it.
            MailDelivery::whereKey($this->deliveryId)->where('status', 'sending')->update(['status' => 'uncertain', 'last_error' => 'Delivery was interrupted after sending began. Review the mail provider before retrying; a retry may duplicate the message.']);
            report($error);
            $this->fail($error);
        }
    }

    public function failed(?Throwable $error): void
    {
        MailDelivery::whereKey($this->deliveryId)->where('status', 'pending')->update(['status' => 'failed', 'last_error' => 'Email preparation failed. Check the failed job before retrying.']);
    }
}
