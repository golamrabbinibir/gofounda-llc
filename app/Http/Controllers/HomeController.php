<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\ContactMessage;
use App\Models\Faq;
use App\Models\Page;
use App\Models\Product;
use App\Services\NotificationService;
use App\Support\Site;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    public const SHOW_GROUPS = [
        'digital' => ['Digital Products', ['digital', 'software', 'template', 'ebook', 'subscription']],
        'services' => ['Services', ['service']],
        'llc' => ['LLC Formation', ['llc_package']],
    ];

    public function home(Request $r)
    {
        // LLC & Bank storefront: the LLC page is the front page.
        if (Site::isLlc()) {
            return app(LlcSiteController::class)->home();
        }

        // Categories the admin chose to show on the front page (Admin -> Categories -> "Home page").
        $cats = Category::where('is_active', true)
            ->when(\Illuminate\Support\Facades\Schema::hasColumn('categories', 'show_on_home'), fn ($q) => $q->where('show_on_home', true))
            ->orderBy('sort_order')->get();
        $active = $cats->firstWhere('slug', (string) $r->query('cat'));

        $q = Product::where('is_active', true)->with('category')
            ->whereIn('category_id', $active ? [$active->id] : $cats->pluck('id')->all())
            ->orderByRaw("case when category_id in (select id from categories where slug in ('tiktok-agency-accounts','facebook-meta-services')) then 0 else 1 end")
            ->orderBy('id');

        return view('home', [
            'products' => $q->get(),
            'cats' => $cats,
            'counts' => Product::where('is_active', true)->whereIn('category_id', $cats->pluck('id'))->selectRaw('category_id, count(*) c')->groupBy('category_id')->pluck('c', 'category_id'),
            'activeCat' => $active,
            'llc' => Product::where('is_active', true)->where('type', 'llc_package')->orderBy('price')->take(3)->get(),
        ]);
    }

    /** All categories (also the ones hidden from the home page). */
    public function categories()
    {
        $cats = Category::where('is_active', true)->orderBy('sort_order')
            ->withCount(['products as products_count' => fn ($q) => $q->where('is_active', true)])
            ->withMin(['products as from_price' => fn ($q) => $q->where('is_active', true)], 'price')
            ->get()->filter(fn ($c) => $c->products_count > 0)->values();

        return view('pages.categories', ['cats' => $cats]);
    }

    public function category(string $slug)
    {
        $cat = Category::where('is_active', true)->where('slug', $slug)->firstOrFail();

        return view('pages.category', [
            'cat' => $cat,
            'products' => Product::where('is_active', true)->where('category_id', $cat->id)->with('category')->orderBy('price')->get(),
            'others' => Category::where('is_active', true)->whereKeyNot($cat->id)->orderBy('sort_order')->get(),
        ]);
    }

    /** Dedicated Business Bank Account page. */
    public function bank()
    {
        abort_unless(Site::hasLlc(), 404);
        $cat = Category::where('slug', 'us-banking-services')->first();

        return view('pages.bank', [
            'packages' => $cat ? Product::where('is_active', true)->where('category_id', $cat->id)->orderBy('price')->get() : collect(),
            // Stripe set-up and tax services are sold from the Business Bank page.
            'extras' => Product::where('is_active', true)->whereIn('category_id', Category::whereIn('slug', ['stripe-payment-setup', 'itin-tax-services'])->pluck('id'))->orderBy('price')->get(),
            'faqs' => Faq::orderBy('sort_order')->take(6)->get(),
        ]);
    }

    /** Dedicated LLC formation page. */
    public function llc()
    {
        abort_unless(Site::hasLlc(), 404);
        return view('pages.llc', [
            'packages' => Product::llcPackages()->with('category')->orderBy('price')->get(),
            'states' => config('llc_states', []),
            'faqs' => Faq::orderBy('sort_order')->take(6)->get(),
        ]);
    }

    public function page(string $slug)
    {
        return view('pages.show', ['page' => Page::where('slug', $slug)->firstOrFail()]);
    }

    public function faq() { return view('pages.faq', ['faqs' => Faq::orderBy('sort_order')->get()]); }

    public function about() { return view('pages.about'); }

    public function pricing()
    {
        return view('pages.pricing', [
            'llc' => Product::where('is_active', true)->where('type', 'llc_package')->orderBy('price')->get(),
            'services' => Product::where('is_active', true)->where('type', 'service')->orderBy('price')->get(),
        ]);
    }

    public function contact() { return view('pages.contact'); }

    public function contactSend(Request $r, NotificationService $n)
    {
        $d = $r->validate(['name' => 'required|max:120', 'email' => 'required|email|max:190', 'subject' => 'nullable|max:190', 'message' => 'required|max:5000']);
        ContactMessage::create($d);
        $n->notifyAdmins('contact', 'New contact message', $d['name'].': '.($d['subject'] ?? ''), '/admin');

        return back()->with('status', 'Thanks! We received your message and will reply soon.');
    }
}
