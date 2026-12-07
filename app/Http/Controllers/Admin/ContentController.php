<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Faq;
use App\Models\Page;
use Illuminate\Http\Request;

class ContentController extends Controller
{
    public function pages() { return view('admin.pages', ['pages' => Page::orderBy('title')->get(), 'faqs' => Faq::orderBy('sort_order')->get()]); }

    public function updatePage(Request $r, Page $page)
    {
        $d = $r->validate(['title' => 'required|max:190', 'content' => 'required|max:50000']);
        $page->update($d);

        return back()->with('status', 'Page saved.');
    }

    public function storeFaq(Request $r)
    {
        $d = $r->validate(['question' => 'required|max:255', 'answer' => 'required|max:3000']);
        Faq::create($d + ['sort_order' => (Faq::max('sort_order') ?? 0) + 1]);

        return back()->with('status', 'FAQ added.');
    }

    public function deleteFaq(Faq $faq)
    {
        $faq->delete();

        return back();
    }
}
