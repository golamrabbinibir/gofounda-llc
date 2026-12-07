<?php

namespace App\Http\Controllers;

use App\Models\ChatConversation;
use App\Models\ChatMessage;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** Visitor-facing live chat API (guests and logged-in clients). Polling based. */
class ChatController extends Controller
{
    private function conversation(Request $r): ?ChatConversation
    {
        if ($r->user() && ! $r->user()->isStaffOrAdmin()) {
            return ChatConversation::where('user_id', $r->user()->id)->where('status', 'open')->latest('id')->first();
        }
        $token = (string) $r->header('X-Chat-Token', $r->input('token', ''));

        return $token !== '' ? ChatConversation::where('token', $token)->whereNull('user_id')->first() : null;
    }

    private function adminOnline(): bool
    {
        return \Cache::has('admin-online-recently');
    }

    public function start(Request $r, NotificationService $n)
    {
        $user = $r->user();
        $rules = ['message' => 'required|string|max:3000'];
        if (! $user) {
            $rules += ['name' => 'required|string|max:120', 'email' => 'required|email|max:190'];
        }
        $d = $r->validate($rules);

        $conv = $this->conversation($r) ?? ChatConversation::create([
            'user_id' => $user?->id,
            'guest_name' => $user ? null : $d['name'],
            'guest_email' => $user ? null : $d['email'],
            'token' => Str::random(48),
            'last_message_at' => now(),
        ]);

        $conv->messages()->create(['sender_type' => 'visitor', 'sender_id' => $user?->id, 'body' => $d['message']]);
        $conv->update(['last_message_at' => now()]);
        $n->notifyAdmins('chat', 'New chat message', $conv->displayName().': '.Str::limit($d['message'], 80), '/admin/chat/'.$conv->id);

        return response()->json(['token' => $conv->token, 'online' => $this->adminOnline()]);
    }

    public function messages(Request $r)
    {
        $conv = $this->conversation($r);
        if (! $conv) {
            return response()->json(['messages' => [], 'online' => $this->adminOnline(), 'started' => false]);
        }
        $after = (int) $r->query('after', 0);
        $msgs = $conv->messages()->where('id', '>', $after)->get();
        ChatMessage::where('conversation_id', $conv->id)->where('sender_type', 'admin')->whereNull('read_at')->update(['read_at' => now()]);

        return response()->json([
            'started' => true,
            'online' => $this->adminOnline(),
            'closed' => $conv->status === 'closed',
            'messages' => $msgs->map(fn ($m) => [
                'id' => $m->id, 'from' => $m->sender_type, 'body' => $m->body,
                'file' => $m->attachment_path ? route('chat.file', $m) . '?token=' . $conv->token : null,
                'file_name' => $m->attachment_name, 'at' => $m->created_at->format('H:i'),
            ]),
        ]);
    }

    public function send(Request $r, NotificationService $n)
    {
        $conv = $this->conversation($r);
        abort_unless($conv, 404);
        abort_if($conv->status === 'closed', 403);

        $d = $r->validate(['message' => 'nullable|string|max:3000', 'file' => 'nullable|file|mimes:jpg,jpeg,png,pdf,txt,doc,docx|max:5120']);
        abort_if(empty($d['message']) && ! $r->hasFile('file'), 422);

        $conv->messages()->create([
            'sender_type' => 'visitor',
            'sender_id' => $r->user()?->id,
            'body' => $d['message'] ?? null,
            'attachment_path' => $r->hasFile('file') ? $r->file('file')->store('chat') : null,
            'attachment_name' => $r->hasFile('file') ? $r->file('file')->getClientOriginalName() : null,
        ]);
        $conv->update(['last_message_at' => now()]);

        return response()->json(['ok' => true]);
    }

    public function file(Request $r, ChatMessage $message)
    {
        $conv = $message->conversation;
        $allowed = ($r->user() && $r->user()->isStaffOrAdmin())
            || ($r->user() && $conv->user_id === $r->user()->id)
            || (! $conv->user_id && hash_equals($conv->token, (string) $r->query('token', '')));
        abort_unless($allowed && $message->attachment_path, 404);

        return Storage::download($message->attachment_path, $message->attachment_name);
    }
}
