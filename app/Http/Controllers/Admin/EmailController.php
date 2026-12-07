<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Audit;
use App\Services\EmailService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class EmailController extends Controller
{
    public function __construct(private EmailService $mail) {}

    public function index()
    {
        $templates = collect(array_keys(EmailService::TEMPLATES))->map(fn ($k) => $this->mail->template($k))->groupBy('group');

        return view('admin.emails.index', ['groups' => $templates]);
    }

    public function edit(string $key)
    {
        abort_unless(isset(EmailService::TEMPLATES[$key]), 404);

        return view('admin.emails.edit', ['t' => $this->mail->template($key)]);
    }

    public function update(Request $r, string $key)
    {
        abort_unless(isset(EmailService::TEMPLATES[$key]), 404);
        $d = $r->validate([
            'subject' => 'required|max:190', 'heading' => 'required|max:190', 'body' => 'required|max:5000', 'button_text' => 'nullable|max:60',
        ]);
        DB::table('email_templates')->updateOrInsert(['key' => $key], $d + ['is_enabled' => $r->boolean('is_enabled'), 'updated_at' => now(), 'created_at' => now()]);
        Audit::log('email.template', 'email_template', 0, ['key' => $key]);

        return back()->with('status', 'Email template saved.');
    }

    public function reset(string $key)
    {
        abort_unless(isset(EmailService::TEMPLATES[$key]), 404);
        DB::table('email_templates')->where('key', $key)->delete();

        return redirect()->route('admin.emails.edit', $key)->with('status', 'Template reset to the default text.');
    }

    public function toggle(string $key)
    {
        abort_unless(isset(EmailService::TEMPLATES[$key]), 404);
        $t = $this->mail->template($key);
        DB::table('email_templates')->updateOrInsert(['key' => $key], ['is_enabled' => ! $t['is_enabled'], 'updated_at' => now(), 'created_at' => now()]);

        return back()->with('status', $t['name'].($t['is_enabled'] ? ' email turned off.' : ' email turned on.'));
    }

    /** Live preview: returns the rendered email HTML for the unsaved form values. */
    public function preview(Request $r)
    {
        $key = (string) $r->input('key', 'generic');
        $design = $r->only(array_keys(EmailService::DESIGN_DEFAULTS));
        $vars = $this->mail->sampleVars();

        if ($key === 'custom') {
            $out = $this->mail->compose((string) $r->input('subject', 'Subject'), (string) $r->input('heading', 'Heading'), (string) $r->input('body', ''),
                (string) $r->input('button_text', ''), $r->input('button_url') ?: url('/'), $vars + ['name' => 'Demo Client'], $design);
        } else {
            abort_unless(isset(EmailService::TEMPLATES[$key]), 404);
            $out = $this->mail->render($key, $vars, $r->only(['subject', 'heading', 'body', 'button_text']), $design);
        }

        return response($out['html'])->header('Content-Type', 'text/html; charset=UTF-8');
    }

    public function test(Request $r, string $key)
    {
        abort_unless(isset(EmailService::TEMPLATES[$key]), 404);
        $out = $this->mail->render($key, $this->mail->sampleVars(), $r->only(['subject', 'heading', 'body', 'button_text']));
        $ok = $this->mail->deliver($r->user()->email, '[Test] '.$out['subject'], $out['html'], $out['text'], $key);

        return back()->with('status', $ok ? 'Test email sent to '.$r->user()->email.' (also saved in the Email log).' : 'Sending failed. Check the Email log for the error.');
    }

    public function design()
    {
        return view('admin.emails.design', ['d' => $this->mail->design()]);
    }

    public function saveDesign(Request $r)
    {
        $d = $r->validate([
            'brand_name' => 'nullable|max:80', 'logo_url' => 'nullable|url|max:500',
            'header_from' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'], 'header_to' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'], 'button_color' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'signature' => 'nullable|max:120', 'footer_text' => 'nullable|max:300', 'support_email' => 'nullable|email|max:190', 'from_name' => 'nullable|max:80',
        ]);
        $this->mail->saveDesign($d);

        return back()->with('status', 'Email design saved. It applies to every email from now on.');
    }

    public function compose(Request $r)
    {
        return view('admin.emails.compose', [
            'counts' => [
                'all' => $this->mail->audience('all')->count(),
                'with_orders' => $this->mail->audience('with_orders')->count(),
                'no_deposit' => $this->mail->audience('no_deposit')->count(),
            ],
            'to' => $r->query('to'),
            'audience' => $r->query('audience', $r->filled('to') ? 'one' : 'all'),
        ]);
    }

    public function send(Request $r)
    {
        $d = $r->validate([
            'audience' => 'required|in:one,all,with_orders,no_deposit,test',
            'to' => 'required_if:audience,one|nullable|email',
            'subject' => 'required|max:190', 'heading' => 'required|max:190', 'body' => 'required|max:8000',
            'button_text' => 'nullable|max:60', 'button_url' => 'nullable|url|max:500',
        ]);
        @set_time_limit(0);

        if ($d['audience'] === 'test') {
            $recipients = collect([$r->user()]);
        } elseif ($d['audience'] === 'one') {
            $recipients = collect([User::where('email', $d['to'])->first() ?? (object) ['email' => $d['to'], 'name' => 'there']]);
        } else {
            $recipients = $this->mail->audience($d['audience'])->get();
        }

        $sent = 0;
        $failed = 0;
        foreach ($recipients as $u) {
            $ok = $this->mail->sendCustom($u->email, $d['subject'], $d['heading'], $d['body'], (string) ($d['button_text'] ?? ''), $d['button_url'] ?? null,
                ['name' => $u->name ?: 'there', 'site' => config('app.name')]);
            $ok ? $sent++ : $failed++;
        }
        Audit::log('email.send', 'email', 0, ['audience' => $d['audience'], 'sent' => $sent, 'failed' => $failed, 'subject' => $d['subject']]);

        $msg = $sent.' email'.($sent === 1 ? '' : 's').' sent'.($failed ? ', '.$failed.' failed (see Email log)' : '').'.';

        return redirect()->route('admin.emails.log')->with($failed && ! $sent ? 'error' : 'status', $msg);
    }

    public function log()
    {
        return view('admin.emails.log', ['logs' => DB::table('email_logs')->orderByDesc('id')->paginate(25)]);
    }

    public function logShow(int $id)
    {
        $row = DB::table('email_logs')->find($id);
        abort_unless($row, 404);
        $html = $row->body ?? '<p style="font-family:sans-serif;padding:24px;color:#64748b">No saved copy of this email (it was sent before the Email Center existed).</p>';

        return response($html)->header('Content-Type', 'text/html; charset=UTF-8')->header('Content-Security-Policy', "default-src 'none'; img-src * data:; style-src 'unsafe-inline'");
    }
}
