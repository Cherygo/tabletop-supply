<?php

namespace App\Console\Commands;

use App\Jobs\ProcessProductImage;
use App\Jobs\SendStoreEmail;
use App\Models\MailDelivery;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Services\StoreMail;
use Illuminate\Console\Command;

class DispatchBackgroundWork extends Command
{
    protected $signature = 'background:dispatch';

    protected $description = 'Recover pending mail/images and find eligible one-time restock notifications';

    public function handle(StoreMail $mail): int
    {
        ProductImage::where('disk', 'public')->whereNull('source_path')->chunkById(100, function ($images): void {
            foreach ($images as $image) {
                $image->update(['source_path' => $image->path]);
            }
        });
        MailDelivery::where('status', 'sending')->where('attempted_at', '<', now()->subMinutes(5))->update(['status' => 'uncertain', 'last_error' => 'The sending worker stopped before recording completion. Review the mail provider before retrying.']);
        ProductVariant::where('is_active', true)->where('stock_quantity', '>', 0)->whereHas('product', fn ($query) => $query->where('is_published', true))->whereIn('id', fn ($query) => $query->select('product_variant_id')->from('restock_subscriptions')->whereNull('cancelled_at')->whereNull('notified_at'))->with('product')->chunkById(100, function ($variants) use ($mail): void {
            foreach ($variants as $variant) {
                $mail->restocked($variant);
            }
        });
        MailDelivery::where('status', 'pending')->chunkById(100, function ($deliveries): void {
            foreach ($deliveries as $delivery) {
                SendStoreEmail::dispatch($delivery->id)->afterCommit();
            }
        });
        ProductImage::whereNotNull('processing_version')->where(function ($query): void {
            $query->where('processing_status', 'pending')->orWhere(fn ($query) => $query->where('processing_status', 'processing')->where('updated_at', '<', now()->subMinutes(5)));
        })->chunkById(100, function ($images): void {
            foreach ($images as $image) {
                ProcessProductImage::dispatch($image->id, $image->processing_version)->afterCommit();
            }
        });
        $this->info('Pending work dispatched. Sent mail and completed images are skipped; failed/uncertain work requires review.');

        return self::SUCCESS;
    }
}
