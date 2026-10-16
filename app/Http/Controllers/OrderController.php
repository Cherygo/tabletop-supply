<?php

namespace App\Http\Controllers;

use App\Actions\CancelOrder;
use App\Models\Order;
use App\Support\OrderData;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class OrderController extends Controller
{
    public function index(Request $request): Response
    {
        return Inertia::render('orders/Index', ['orders' => Order::where('user_id', $request->user()->id)->latest('id')->paginate(10)->through(fn (Order $order): array => OrderData::summary($order))]);
    }

    public function show(Order $order): Response
    {
        Gate::authorize('view', $order);

        return Inertia::render('orders/Show', ['order' => OrderData::detail($order->load('items'))]);
    }

    public function cancel(Order $order, CancelOrder $cancel): RedirectResponse
    {
        Gate::authorize('cancel', $order);
        $cancel->execute($order);

        return to_route('orders.show', $order)->with('status', 'Demo order cancelled. Stock has been restored.');
    }
}
