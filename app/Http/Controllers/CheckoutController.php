<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\BookEdition;
use App\Services\Checkout\OrderFactory;
use App\Services\Checkout\PricingService;
use App\Services\Payments\PaymentProvider;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CheckoutController extends Controller
{
    public function __construct(
        private readonly PricingService $pricing,
        private readonly OrderFactory $orderFactory,
        private readonly PaymentProvider $provider,
    ) {}

    /** Delivery mode shown on the order form and success page (same as the old website). */
    public const DELIVERY_MODE = 'Indian Registered Post';

    /** Step 1 — order form (same fields and layout as the old website). */
    public function show(Request $request, string $slug)
    {
        $book = Book::query()->published()->with('editions')->where('slug', $slug)->firstOrFail();
        $edition = $book->defaultEdition();
        abort_unless($edition, 404);

        $price = $this->pricing->price($edition, 1);
        // "Change details" from the confirm page brings the typed details back.
        $prefill = (array) $request->session()->get('checkout.form', []);

        return view('checkout.show', [
            'title' => 'Order — '.$book->title,
            'description' => 'Order '.$book->title.'.',
            'canonical' => url()->current(),
            'robots' => 'noindex',
            'book' => $book,
            'edition' => $edition,
            'price' => $price,
            'prefill' => $prefill,
            'states' => \App\Models\Review::STATES,
            'deliveryMode' => self::DELIVERY_MODE,
        ]);
    }

    /** Step 1 submit — create the pending order, then show "Confirm your details". */
    public function submit(Request $request, string $slug)
    {
        $book = Book::query()->published()->with('editions')->where('slug', $slug)->firstOrFail();
        $edition = $book->defaultEdition();
        abort_unless($edition, 404);

        // Accept "98765 43210", "+91 98765 43210" etc.; keep the 10 digits.
        $digits = fn ($v) => ($d = preg_replace('/\D/', '', (string) $v)) !== '' && strlen($d) > 10 ? substr($d, -10) : $d;
        $request->merge([
            'buyer_mobile' => $digits($request->input('buyer_mobile')),
            'alt_mobile' => $digits($request->input('alt_mobile')),
        ]);

        $data = $request->validate([
            'buyer_name'   => 'required|string|max:120',
            'buyer_mobile' => ['required', 'regex:/^\d{10}$/'],
            'alt_mobile'   => ['nullable', 'regex:/^\d{10}$/'],
            'buyer_email'  => 'required|email:rfc|max:191',
            'address'      => 'required|string|max:400',
            'ship_city'    => 'required|string|max:80',
            'ship_state'   => ['required', 'string', Rule::in(\App\Models\Review::STATES)],
            'ship_pincode' => ['required', 'regex:/^\d{6}$/'],
            'quantity'     => ['required', 'integer', 'min:1', 'max:10'],
        ], [
            'buyer_mobile.regex' => 'Primary mobile must be 10 digits.',
            'alt_mobile.regex' => 'Alternate mobile must be 10 digits.',
            'ship_pincode.regex' => 'Pincode must be 6 digits.',
            'ship_state.in' => 'Please select your state.',
        ]);

        // Price computed server-side ONLY — buyer input never sets totals.
        $price = $this->pricing->price($edition, (int) $data['quantity']);

        ['order' => $order] = $this->orderFactory->createPendingOrder(
            $edition, $price,
            buyer: [
                'name' => trim($data['buyer_name']),
                'email' => $data['buyer_email'],
                'mobile' => $data['buyer_mobile'],
            ],
            shipping: [
                'line1' => trim($data['address']),
                'line2' => null,
                'city' => trim($data['ship_city']),
                'state' => $data['ship_state'],
                'pincode' => $data['ship_pincode'],
                'country' => 'India',
                'alternate_mobile' => $data['alt_mobile'] ?: null,
                'delivery_mode' => self::DELIVERY_MODE,
            ],
        );

        // Only this browser may see the order's details on the next pages.
        $request->session()->put('checkout.order_ref', $order->order_ref);
        $request->session()->put('checkout.form', $data);

        return redirect()->route('checkout.confirm');
    }

    /** Step 2 — "Confirm your details" with the Pay Now button. */
    public function confirm(Request $request)
    {
        $order = $this->sessionOrder($request);
        if (!$order) {
            return redirect()->route('books.show', 'tac-examination-book');
        }
        if ($order->payment_status === \App\Models\Order::PAY_PAID) {
            return redirect()->route('payment.return', ['ref' => $order->order_ref]);
        }
        $attempt = $order->paymentAttempts()->latest('id')->firstOrFail();
        $redirect = $this->provider->buildRedirect($order, $attempt);

        return view('checkout.confirm', [
            'title' => 'Confirm your details',
            'description' => 'Confirm your order details.',
            'canonical' => url()->current(),
            'robots' => 'noindex',
            'order' => $order,
            'book' => $order->items->first()?->bookEdition?->book,
            'url' => $redirect['url'],
            'fields' => $redirect['fields'],
        ]);
    }

    public static function sessionOrder(Request $request): ?\App\Models\Order
    {
        $ref = (string) $request->session()->get('checkout.order_ref', '');
        return $ref === '' ? null : \App\Models\Order::query()->with('items.bookEdition.book')->where('order_ref', $ref)->first();
    }
}
