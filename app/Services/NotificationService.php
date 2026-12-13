<?php

namespace App\Services;

use App\Models\AppNotification;
use App\Models\EmailLog;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class NotificationService
{
    /**
     * In-app notification + branded email to one user.
     * $template picks the email template (see EmailService::TEMPLATES); $vars fill its {placeholders}.
     */
    public function notify(User $user, string $type, string $title, ?string $body = null, ?string $link = null, bool $email = true, ?string $template = null, array $vars = [], array $attachments = []): void
    {
        AppNotification::create([
            'user_id' => $user->id, 'type' => $type, 'title' => $title, 'body' => $body, 'link' => $link,
        ]);

        if ($email) {
            try {
                $vars = array_merge(['name' => $user->name, 'site' => config('app.name'), 'title' => $title, 'body' => (string) $body, 'note' => (string) $body], $vars);
                app(EmailService::class)->sendTemplate($user->email, $template ?: 'generic', $vars, $link, $attachments);
            } catch (\Throwable $e) {
                // an email problem must never break the action that triggered it
            }
        }
    }

    /** In-app notification to every admin (no email by default). */
    public function notifyAdmins(string $type, string $title, ?string $body = null, ?string $link = null): void
    {
        foreach (User::whereIn('role', ['super_admin', 'admin'])->where('status', 'active')->get() as $admin) {
            $this->notify($admin, $type, $title, $body, $link, false);
        }
    }

    public function mail(string $to, string $subject, string $text): void
    {
        try {
            Mail::raw($text, fn ($m) => $m->to($to)->subject($subject));
            DB::table('email_logs')->insert(['to' => $to, 'subject' => $subject, 'status' => 'sent', 'created_at' => now()]);
        } catch (\Throwable $e) {
            DB::table('email_logs')->insert(['to' => $to, 'subject' => $subject, 'status' => 'failed', 'error' => substr($e->getMessage(), 0, 500), 'created_at' => now()]);
        }
    }
}
