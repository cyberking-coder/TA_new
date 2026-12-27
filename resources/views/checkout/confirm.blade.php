@extends('layouts.public', ['nav' => 'bookshop'])

@php $s = $order->shipping_json ?? []; @endphp

@section('content')
    <div class="co-head"><h1>Confirm Your Details</h1></div>

    <section class="co-wrap">
        <div class="co-grid co-grid--ro">
            <label class="co-field"><span>Order number</span><input type="text" value="{{ $order->order_ref }}" readonly></label>
            <label class="co-field"><span>Name</span><input type="text" value="{{ $order->buyer_name }}" readonly></label>
            <label class="co-field"><span>Mobile</span><input type="text" value="{{ $order->buyer_mobile }}" readonly></label>
            <label class="co-field"><span>Email address</span><input type="text" value="{{ $order->buyer_email }}" readonly></label>
            <label class="co-field co-span-4"><span>Address</span><input type="text" value="{{ $s['line1'] ?? '' }}" readonly></label>
            <label class="co-field"><span>City</span><input type="text" value="{{ $s['city'] ?? '' }}" readonly></label>
            <label class="co-field"><span>State</span><input type="text" value="{{ $s['state'] ?? '' }}" readonly></label>
            <label class="co-field"><span>Pincode</span><input type="text" value="{{ $s['pincode'] ?? '' }}" readonly></label>
            <label class="co-field"><span>Country</span><input type="text" value="{{ $s['country'] ?? 'India' }}" readonly></label>
        </div>

        <div class="co-actions">
            <p class="co-fine">
                Amount to pay: <strong>₹{{ number_format(intdiv($order->total_paise, 100)) }}</strong>
                @if ($book) · <a href="{{ route('checkout.show', $book->slug) }}">Change details</a>@endif
            </p>
            <form method="post" action="{{ $url }}">
                @csrf
                @foreach ($fields as $k => $val)
                    <input type="hidden" name="{{ $k }}" value="{{ $val }}">
                @endforeach
                <button type="submit" class="co-btn">Pay Now</button>
            </form>
        </div>
    </section>
@endsection
