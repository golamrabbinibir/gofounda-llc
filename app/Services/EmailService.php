<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;

/**
 * Branded transactional + broadcast email.
 * Templates have built-in defaults (TEMPLATES) that the admin can override from Admin → Email Center.
 */
class EmailService
{
    public const TEMPLATES = [
        'welcome' => [
            'group' => 'Account', 'name' => 'Welcome email', 'when' => 'A new client registers',
            'subject' => 'Welcome to {site}, {name}!',
            'heading' => 'Welcome aboard, {name}',
            'body' => "Your {site} account is ready. You can add balance to your wallet, order digital products and business services, and track every order from your dashboard.\n\nIf you need anything, just open Support & Chat from your dashboard and our team will help you.",
            'button' => 'Open my dashboard', 'vars' => ['name', 'site'],
        ],
        'order_confirmed' => [
            'group' => 'Orders', 'name' => 'Order confirmed', 'when' => 'A client places an order',
            'subject' => 'Order {order_no} confirmed',
            'heading' => 'Thank you for your order',
            'body' => "Hi {name},\n\nWe have received your order **{order_no}**. The total was **{total}**.\n\nYou can follow its progress, upload documents and download deliveries from your dashboard.",
            'button' => 'View my order', 'vars' => ['name', 'order_no', 'total'],
        ],
        'order_receipt' => [
            'group' => 'Orders', 'name' => 'Order receipt (payment received)', 'when' => 'A client pays for an order (balance, card or crypto)',
            'subject' => 'Receipt for order {order_no}: {total} paid',
            'heading' => 'Payment received, thank you',
            'body' => "Hi {name},\n\nThank you! We received your payment for order **{order_no}**.\n\n{details}\n\nNext, open your order to send any remaining details. Our team will take it from there.",
            'button' => 'View my order', 'vars' => ['name', 'order_no', 'total', 'details'],
        ],
        'order_status' => [
            'group' => 'Orders', 'name' => 'Order status changed', 'when' => 'An order moves to a new status (processing, completed, ...)',
            'subject' => 'Order {order_no} is now {status}',
            'heading' => 'Your order is now {status}',
            'body' => "Hi {name},\n\nThe status of order **{order_no}** has changed to **{status}**.\n\n{note}",
            'button' => 'View my order', 'vars' => ['name', 'order_no', 'status', 'note'],
        ],
        'order_update' => [
            'group' => 'Orders', 'name' => 'Message from our team', 'when' => 'Admin/staff posts a visible update on an order',
            'subject' => 'Update on order {order_no}',
            'heading' => 'There is an update on your order',
            'body' => "Hi {name},\n\nOur team posted an update on order **{order_no}**:\n\n{message}",
            'button' => 'View my order', 'vars' => ['name', 'order_no', 'message'],
        ],
        'document_requested' => [
            'group' => 'Orders', 'name' => 'Document requested', 'when' => 'Team asks the client for a document',
            'subject' => 'Document needed for order {order_no}',
            'heading' => 'We need a document from you',
            'body' => "Hi {name},\n\nTo continue working on order **{order_no}**, please upload: **{document}**.\n\nUpload it from the order page in your dashboard.",
            'button' => 'Upload document', 'vars' => ['name', 'order_no', 'document'],
        ],
        'document_rejected' => [
            'group' => 'Orders', 'name' => 'Document needs re-upload', 'when' => 'A submitted document is rejected',
            'subject' => 'Please re-upload: {document}',
            'heading' => 'Your document needs to be re-uploaded',
            'body' => "Hi {name},\n\nThe document **{document}** for order **{order_no}** could not be accepted. Please upload a clearer or corrected copy.",
            'button' => 'Upload again', 'vars' => ['name', 'order_no', 'document'],
        ],
        'file_delivered' => [
            'group' => 'Orders', 'name' => 'File delivered', 'when' => 'Team sends a file (contract, certificate, EIN letter...) to the client',
            'subject' => 'New file for order {order_no}',
            'heading' => 'A new file is ready for you',
            'body' => "Hi {name},\n\nWe added a new file to order **{order_no}**: **{document}**.\n\nThe file is attached to this email, and you can also download it any time from your order page.",
            'button' => 'Download file', 'vars' => ['name', 'order_no', 'document'],
        ],
        'deposit_approved' => [
            'group' => 'Wallet', 'name' => 'Deposit confirmed', 'when' => 'A deposit is approved and the wallet is credited',
            'subject' => 'Deposit of {amount} confirmed',
            'heading' => 'Your wallet has been credited',
            'body' => "Hi {name},\n\nWe confirmed your deposit **{deposit_no}** of **{amount}**. The money is now in your wallet and ready to use.",
            'button' => 'Open my wallet', 'vars' => ['name', 'amount', 'deposit_no'],
        ],
        'deposit_rejected' => [
            'group' => 'Wallet', 'name' => 'Deposit rejected', 'when' => 'A deposit is rejected',
            'subject' => 'Deposit {deposit_no} was not approved',
            'heading' => 'We could not approve your deposit',
            'body' => "Hi {name},\n\nYour deposit **{deposit_no}** could not be approved.\n\n{note}\n\nIf you think this is a mistake, contact support with your payment proof.",
            'button' => 'Open my wallet', 'vars' => ['name', 'deposit_no', 'note'],
        ],
        'wallet_credit' => [
            'group' => 'Wallet', 'name' => 'Wallet credited by admin', 'when' => 'Admin adds balance to a client wallet',
            'subject' => 'Your wallet was credited {amount}',
            'heading' => '{amount} added to your wallet',
            'body' => "Hi {name},\n\n**{amount}** was added to your wallet.\n\nReason: {reason}",
            'button' => 'Open my wallet', 'vars' => ['name', 'amount', 'reason'],
        ],
        'wallet_debit' => [
            'group' => 'Wallet', 'name' => 'Wallet debited by admin', 'when' => 'Admin deducts balance from a client wallet',
            'subject' => 'Your wallet was debited {amount}',
            'heading' => '{amount} deducted from your wallet',
            'body' => "Hi {name},\n\n**{amount}** was deducted from your wallet.\n\nReason: {reason}",
            'button' => 'Open my wallet', 'vars' => ['name', 'amount', 'reason'],
        ],
        'refund_issued' => [
            'group' => 'Wallet', 'name' => 'Refund issued', 'when' => 'An order is refunded to the wallet',
            'subject' => 'Refund issued for {order_no}',
            'heading' => 'Your refund is in your wallet',
            'body' => "Hi {name},\n\n**{amount}** for order **{order_no}** was returned to your wallet.",
            'button' => 'Open my wallet', 'vars' => ['name', 'order_no', 'amount'],
        ],
        'ticket_reply' => [
            'group' => 'Support', 'name' => 'Support ticket reply', 'when' => 'Support replies to a ticket',
            'subject' => 'Support replied to {ticket_no}',
            'heading' => 'Our team replied to your ticket',
            'body' => "Hi {name},\n\nWe replied to ticket **{ticket_no}**:\n\n{message}",
            'button' => 'View ticket', 'vars' => ['name', 'ticket_no', 'message'],
        ],
        'otp_login' => [
            'group' => 'Security', 'name' => 'Admin sign-in code', 'when' => 'An admin or staff member signs in (one-time code)',
            'subject' => 'Your {site} sign-in code: {code}',
            'heading' => 'Your sign-in code',
            'body' => "Hi {name},\n\nUse this code to finish signing in to {site}.\n\n**{code}**\n\nThe code works once, for {minutes} minutes. Never share it with anyone, even someone from {site}.\n\nDid not try to sign in? Your password may be known to someone else. Change it from your account.",
            'button' => '', 'vars' => ['name', 'code', 'site', 'minutes'],
        ],
        'otp_verify' => [
            'group' => 'Security', 'name' => 'Email verification code', 'when' => 'A new client creates an account (one-time code)',
            'subject' => 'Your {site} verification code: {code}',
            'heading' => 'Verify your email',
            'body' => "Hi {name},\n\nEnter this code to confirm your email and open your {site} account.\n\n**{code}**\n\nThe code works once, for {minutes} minutes. If you did not create an account, you can ignore this email.",
            'button' => '', 'vars' => ['name', 'code', 'site', 'minutes'],
        ],
        'generic' => [
            'group' => 'Other', 'name' => 'General notification', 'when' => 'Any other notice that does not have its own template',
            'subject' => '{title}',
            'heading' => '{title}',
            'body' => "Hi {name},\n\n{body}",
            'button' => 'Open dashboard', 'vars' => ['name', 'title', 'body'],
        ],
    ];

