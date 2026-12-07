<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/** Lets the owner upload the site logo from the admin panel (no files, no .env). */
class BrandingController extends Controller
{
    private const EXT = ['png', 'jpg', 'jpeg', 'webp'];

    private function clear(): void
    {
        $disk = Storage::disk('public');
        foreach (self::EXT as $e) {
            $disk->delete('branding/logo.'.$e);
        }
    }

    public function index()
    {
        return view('admin.branding');
    }

    public function store(Request $r)
    {
        $r->validate(['logo' => ['required', 'file', 'mimes:png,jpg,jpeg,webp', 'max:2048']], [
            'logo.mimes' => 'Please upload a PNG, JPG or WEBP image.',
            'logo.max' => 'The logo must be under 2 MB.',
        ]);

        $this->clear();
        $ext = strtolower($r->file('logo')->getClientOriginalExtension() ?: 'png');
        $ext = in_array($ext, self::EXT, true) ? $ext : 'png';
        Storage::disk('public')->putFileAs('branding', $r->file('logo'), 'logo.'.$ext);

        return back()->with('status', 'Logo updated. It now shows on the whole site.');
    }

    public function destroy()
    {
        $this->clear();

        return back()->with('status', 'Logo removed. The site name is shown as text again.');
    }
}
