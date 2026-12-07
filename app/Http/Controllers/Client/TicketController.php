<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Ticket;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class TicketController extends Controller
{
    public function index(Request $r)
    {
        return view('client.tickets.index', ['tickets' => Ticket::where('user_id', $r->user()->id)->latest()->paginate(15)]);
    }

    public function create(Request $r)
    {
        return view('client.tickets.create', ['orders' => Order::where('user_id', $r->user()->id)->latest()->take(30)->get()]);
    }

    public function store(Request $r, NotificationService $n)
    {
        $d = $r->validate([
            'subject' => 'required|max:190',
            'message' => 'required|max:5000',
            'priority' => 'required|in:low,normal,high',
            'order_id' => 'nullable|integer',
        ]);
        $orderId = $d['order_id'] ? Order::where('user_id', $r->user()->id)->whereKey($d['order_id'])->value('id') : null;

        $t = Ticket::create([
            'ticket_no' => 'TKT-'.strtoupper(Str::random(7)),
            'user_id' => $r->user()->id,
            'order_id' => $orderId,
            'subject' => $d['subject'],
            'priority' => $d['priority'],
        ]);
        $t->replies()->create(['user_id' => $r->user()->id, 'body' => $d['message']]);
        $n->notifyAdmins('ticket', 'New ticket '.$t->ticket_no, $t->subject, '/admin/tickets/'.$t->id);

        return redirect()->route('tickets.show', $t)->with('status', 'Ticket created.');
    }

    public function show(Request $r, Ticket $ticket)
    {
        abort_unless($ticket->user_id === $r->user()->id, 404);

        return view('client.tickets.show', ['ticket' => $ticket->load('replies.user')]);
    }

    public function reply(Request $r, Ticket $ticket, NotificationService $n)
    {
        abort_unless($ticket->user_id === $r->user()->id, 404);
        abort_if($ticket->status === 'closed', 403);
        $d = $r->validate(['message' => 'required|max:5000']);
        $ticket->replies()->create(['user_id' => $r->user()->id, 'body' => $d['message']]);
        $ticket->update(['status' => 'open']);
        $n->notifyAdmins('ticket', 'Reply on '.$ticket->ticket_no, $ticket->subject, '/admin/tickets/'.$ticket->id);

        return back()->with('status', 'Reply sent.');
    }
}
