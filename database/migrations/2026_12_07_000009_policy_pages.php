<?php

use App\Models\Page;
use Illuminate\Database\Migrations\Migration;

/** Real Privacy Policy, Terms and Refund Policy. Pages you already edited by hand are left alone. */
return new class extends Migration
{
    public function up(): void
    {
        foreach (config('llc_policies') as $slug => [$title, $content]) {
            $page = Page::where('slug', $slug)->first();
            if (! $page) {
                Page::create(['slug' => $slug, 'title' => $title, 'content' => $content]);
            } elseif (str_contains((string) $page->content, 'Replace this placeholder') || mb_strlen((string) $page->content) < 600) {
                $page->update(['title' => $title, 'content' => $content]);
            }
        }
    }

    public function down(): void
    {
    }
};
