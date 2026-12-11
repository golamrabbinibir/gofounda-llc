<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Services\InsufficientBalanceException;
use App\Services\OrderService;
use App\Services\WalletService;
use Illuminate\Http\Request;

class InvoiceController extends Controller
{
    public function index(Request $r)
    {
        return view('client.invoices.index', ['invoices' => Invoice::where('user_id', $r->user()->id)->withCount('items')->latest('id')->get()]);
    }

    public function show(Request $r, Invoice $invoice, WalletService $wallet)
    {
        abort_unless($invoice->user_id === $r->user()->id, 404);
        $invoice->load('items', 'order');

        return view('client.invoices.show', ['invoice' => $invoice, 'balance' => $wallet->walletFor($r->user())->balance]);
    }

    public function pay(Request $r, Invoice $invoice, OrderService $orders)
    {
        abort_unless($invoice->user_id === $r->user()->id, 404);
        try {
            $order = $orders->payInvoice($invoice, $r->user());
        } catch (InsufficientBalanceException $e) {
            return back()->withErrors(['pay' => 'Your wallet balance is too low. Contact support to add balance.']);
        } catch (\DomainException $e) {
            return back()->withErrors(['pay' => $e->getMessage()]);
        }

        return redirect()->route('orders.show', $order)->with('status', 'Invoice paid. Thank you!');
    }
}