    public const SAMPLE = [
        'name' => 'Demo Client', 'site' => '', 'order_no' => 'ORD-261204-A1B2C3', 'total' => '$149.00', 'status' => 'Processing',
        'note' => 'We started working on your order.', 'message' => 'This is an example message from our team.', 'document' => 'Passport copy',
        'amount' => '$50.00', 'deposit_no' => 'DEP-261204-X9Y8Z7', 'reason' => 'Bonus balance', 'ticket_no' => 'TKT-1042',
        'code' => '905 132', 'minutes' => '10', 'title' => 'Example notification', 'body' => 'This is how a general notice looks.', 'link' => '',
    ];

    public const DESIGN_DEFAULTS = [
        'brand_name' => '', 'logo_url' => '',
        'header_from' => '#6d2689', 'header_to' => '#e63e66', 'button_color' => '#f0782c',
        'signature' => 'The {site} team', 'footer_text' => 'You are receiving this email because you have an account at {site}.',
        'support_email' => '', 'from_name' => '',
    ];

    /* ---------------- settings ---------------- */

    public function design(array $override = []): array
    {
        $d = self::DESIGN_DEFAULTS;
        try {
            if (Schema::hasTable('app_settings')) {
                foreach (DB::table('app_settings')->where('key', 'like', 'email.%')->get() as $row) {
                    $k = substr($row->key, 6);
                    if (array_key_exists($k, $d) && $row->value !== null && $row->value !== '') {
                        $d[$k] = $row->value;
                    }
                }
            }
        } catch (\Throwable $e) {
        }
        foreach ($override as $k => $v) {
            if (array_key_exists($k, $d) && $v !== null && $v !== '') {
                $d[$k] = $v;
            }
        }
        $d['brand_name'] = $d['brand_name'] ?: config('app.name');
        $d['from_name'] = $d['from_name'] ?: config('app.name');
        $d['support_email'] = $d['support_email'] ?: (config('app.support_email') ?: config('mail.from.address'));
        if (! $d['logo_url'] && config('app.logo') && ! str_contains((string) config('app.logo'), 'logo-none')) {
            $logo = (string) config('app.logo');
            $d['logo_url'] = preg_match('#^https?://#', $logo) ? $logo : rtrim((string) config('app.url'), '/').'/'.ltrim($logo, '/');
        }

        return $d;
    }

