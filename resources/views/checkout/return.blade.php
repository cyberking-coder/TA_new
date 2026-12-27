@extends('layouts.public', ['nav' => 'bookshop'])

@php
    $order = $attempt?->order;
    $ok = $attempt && $attempt->status === 'succeeded' && optional($order)->payment_status === 'paid';
    $pending = $attempt && in_array($attempt->status, ['pending', 'unknown'], true);
    $s = $order?->shipping_json ?? [];
    $item = $order?->items->first();
    $inr = fn ($p) => number_format(intdiv((int) $p, 100));
@endphp

@section('content')
    <div class="co-head"><h1>{{ $ok ? 'Success Page' : ($pending ? 'Confirming payment…' : 'Payment not completed') }}</h1></div>

    <section class="co-wrap co-wrap--narrow">
        @if (!$attempt)
            <div class="co-alert co-alert--err">No order found with this order number.</div>
        @elseif ($ok)
            <div class="co-alert co-alert--ok">
                Success! Your transaction is successful. Order for Territorial Army Exam book has been received. It will be delivered through {{ $s['delivery_mode'] ?? \App\Http\Controllers\CheckoutController::DELIVERY_MODE }} within 8-14 working days depending on the location being served.
                Register yourself for <a href="{{ route('study.login') }}">Study Material</a> section for current affairs.
            </div>

            @if ($mine)
                <table class="co-table">
                    <tr><th>Order number</th><td>{{ $order->order_ref }}</td><th>Total amount paid</th><td>{{ $inr($order->total_paise) }}</td></tr>
                    <tr><th>Name</th><td>{{ $order->buyer_name }}</td><th>Email</th><td>{{ $order->buyer_email }}</td></tr>
                    <tr><th>Mobile</th><td>{{ $order->buyer_mobile }}</td><th>Alternative number</th><td>{{ $s['alternate_mobile'] ?? '0' }}</td></tr>
                    <tr><th>Address</th><td>{{ $s['line1'] ?? '' }}</td><th>City</th><td>{{ $s['city'] ?? '' }}</td></tr>
                    <tr><th>State</th><td>{{ $s['state'] ?? '' }}</td><th>Pincode</th><td>{{ $s['pincode'] ?? '' }}</td></tr>
                    <tr><th>Quantity</th><td>{{ $item?->quantity ?? 1 }}</td><th>Price</th><td>{{ $inr($item?->unit_price_paise ?? $order->subtotal_paise) }}</td></tr>
                    <tr><th>Shipping</th><td>{{ $inr($order->shipping_paise) }}</td><th></th><td></td></tr>
                </table>
            @else
                <p class="co-fine">Order number: <strong>{{ $order->order_ref }}</strong></p>
            @endif
        @elseif ($pending)
            <div class="co-alert">We're waiting for the payment gateway to confirm your payment. This usually takes under a minute. Please don't pay again; refreshing this page is safe.</div>
        @else
            <div class="co-alert co-alert--err">Your payment was not completed and no money was taken.</div>
            <p class="co-actions" style="justify-content:flex-end"><a href="{{ route('books.show', 'tac-examination-book') }}" class="co-btn">Try again</a></p>
        @endif
    </section>
@endsection
