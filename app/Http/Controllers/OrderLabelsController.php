<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Filament\Facades\Filament;
use Illuminate\Http\Request;

class OrderLabelsController extends Controller
{
    public function __invoke(Request $request)
    {
        $user = $request->user();
        abort_unless($user && $user->canAccessPanel(Filament::getPanel('admin')), 403);

        $ids = array_slice(array_filter(array_map('intval', explode(',', (string) $request->query('ids')))), 0, 500);
        abort_if(empty($ids), 404);

        $orders = Order::query()->with('items.bookEdition')->whereIn('id', $ids)->orderBy('id')->get();

        return response()
            ->view('admin.order-labels', ['orders' => $orders])
            ->header('Cache-Control', 'no-store, private');
    }
}
