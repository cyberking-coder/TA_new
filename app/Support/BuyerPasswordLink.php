<?php

namespace App\Support;

use App\Mail\OrderReceiptMail;
use App\Models\Buyer;
use App\Models\BuyerPasswordReset;
use App\Models\Order;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

// Study Material sign-in passwords are stored hashed (unreadable). To help a buyer who
// forgot theirs, send a fresh "set a new password" link — same as /study/forgot does.
class BuyerPasswordLink
{
    public static function send(Buyer $buyer): bool
    {
        if (blank($buyer->email)) {
            return false;
        }

        BuyerPasswordReset::query()->where('buyer_id', $buyer->id)->whereNull('used_at')
            ->update(['expires_at' => now()->subMinute()]);

        $raw = Str::random(48);
        BuyerPasswordReset::create([
            'buyer_id' => $buyer->id,
            'token_hash' => hash('sha256', $raw),
            'expires_at' => now()->addHours(48),
        ]);

        $order = Order::firstWhere('order_ref', $buyer->order_ref)
            ?? new Order(['order_ref' => (string) $buyer->order_ref, 'total_paise' => 0, 'paid_at' => now()]);

        try {
            Mail::to($buyer->email)->queue(new OrderReceiptMail($order, url('/study/reset/'.$raw)));
        } catch (\Throwable $e) {
            report($e);

            return false;
        }

        return true;
    }
}
