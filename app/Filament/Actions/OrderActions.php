<?php

namespace App\Filament\Actions;

use App\Actions\CancelOrder;
use App\Actions\FulfilOrder;
use App\Models\Order;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class OrderActions
{
    public static function fulfil(): Action
    {
        return Action::make('fulfil')->label('Mark fulfilled')->authorize('fulfil')->visible(fn (Order $record) => $record->status === 'placed')->requiresConfirmation()->modalSubmitActionLabel('Mark fulfilled')->modalDescription('Mark this simulated order as fulfilled. Stock was already deducted at checkout.')
            ->action(function (Order $record): void {
                try {
                    app(FulfilOrder::class)->execute(auth()->user(), $record);
                    $record->refresh();
                } catch (ValidationException $error) {
                    Notification::make()->title('Order could not be fulfilled')->body(collect($error->errors())->flatten()->first())->danger()->send();
                    throw $error;
                }
                Notification::make()->title('Order fulfilled')->success()->send();
            });
    }

    public static function cancel(): Action
    {
        return Action::make('cancelOrder')->label('Cancel order')->color('danger')->authorize('cancel')->visible(fn (Order $record) => $record->status === 'placed')->requiresConfirmation()->modalSubmitActionLabel('Cancel order')->modalDescription('Cancel this order and restore its inventory once. This cannot be undone.')
            ->action(function (Order $record): void {
                Gate::authorize('cancel', $record);
                try {
                    app(CancelOrder::class)->execute($record, auth()->user());
                    $record->refresh();
                } catch (ValidationException $error) {
                    Notification::make()->title('Order could not be cancelled')->body(collect($error->errors())->flatten()->first())->danger()->send();
                    throw $error;
                }
                Notification::make()->title('Order cancelled; stock restored')->success()->send();
            });
    }
}
