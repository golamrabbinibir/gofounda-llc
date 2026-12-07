<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    private const GROUPS = [
        'courses' => ['Online Courses & Training', ['course']],
        'digital' => ['Digital Products', ['digital', 'software', 'template', 'ebook', 'subscription']],
        'business' => ['Business & Marketing Services', ['service']],
        'llc' => ['LLC Formation Services', ['llc_package']],
    ];

    public function index(Request $r, ?string $group = null)
    {
        $title = 'All Products & Services';
        $q = Product::where('is_active', true)->with('category');

        if ($group && isset(self::GROUPS[$group])) {
            [$title, $types] = self::GROUPS[$group];
            $q->whereIn('type', $types);
        }
        if ($r->filled('type') && array_key_exists($r->type, Product::TYPES)) {
            $q->where('type', $r->type);
        }
        if ($r->filled('category')) {
            $q->whereHas('category', fn ($c) => $c->where('slug', $r->category));
        }
        if ($r->filled('q')) {
            $term = '%'.str_replace(['%', '_'], ['\%', '\_'], $r->q).'%';
            $q->where(fn ($w) => $w->where('title', 'like', $term)->orWhere('short_description', 'like', $term));
        }
        match ($r->sort) {
            'price_asc' => $q->orderBy('price'),
            'price_desc' => $q->orderByDesc('price'),
            default => $q->latest(),
        };

        return view('products.index', [
            'products' => $q->paginate(12)->withQueryString(),
            'title' => $title,
            'categories' => Category::where('is_active', true)->orderBy('sort_order')->get(),
            'group' => $group,
        ]);
    }

    public function show(Product $product)
    {
        abort_unless($product->is_active, 404);
        if ($product->type === 'llc_package' && \App\Support\Site::isLlc()) {
            return redirect()->route('llc.start', $product);
        }
        $product->load(['category', 'addons', 'formFields']);

        return view('products.show', [
            'product' => $product,
            'related' => Product::where('is_active', true)->where('category_id', $product->category_id)->whereKeyNot($product->id)->take(4)->get(),
        ]);
    }
}
