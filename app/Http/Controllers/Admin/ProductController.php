<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductAddon;
use App\Models\ProductFile;
use App\Models\ServiceFormField;
use App\Services\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ProductController extends Controller
{
    public function index(Request $r)
    {
        $category = $r->filled('category') ? Category::findOrFail($r->category) : null;
        $browse = ! $category && ! $r->filled('q') && ! $r->boolean('all');

        return view('admin.products.index', [
            'browse' => $browse,
            'category' => $category,
            'categories' => $browse ? Category::withCount(['products', 'products as active_count' => fn ($q) => $q->where('is_active', true)])->orderBy('sort_order')->orderBy('name')->get() : collect(),
            'totals' => ['all' => Product::count(), 'active' => Product::where('is_active', true)->count()],
            'products' => $browse ? null : Product::with('category')
                ->when($category, fn ($q) => $q->where('category_id', $category->id))
                ->when($r->filled('q'), fn ($q) => $q->where('title', 'like', '%'.$r->q.'%'))
                ->latest()->paginate(20)->withQueryString(),
        ]);
    }

    public function create(Request $r)
    {
        return view('admin.products.form', ['product' => new Product(['is_active' => true, 'category_id' => $r->query('category')]), 'categories' => Category::orderBy('name')->get()]);
    }

    private function rules(?int $id = null): array
    {
        return [
            'category_id' => 'required|exists:categories,id',
            'type' => 'required|in:'.implode(',', array_keys(Product::TYPES)),
            'title' => 'required|max:190',
            'short_description' => 'nullable|max:400',
            'description' => 'nullable|max:20000',
            'price' => 'nullable|numeric|min:0|max:1000000',
            'plans' => 'nullable|array|max:20',
            'plans.*.label' => 'nullable|string|max:80',
            'plans.*.days' => 'nullable|integer|min:1|max:3650',
            'plans.*.price' => 'nullable|numeric|min:0|max:1000000',
            'compare_price' => 'nullable|numeric|min:0|max:1000000',
            'features_text' => 'nullable|max:5000',
            'delivery_info' => 'nullable|max:255',
            'processing_time' => 'nullable|max:120',
            'stock' => 'nullable|integer|min:0',
            'download_limit' => 'nullable|integer|min:1',
            'download_expiry_days' => 'nullable|integer|min:1',
            'meta_title' => 'nullable|max:190',
            'meta_description' => 'nullable|max:255',
            'thumbnail' => 'nullable|image|max:4096',
            'stock_items_text' => 'nullable|max:200000',
            'sell_mode' => 'required|in:stock,preorder,service,file',
        ];
    }

    private function payload(Request $r, array $d): array
    {
        $d['features'] = collect(preg_split('/\R/', (string) ($d['features_text'] ?? '')))->map('trim')->filter()->values()->all();
        unset($d['features_text'], $d['thumbnail'], $d['stock_items_text'], $d['plans']);
        $mode = $d['sell_mode'] ?? 'service';
        unset($d['sell_mode']);
        if (in_array($d['type'] ?? '', ['ip', 'esim'], true) && $mode === 'file') {
            $mode = 'stock'; // IPs and eSIMs are delivered from uploaded stock
        }
        $plans = $this->cleanPlans($r);
        if ($plans) {
            $d['price'] = collect($plans)->min('price');
        } elseif (! isset($d['price']) || $d['price'] === '') {
            throw \Illuminate\Validation\ValidationException::withMessages(['price' => 'Enter a price, or add at least one plan below.']);
        }
        $d['auto_deliver'] = in_array($mode, ['stock', 'preorder'], true);
        $d['allow_preorder'] = $mode === 'preorder';
        $d['collect_info'] = $mode === 'service';
        $d['is_featured'] = $r->boolean('is_featured');
        $d['is_active'] = $r->boolean('is_active');
        foreach (['stock', 'download_limit', 'download_expiry_days', 'compare_price'] as $k) {
            if (array_key_exists($k, $d) && $d[$k] === '') {
                $d[$k] = null;
            }
        }

        return $d;
    }

    /** Plans = durations with their own price (e.g. IP: 1 day / 7 days / 1 month). */
    private function cleanPlans(Request $r): array
    {
        $out = [];
        foreach ((array) $r->input('plans', []) as $i => $row) {
            $label = trim((string) ($row['label'] ?? ''));
            if ($label === '' || ! isset($row['price']) || $row['price'] === '') {
                continue;
            }
            $out[] = ['label' => $label, 'days' => ($row['days'] ?? '') === '' ? null : (int) $row['days'], 'price' => round((float) $row['price'], 2), 'sort' => count($out)];
        }

        return $out;
    }

    private function syncPlans(Product $product, Request $r): void
    {
        if (! \Illuminate\Support\Facades\Schema::hasTable('product_plans')) {
            return;
        }
        $product->plans()->delete();
        foreach ($this->cleanPlans($r) as $plan) {
            $product->plans()->create($plan);
        }
    }

    public function store(Request $r)
    {
        $d = $this->payload($r, $r->validate($this->rules()));
        $d['slug'] = $this->uniqueSlug($d['title']);
        $d['created_by'] = $r->user()->id;
        if ($r->hasFile('thumbnail')) {
            $d['thumbnail'] = $r->file('thumbnail')->store('thumbnails', 'public');
        }
        $p = Product::create($d);
        $this->syncPlans($p, $r);
        $this->addStockItems($p, (string) $r->input('stock_items_text'));
        Audit::log('product.create', 'product', $p->id);

        return redirect()->route('admin.products.edit', $p)->with('status', 'Product created. Now add files, add-ons or form fields below.');
    }

    public function edit(Product $product)
    {
        return view('admin.products.form', [
            'product' => $product->load(['files', 'addons', 'formFields']),
            'categories' => Category::orderBy('name')->get(),
        ]);
    }

    public function update(Request $r, Product $product)
    {
        $d = $this->payload($r, $r->validate($this->rules($product->id)));
        if ($r->hasFile('thumbnail')) {
            if ($product->thumbnail) {
                Storage::disk('public')->delete($product->thumbnail);
            }
            $d['thumbnail'] = $r->file('thumbnail')->store('thumbnails', 'public');
        }
        $product->update($d);
        $this->syncPlans($product, $r);
        $this->addStockItems($product, (string) $r->input('stock_items_text'));
        Audit::log('product.update', 'product', $product->id);

        return back()->with('status', 'Product saved.');
    }

    public function destroy(Product $product)
    {
        if ($product->orderItemsExist()) {
            $product->update(['is_active' => false]);

            return back()->with('status', 'This product has orders, so it was deactivated instead of deleted.');
        }
        foreach ($product->files as $f) {
            Storage::delete($f->stored_path);
        }
        Audit::log('product.delete', 'product', $product->id, ['title' => $product->title]);
        $product->delete();

        return redirect()->route('admin.products.index')->with('status', 'Product deleted.');
    }

    public function uploadFile(Request $r, Product $product)
    {
        $r->validate(['file' => 'required|file|max:512000|mimes:zip,rar,7z,pdf,epub,txt,csv,json,doc,docx,xls,xlsx,ppt,pptx,mp4,mp3,png,jpg,jpeg,psd,ai,svg']);
        $f = $r->file('file');
        $path = $f->store('products/'.$product->id); // private disk, random name
        ProductFile::create([
            'product_id' => $product->id,
            'original_name' => $f->getClientOriginalName(),
            'stored_path' => $path,
            'size' => $f->getSize(),
            'mime' => $f->getClientMimeType(),
            'sha256' => hash_file('sha256', Storage::path($path)),
        ]);

        return back()->with('status', 'File uploaded to private storage.');
    }

    public function deleteFile(Product $product, ProductFile $file)
    {
        abort_unless($file->product_id === $product->id, 404);
        Storage::delete($file->stored_path);
        $file->delete();

        return back()->with('status', 'File removed.');
    }

    public function addAddon(Request $r, Product $product)
    {
        $d = $r->validate(['title' => 'required|max:190', 'price' => 'required|numeric|min:0|max:100000']);
        $product->addons()->create($d);

        return back()->with('status', 'Add-on added.');
    }

    public function deleteAddon(Product $product, ProductAddon $addon)
    {
        abort_unless($addon->product_id === $product->id, 404);
        $addon->delete();

        return back();
    }

    public function addField(Request $r, Product $product)
    {
        $d = $r->validate([
            'label' => 'required|max:120',
            'type' => 'required|in:text,textarea,select,email,number',
            'options_text' => 'nullable|max:1000',
            'is_required' => 'nullable',
        ]);
        $product->formFields()->create([
            'label' => $d['label'],
            'name' => Str::slug($d['label'], '_').'_'.Str::lower(Str::random(3)),
            'type' => $d['type'],
            'options' => $d['type'] === 'select' ? collect(explode(',', (string) $d['options_text']))->map('trim')->filter()->values()->all() : null,
            'is_required' => $r->boolean('is_required'),
            'sort_order' => ($product->formFields()->max('sort_order') ?? 0) + 1,
        ]);

        return back()->with('status', 'Form field added.');
    }

    public function deleteField(Product $product, ServiceFormField $field)
    {
        abort_unless($field->product_id === $product->id, 404);
        $field->delete();

        return back();
    }

    /** One delivery item per non-empty line (e.g. login details / link). Stored encrypted. */
    public function uploadStock(Request $r, Product $product)
    {
        $r->validate(['stock_file' => 'required|file|max:10240|mimes:xlsx,csv,txt']);
        $file = $r->file('stock_file');

        try {
            $rows = \App\Support\SpreadsheetReader::rows($file->getRealPath(), $file->getClientOriginalExtension());
        } catch (\Throwable $e) {
            return back()->withErrors(['stock_file' => $e->getMessage()]);
        }

        if ($r->boolean('has_header') && $rows) {
            array_shift($rows);
        }

        // Each row = one stock item. Several columns in a row are joined with " | " (e.g. email | password | recovery).
        $existing = [];
        foreach ($product->stockItems()->get() as $it) {
            $existing[$it->content] = true;
        }

        $added = 0;
        $dupes = 0;
        foreach ($rows as $row) {
            $cells = array_filter($row, fn ($c) => $c !== '');
            if (! $cells) {
                continue;
            }
            $line = implode(' | ', $cells);
            if (isset($existing[$line])) {
                $dupes++;
                continue;
            }
            $existing[$line] = true;
            $product->stockItems()->create(['content' => $line]);
            $added++;
        }

        $left = $product->stockItems()->whereNull('order_id')->count();
        Audit::log('product.stock_upload', 'product', $product->id, ['added' => $added, 'duplicates' => $dupes]);

        $msg = $added.' stock item'.($added === 1 ? '' : 's').' added'.($dupes ? ', '.$dupes.' duplicate'.($dupes === 1 ? '' : 's').' skipped' : '').'. Stock available now: '.$left.'.';

        return back()->with('status', $added ? $msg : 'No new items found in the file. '.$msg);
    }

    public function stockTemplate()
    {
        return response()->streamDownload(function () {
            echo "\xEF\xBB\xBF";
            echo "item\r\nemail1@example.com | password1\r\nemail2@example.com | password2\r\nhttps://link-or-code-3\r\n";
        }, 'stock-template.csv', ['Content-Type' => 'text/csv']);
    }

    private function addStockItems(Product $p, string $text): void
    {
        foreach (preg_split('/\R/', $text) as $line) {
            if (trim($line) !== '') {
                $p->stockItems()->create(['content' => trim($line)]);
            }
        }
    }

    private function uniqueSlug(string $title): string
    {
        $base = Str::slug($title) ?: 'product';
        $slug = $base;
        $i = 2;
        while (Product::where('slug', $slug)->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }
}
