<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\AppNotification;
use App\Models\DownloadGrant;
use App\Models\Order;
use App\Models\WalletTransaction;
use App\Services\WalletService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password as PasswordRule;

class AccountController extends Controller
{
    public function dashboard(Request $r, WalletService $wallet)
    {
        $u = $r->user();
        $orders = Order::where('user_id', $u->id);

        return view('client.dashboard', [
            'balance' => $wallet->walletFor($u)->balance,
            'total' => (clone $orders)->count(),
            'pending' => (clone $orders)->whereIn('status', ['pending', 'payment_processing', 'processing', 'awaiting_documents', 'in_progress'])->count(),
            'completed' => (clone $orders)->where('status', 'completed')->count(),
            'downloads' => DownloadGrant::where('user_id', $u->id)->count(),
            'active' => (clone $orders)->whereIn('status', ['processing', 'awaiting_documents', 'in_progress'])->count(),
            'transactions' => WalletTransaction::where('user_id', $u->id)->latest('id')->take(6)->get(),
            'recent' => (clone $orders)->with('items')->latest()->take(5)->get(),
            'tickets' => \App\Models\Ticket::where('user_id', $u->id)->where('status', '!=', 'closed')->count(),
        ]);
    }

    public function notifications(Request $r)
    {
        $items = AppNotification::where('user_id', $r->user()->id)->latest('id')->paginate(20);
        AppNotification::where('user_id', $r->user()->id)->whereNull('read_at')->update(['read_at' => now()]);

        return view('client.notifications', ['items' => $items]);
    }

    public function profile(Request $r) { return view('client.profile', ['user' => $r->user()]); }

    public function updateProfile(Request $r)
    {
        $d = $r->validate([
            'name' => 'required|max:120',
            'phone' => 'nullable|max:40',
            'country' => 'nullable|max:80',
        ]);
        $r->user()->update($d);

        return back()->with('status', 'Profile updated.');
    }

    public function updatePassword(Request $r)
    {
        $r->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', PasswordRule::min(8)->letters()->numbers()],
        ]);
        $r->user()->update(['password' => $r->password]);

        return back()->with('status', 'Password changed.');
    }
}
