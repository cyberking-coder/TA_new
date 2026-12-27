<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Order;
use App\Services\Payments\LocalSimulatorProvider;
use App\Support\BookEditionForm;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CheckoutLegacyFlowTest extends TestCase
{
    use RefreshDatabase;

    private function book(): Book
    {
        config(['payments.provider' => 'simulator']);
        $b = Book::create(['title' => 'TAC Book', 'slug' => 'tac-book', 'status' => 'published', 'published_at' => now()]);
        BookEditionForm::save($b, ['_price' => '1998', '_edition_name' => '2026', '_stock_state' => 'in_stock']);
        return $b;
    }

    private function form(array $over = []): array
    {
        return array_merge([
            'buyer_name' => 'Lokesh Test', 'buyer_mobile' => '+91 92250 00000', 'alt_mobile' => '',
            'buyer_email' => 'buyer@example.test', 'address' => 'House 1, Sector 13',
            'ship_city' => 'Karnal', 'ship_state' => 'Haryana', 'ship_pincode' => '132001', 'quantity' => '2',
        ], $over);
    }

    public function test_order_form_confirm_and_success_page(): void
    {
        $this->book();
        $this->get('/checkout/tac-book')->assertOk()
            ->assertSee('Primary Mobile')->assertSee('Alternate mobile')->assertSee('Mode of delivery')
            ->assertSee('Indian Registered Post')->assertSee('Final cost');

        $this->post('/checkout/tac-book', $this->form())->assertRedirect(route('checkout.confirm'));
        $order = Order::firstOrFail();
        $this->assertSame('9225000000', $order->buyer_mobile);
        $this->assertSame(399600, $order->total_paise); // 2 × ₹1,998, server-side
        $this->assertSame('India', $order->shipping_json['country']);

        $this->get(route('checkout.confirm'))->assertOk()
            ->assertSee('Confirm Your Details')->assertSee($order->order_ref)->assertSee('Karnal')->assertSee('Pay Now');

        // Gateway confirms (server to server).
        $p = app(\App\Services\Payments\PaymentProvider::class);
        $f = ['merchant_order_ref' => $order->order_ref, 'amount_paise' => '399600', 'currency' => 'INR', 'status' => 'success', 'event_ref' => 'e1'];
        $f['sig'] = $p->sign($f);
        $this->post('/payment/callback', $f)->assertOk();

        $this->get('/payment/return?ref='.$order->order_ref)->assertOk()
            ->assertSee('Success! Your transaction is successful')->assertSee('8-14 working days')
            ->assertSee('Total amount paid')->assertSee('buyer@example.test')->assertSee('3,996');
    }

    public function test_success_page_hides_details_from_other_browsers(): void
    {
        $this->book();
        $this->post('/checkout/tac-book', $this->form());
        $order = Order::firstOrFail();
        $this->flushSession();
        $this->get('/payment/return?ref='.$order->order_ref)->assertOk()->assertDontSee('buyer@example.test');
        $this->get(route('checkout.confirm'))->assertRedirect();
    }

    public function test_invalid_mobile_and_pincode_are_rejected(): void
    {
        $this->book();
        $this->post('/checkout/tac-book', $this->form(['buyer_mobile' => '12345', 'ship_pincode' => '12']))
            ->assertSessionHasErrors(['buyer_mobile', 'ship_pincode']);
        $this->assertSame(0, Order::count());
    }
}