    public function saveDesign(array $values): void
    {
        foreach (array_keys(self::DESIGN_DEFAULTS) as $k) {
            if (array_key_exists($k, $values)) {
                DB::table('app_settings')->updateOrInsert(['key' => 'email.'.$k], ['value' => (string) $values[$k]]);
            }
        }
    }

    /** Default template merged with any admin override. */
    public function template(string $key): array
    {
        $base = self::TEMPLATES[$key] ?? self::TEMPLATES['generic'];
        $t = ['key' => $key, 'name' => $base['name'], 'group' => $base['group'], 'when' => $base['when'], 'vars' => $base['vars'],
            'subject' => $base['subject'], 'heading' => $base['heading'], 'body' => $base['body'], 'button_text' => $base['button'],
            'is_enabled' => true, 'customised' => false];
        try {
            if (Schema::hasTable('email_templates') && ($row = DB::table('email_templates')->where('key', $key)->first())) {
                foreach (['subject', 'heading', 'body', 'button_text'] as $f) {
                    if ($row->{$f} !== null && $row->{$f} !== '') {
                        $t[$f] = $row->{$f};
                    }
                }
                $t['is_enabled'] = (bool) $row->is_enabled;
                $t['customised'] = true;
            }
        } catch (\Throwable $e) {
        }

        return $t;
    }

    /* ---------------- rendering ---------------- */

    public function sampleVars(): array
    {
        return array_merge(self::SAMPLE, ['site' => config('app.name'), 'link' => url('/dashboard')]);
    }

    /** @return array{subject:string,html:string,text:string} */
    public function render(string $key, array $vars, ?array $override = null, array $designOverride = []): array
    {
        $t = array_merge($this->template($key), array_filter($override ?? [], fn ($v) => $v !== null));

        return $this->compose($t['subject'], $t['heading'], $t['body'], (string) ($t['button_text'] ?? ''), $vars['link'] ?? url('/'), $vars + ['_tag' => $t['group'] ?? ''], $designOverride);
    }

    public function compose(string $subject, string $heading, string $body, string $buttonText, ?string $buttonUrl, array $vars, array $designOverride = []): array
    {
        $d = $this->design($designOverride);
        $vars = array_merge(['site' => config('app.name')], $vars);
        $fill = fn (string $s) => preg_replace_callback('/\{(\w+)\}/', fn ($m) => (string) ($vars[$m[1]] ?? ''), $s);

        $subject = trim($fill($subject));
        $heading = trim($fill($heading));
        $bodyText = trim($fill($body));
        $html = view('emails.layout', [
            'd' => $d, 'subject' => $subject, 'heading' => $heading,
            'bodyHtml' => $this->paragraphs($bodyText), 'button' => trim($fill($buttonText)), 'buttonUrl' => $buttonUrl,
            'signature' => trim($fill($d['signature'])), 'footer' => trim($fill($d['footer_text'])), 'tag' => (string) ($vars['_tag'] ?? 'Message'),
        ])->render();

        return ['subject' => $subject, 'html' => $html, 'text' => $heading."\n\n".strip_tags($bodyText).($buttonUrl ? "\n\n".$buttonUrl : '')];
    }

