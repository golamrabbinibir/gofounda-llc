<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\DownloadGrant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class DownloadController extends Controller
{
    public function index(Request $r)
    {
        return view('client.downloads', [
            'grants' => DownloadGrant::where('user_id', $r->user()->id)->with(['file', 'order'])->latest('id')->paginate(15),
        ]);
    }

    /**
     * Files live on a private disk (never web-accessible). Every download is
     * authorised here: owner, not revoked, not expired, under the limit.
     */
    public function get(Request $r, DownloadGrant $grant)
    {
        abort_unless($grant->user_id === $r->user()->id, 404);

        $ok = DB::transaction(function () use ($grant, $r) {
            $g = DownloadGrant::whereKey($grant->id)->lockForUpdate()->first();
            if (! $g->isUsable()) {
                return false;
            }
            $g->increment('downloads_used');
            $g->logs()->create(['user_id' => $r->user()->id, 'ip_address' => $r->ip(), 'user_agent' => substr((string) $r->userAgent(), 0, 250)]);

            return true;
        });

        if (! $ok) {
            return back()->withErrors(['download' => 'This download link has expired, was revoked, or reached its limit. Contact support if you need access again.']);
        }

        $file = $grant->file;
        abort_unless(Storage::exists($file->stored_path), 404);

        return Storage::download($file->stored_path, $file->original_name);
    }
}
