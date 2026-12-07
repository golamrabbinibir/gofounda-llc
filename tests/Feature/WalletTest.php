<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use App\Services\InsufficientBalanceException;
use App\Services\OrderService;
use App\Services\WalletService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WalletTest extends TestCase
{
    use RefreshDatabase;

    private function user(): User
    {
        $u = new User(['name' => 'T', 'email' => 't'.uniqid().'@x.com', 'password' => 'Password123']);
        $u->save();

        return $u;
    }

    public function test_example_from_brief_balance_is_200(): void
    {
        $w = app(WalletService::class);
        $u = $this->user();
        $w->credit($u, 500, 'deposit');
        $w->debit($u, 100, 'purchase');
        $w->debit($u, 200, 'purchase');

        $this->assertSame('200.00', $w->walletFor($u)->fresh()->balance);
        $this->assertSame([], $w->reconcile());
    }

    public function test_cannot_overspend(): void
    {
        $w = app(WalletService::class);
        $u = $this->user();
        $w->credit($u, 50, 'deposit');
        $this->expectException(InsufficientBalanceException::class);
        $w->debit($u, 50.01, 'purchase');
    }

    public function test_idempotency_key_prevents_double_charge(): void
    {
        $w = app(WalletService::class);
        $u = $this->user();
        $w->credit($u, 100, 'deposit');
        $a = $w->debit($u, 30, 'purchase', null, null, 'same-key');
        $b = $w->debit($u, 30, 'purchase', null, null, 'same-key');

        $this->assertSame($a->txn_id, $b->txn_id);
        $this->assertSame('70.00', $w->walletFor($u)->fresh()->balance);
    }

    public function test_checkout_twice_with_same_key_creates_one_order(): void
    {
        $w = app(WalletService::class);
        $u = $this->user();
        $w->credit($u, 100, 'deposit');
        $cat = Category::create(['name' => 'C', 'slug' => 'c']);
        $p = Product::create(['category_id' => $cat->id, 'type' => 'ebook', 'title' => 'B', 'slug' => 'b', 'price' => 40, 'is_active' => true]);

        $svc = app(OrderService::class);
        $o1 = $svc->checkoutWithWallet($u, $p, [], [], 'key-1');
        $o2 = $svc->checkoutWithWallet($u, $p, [], [], 'key-1');

        $this->assertSame($o1->id, $o2->id);
        $this->assertSame('60.00', $w->walletFor($u)->fresh()->balance);
        $this->assertSame('completed', $o1->fresh()->status);
    }

    public function test_refund_only_once(): void
    {
        $w = app(WalletService::class);
        $u = $this->user();
        $admin = $this->user();
        $w->credit($u, 100, 'deposit');
        $cat = Category::create(['name' => 'C', 'slug' => 'c']);
        $p = Product::create(['category_id' => $cat->id, 'type' => 'service', 'title' => 'S', 'slug' => 's', 'price' => 40, 'is_active' => true]);
        $svc = app(OrderService::class);
        $o = $svc->checkoutWithWallet($u, $p, [], [], 'k');
        $svc->refund($o, $admin);

        $this->assertSame('100.00', $w->walletFor($u)->fresh()->balance);
        $this->expectException(\DomainException::class);
        $svc->refund($o->fresh(), $admin);
    }
}