    private function paragraphs(string $text): string
    {
        $text = e($text);
        $text = preg_replace('/\*\*(.+?)\*\*/s', '<strong style="background:#faf3ee;color:#1f1a17;font-weight:700;padding:2px 8px;border-radius:6px;">$1</strong>', $text);
        $out = '';
        $prevColon = false;
        foreach (preg_split('/\R{2,}/', $text) as $p) {
            $p = trim($p);
            if ($p === '') {
                continue;
            }
            $plain = trim(strip_tags($p));
            if (preg_match('/^<strong[^>]*>([^<]{3,24})<\/strong>$/', $p, $m)) {
                // a paragraph that is only a short bold value (a code, an amount) becomes a highlight box
                $out .= '<div style="margin:6px 0 22px;padding:22px 16px;background:#faf3ee;border:1px solid #efe1d8;border-radius:14px;text-align:center;font-family:Consolas,Menlo,monospace;font-size:30px;font-weight:800;letter-spacing:6px;color:#1f1a17;">'.$m[1].'</div>';
            } elseif ($prevColon) {
                $out .= '<div style="margin:0 0 20px;padding:16px 18px;background:#faf3ee;border-left:4px solid #f0782c;border-radius:0 12px 12px 0;font-size:15px;line-height:1.7;color:#3f3a36;">'.nl2br($p, false).'</div>';
            } else {
                $out .= '<p style="margin:0 0 18px;font-size:15px;line-height:1.75;color:#3f3a36;">'.nl2br($p, false).'</p>';
            }
            $prevColon = str_ends_with($plain, ':');
        }

        return $out;
    }

    /* ---------------- sending ---------------- */

    /** Send a system template. Returns false if the template is switched off or sending failed. */
    public function sendTemplate(string $to, string $key, array $vars, ?string $link = null, array $attachments = []): bool
    {
        $t = $this->template($key);
        if (! $t['is_enabled']) {
            return false;
        }
        $vars['link'] = $link ? (str_starts_with($link, 'http') ? $link : url($link)) : url('/');
        $r = $this->render($key, $vars);

        return $this->deliver($to, $r['subject'], $r['html'], $r['text'], $key, $attachments);
    }

    public function sendCustom(string $to, string $subject, string $heading, string $body, string $buttonText, ?string $buttonUrl, array $vars = []): bool
    {
        $r = $this->compose($subject, $heading, $body, $buttonText, $buttonUrl ?: null, $vars);

        return $this->deliver($to, $r['subject'], $r['html'], $r['text'], 'custom');
    }

    /** $attachments = [['path' => absolute file path, 'name' => file name shown in the email], ...]. Skipped when missing or when the total is over 15 MB (the client can still download from the link). */
    public function deliver(string $to, string $subject, string $html, string $text, ?string $template = null, array $attachments = []): bool
    {
        $ok = true;
        $error = null;
        try {
            $from = $this->design()['from_name'];
            $files = array_values(array_filter($attachments, fn ($a) => ! empty($a['path']) && is_file($a['path'])));
            if (array_sum(array_map(fn ($a) => filesize($a['path']), $files)) > 15 * 1024 * 1024) {
                $files = [];
            }
            Mail::html($html, function ($m) use ($to, $subject, $text, $from, $files) {
                $m->to($to)->subject($subject)->from(config('mail.from.address'), $from);
                $m->text($text);
                foreach ($files as $a) {
                    $m->attach($a['path'], ['as' => $a['name'] ?? basename($a['path'])]);
                }
            });
        } catch (\Throwable $e) {
            $ok = false;
            $error = substr($e->getMessage(), 0, 500);
        }

        try {
            DB::table('email_logs')->insert(['to' => $to, 'subject' => $subject, 'status' => $ok ? 'sent' : 'failed', 'error' => $error, 'body' => $html, 'template' => $template, 'created_at' => now()]);
        } catch (\Throwable $e) {
            DB::table('email_logs')->insert(['to' => $to, 'subject' => $subject, 'status' => $ok ? 'sent' : 'failed', 'error' => $error, 'created_at' => now()]);
        }

        return $ok;
    }

    /** Recipients for a broadcast. */
    public function audience(string $which)
    {
        $q = User::query()->where('role', 'client')->where('status', 'active');

        return match ($which) {
            'with_orders' => $q->whereHas('orders'),
            'no_deposit' => $q->whereNotIn('id', \App\Models\Deposit::where('status', 'approved')->select('user_id')),
            default => $q,
        };
    }
}
