<?php

namespace Tests\Feature;

use App\Mail\OrderReceiptMail;
use App\Models\Buyer;
use App\Models\BuyerPasswordReset;
use App\Support\BuyerPasswordLink;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class BuyerPasswordLinkTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_email_a_buyer_a_reset_link_and_password_stays_hashed(): void
    {
        Mail::fake();
        $buyer = Buyer::create(['order_ref' => '3145728', 'email' => 'b@example.com', 'password_hash' => Hash::make('Secret123')]);

        $this->assertTrue(BuyerPasswordLink::send($buyer));
        Mail::assertQueued(OrderReceiptMail::class, fn ($m) => $m->hasTo('b@example.com'));
        $this->assertSame(1, BuyerPasswordReset::where('buyer_id', $buyer->id)->whereNull('used_at')->where('expires_at', '>', now())->count());
        $this->assertStringNotContainsString('Secret123', (string) $buyer->fresh()->password_hash);
    }
}
