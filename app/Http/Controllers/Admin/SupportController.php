<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ChatConversation;
use App\Models\ChatMessage;
use App\Models\Ticket;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class SupportController extends Controller
{
    private function heartbeat(): void
    {
        Cache::put('admin-online-recently', true, 45);
    }

    public function chats(Request $r)
    {
        $this->heartbeat();
        $list = ChatConversation::with('user')
            ->withCount(['messages as unread_count' => fn ($q) => $q->where('sender_type', 'visitor')->whereNull('read_at')])
            ->orderByDesc('last_message_at')->take(100)->get();

        return view('admin.chat', ['list' => $list, 'active' => null]);
    }

    public function chat(Request $r, ChatConversation $conversation)
    {
        $this->heartbeat();
        $conversation->messages()->where('sender_type', 'visitor')->whereNull('read_at')->update(['read_at' => now()]);
        $list = ChatConversation::withCount(['messages as unread_count' => fn ($q) => $q->where('sender_type', 'visitor')->whereNull('read_at')])
            ->orderByDesc('last_message_at')->take(100)->get();

        return view('admin.chat', ['list' => $list, 'active' => $conversation->load(['user', 'messages'])]);
    }

    public function poll(Request $r, ChatConversation $conversation)
    {
        $this->heartbeat();
        $after = (int) $r->query('after', 0);
        $msgs = $conversation->messages()->where('id', '>', $after)->get();
        $conversation->messages()->where('sender_type', 'visitor')->whereNull('read_at')->update(['read_at' => now()]);

        return response()->json($msgs->map(fn ($m) => [
            'id' => $m->id, 'from' => $m->sender_type, 'body' => $m->body,
            'file' => $m->attachment_path ? route('chat.file', $m) : null, 'file_name' => $m->attachment_name,
            'at' => $m->created_at->format('H:i'),
        ]));
    }

    public function reply(Request $r, ChatConversation $conversation, NotificationService $n)
    {
        $d = $r->validate(['message' => 'nullable|string|max:3000', 'file' => 'nullable|file|mimes:jpg,jpeg,png,pdf,txt,doc,docx|max:5120']);
        abort_if(empty($d['message']) && ! $r->hasFile('file'), 422);

        $conversation->messages()->create([
            'sender_type' => 'admin',
            'sender_id' => $r->user()->id,
            'body' => $d['message'] ?? null,
            'attachment_path' => $r->hasFile('file') ? $r->file('file')->store('chat') : null,
            'attachment_name' => $r->hasFile('file') ? $r->file('file')->getClientOriginalName() : null,
        ]);
        $conversation->update(['last_message_at' => now(), 'status' => 'open', 'assigned_to' => $conversation->assigned_to ?? $r->user()->id]);

        if ($conversation->user) {
            $n->notify($conversation->user, 'chat', 'New reply from support', $d['message'] ?? 'Attachment', '/support', false);
        }

        return $r->expectsJson() ? response()->json(['ok' => true]) : back();
    }

    public function closeChat(ChatConversation $conversation)
    {
        $conversation->update(['status' => 'closed']);

        return back()->with('status', 'Conversation closed.');
    }

    public function tickets(Request $r)
    {
        return view('admin.tickets.index', [
            'counts' => Ticket::selectRaw('status, COUNT(*) as n')->groupBy('status')->pluck('n', 'status'),
            'tickets' => Ticket::with('user')->when($r->filled('status'), fn ($q) => $q->where('status', $r->status))->latest()->paginate(20)->withQueryString(),
        ]);
    }

    public function ticket(Ticket $ticket)
    {
        return view('admin.tickets.show', ['ticket' => $ticket->load(['replies.user', 'user', 'order'])]);
    }

    public function ticketReply(Request $r, Ticket $ticket, NotificationService $n)
    {
        $d = $r->validate(['message' => 'required|max:5000', 'close' => 'nullable']);
        $ticket->replies()->create(['user_id' => $r->user()->id, 'body' => $d['message']]);
        $ticket->update(['status' => $r->boolean('close') ? 'closed' : 'answered']);
        $n->notify($ticket->user, 'ticket', 'Support replied to '.$ticket->ticket_no, $d['message'], '/support/tickets/'.$ticket->id, template: 'ticket_reply', vars: ['ticket_no' => $ticket->ticket_no, 'message' => $d['message']]);

        return back()->with('status', 'Reply sent.');
    }
}
