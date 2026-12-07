<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Deposit;
use App\Models\Order;
use App\Models\Ticket;
use App\Models\User;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        $revenue = (float) WalletTransaction::where('type', 'purchase')->sum('amount')
            - (float) WalletTransaction::where('type', 'refund')->sum('amount');

        $days = collect(range(13, 0))->map(fn ($i) => now()->subDays($i)->toDateString());
        $sales = WalletTransaction::where('type', 'purchase')->where('created_at', '>=', now()->subDays(13)->startOfDay())
            ->select(DB::raw('DATE(created_at) as d'), DB::raw('SUM(amount) as s'))->groupBy('d')->pluck('s', 'd');
        $chart = $days->map(fn ($d) => ['day' => substr($d, 5), 'total' => (float) ($sales[$d] ?? 0)]);

        return view('admin.dashboard', [
            'revenue' => $revenue,
            'clients' => User::where('role', 'client')->count(),
            'orders' => Order::count(),
            'pending' => Order::whereIn('status', ['pending', 'payment_processing', 'processing', 'awaiting_documents', 'in_progress'])->count(),
            'completed' => Order::where('status', 'completed')->count(),
            'walletTotal' => (float) Wallet::sum('balance'),
            'pendingDeposits' => Deposit::where('status', 'pending')->count(),
            'openTickets' => Ticket::where('status', '!=', 'closed')->count(),
            'recent' => WalletTransaction::with('user')->latest('id')->take(8)->get(),
            'recentOrders' => Order::with('user')->latest()->take(6)->get(),
            'chart' => $chart,
            'chartMax' => max(1, $chart->max('total')),
        ]);
    }
}
