<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;


#[\Illuminate\Database\Eloquent\Attributes\ScopedBy([\App\Models\Scopes\SiteScope::class])]
class Product extends Model
{
    protected $fillable = ['category_id', 'type', 'title', 'slug', 'short_description', 'description', 'price', 'compare_price', 'thumbnail', 'features', 'delivery_info', 'processing_time', 'stock', 'download_limit', 'download_expiry_days', 'is_featured', 'is_active', 'meta_title', 'meta_description', 'created_by', 'auto_deliver', 'allow_preorder', 'collect_info', 'ask_state'];

    public const FILE_TYPES = ['digital', 'course', 'software', 'template', 'ebook'];
    public const SERVICE_TYPES = ['service', 'llc_package'];
    public const TYPES = ['digital' => 'Digital Product', 'course' => 'Online Course', 'software' => 'Software & Tool', 'template' => 'Website Template', 'ebook' => 'E-book & Guide', 'subscription' => 'Subscription', 'ip' => 'IP / Proxy', 'esim' => 'USA eSIM', 'service' => 'Business & Marketing Service', 'llc_package' => 'LLC Formation Package'];

    protected function casts(): array
    {
        return ['features' => 'array', 'is_featured' => 'boolean', 'is_active' => 'boolean', 'auto_deliver' => 'boolean', 'allow_preorder' => 'boolean', 'collect_info' => 'boolean', 'ask_state' => 'boolean', 'price' => 'decimal:2', 'compare_price' => 'decimal:2'];
    }

    /** The LLC formation packages shown in the pricing grid (not the single services that used to share this type). */
    public function scopeLlcPackages($q)
    {
        return $q->where('is_active', true)->where('type', 'llc_package')
            ->whereNotIn('slug', ['registered-agent-service-1-year', 'ein-application-service', 'llc-annual-report-renewal', 'wyoming-llc-formation', 'delaware-llc-formation', 'new-mexico-llc-formation', 'llc-ein-us-bank-account-bundle']);
    }

    public function plans() { return $this->hasMany(ProductPlan::class)->orderBy('sort')->orderBy('days')->orderBy('price'); }
    /** True when the plans table exists (safe before the migration has been run) and this product has plans. */
    public function hasPlans(): bool
    {
        static $ready = null;
        $ready ??= \Illuminate\Support\Facades\Schema::hasTable('product_plans');

        return $ready && $this->plans->isNotEmpty();
    }
    public function category() { return $this->belongsTo(Category::class); }
    public function files() { return $this->hasMany(ProductFile::class); }
    public function addons() { return $this->hasMany(ProductAddon::class); }
    public function formFields() { return $this->hasMany(ServiceFormField::class)->orderBy('sort_order'); }

    public function orderItemsExist(): bool { return \App\Models\OrderItem::where('product_id', $this->id)->exists(); }
    public function isServiceType(): bool { return in_array($this->type, self::SERVICE_TYPES, true); }
    public function typeLabel(): string { return self::TYPES[$this->type] ?? $this->type; }
    /** Nothing is asked before paying: every product collects its details on the order page after purchase. */
    public function orderFormFields() { return collect(); }
    public const LLC_RECOMMENDED = ['us-business-bank-account-opening', 'itin-application-service', 'usa-physical-resident-address-1-year'];

    public static function recommendedForLlc()
    {
        return static::where('is_active', true)->whereIn('slug', self::LLC_RECOMMENDED)->get()
            ->sortBy(fn ($p) => array_search($p->slug, self::LLC_RECOMMENDED))->values();
    }

    public function stockItems() { return $this->hasMany(StockItem::class); }
    /** Stock shown to customers: available stock items if the admin uses them, otherwise the stock number (null = unlimited). */
    public function stockCount(): ?int { return ($this->auto_deliver || $this->stockItems()->exists()) ? $this->stockItems()->whereNull('order_id')->count() : $this->stock; }
    /** How this product is sold: stock (Excel, instant) | preorder | service (order + client info) | file (download). */
    public function mode(): string
    {
        if ($this->allow_preorder) { return 'preorder'; }
        if ($this->auto_deliver) { return 'stock'; }
        if ($this->collect_info || $this->isServiceType()) { return 'service'; }

        return 'file';
    }
    public const MODES = ['stock' => 'Ready stock', 'preorder' => 'Pre-order', 'service' => 'Order service', 'file' => 'File download'];
    public function inStock(): bool { $c = $this->stockCount(); return $c === null || $c > 0; }
    public function canOrder(): bool { return $this->inStock() || $this->allow_preorder; }
    public function isPreorder(): bool { return ! $this->inStock() && $this->allow_preorder; }
    /** Real photo if uploaded, otherwise an auto-generated cover so every product always shows a picture. */
    public function coverUrl(): string
    {
        if ($this->thumbnail) { return asset('storage/'.$this->thumbnail); }

        $pal = [
            'digital' => ['#7c3aed', '#c084fc', '🛍️'], 'course' => ['#0ea5e9', '#6366f1', '🎓'], 'software' => ['#059669', '#14b8a6', '💻'],
            'template' => ['#e11d48', '#fb7185', '🎨'], 'ebook' => ['#f59e0b', '#f97316', '📘'], 'subscription' => ['#6d28d9', '#ec4899', '🔁'], 'ip' => ['#0e7490', '#22d3ee', '🌐'], 'esim' => ['#0f766e', '#34d399', '📶'],
            'service' => ['#9b3dbd', '#e63e66', '🚀'], 'llc_package' => ['#1e3a8a', '#7c3aed', '🏢'],
        ];
        if (str_contains(mb_strtolower($this->title), 'business manager')) { return $this->businessManagerCover(); }
        if (str_contains(mb_strtolower($this->title), 'tiktok')) { return $this->tiktokAdsCover(); }
        [$a, $b, $emoji] = $pal[$this->type] ?? ['#9b3dbd', '#e63e66', '📦'];
        $icon = $this->category?->icon ?: $emoji;
        // Topic-matched cover: pick the picture by what the product actually is.
        $t = mb_strtolower($this->title);
        $topics = [
            'tiktok' => ['🎵', '#111827', '#ec4899'], 'esim' => ['📶', '#0f766e', '#34d399'], 'proxy' => ['🌐', '#0e7490', '#22d3ee'], 'stripe' => ['💳', '#4f46e5', '#818cf8'], 'itin' => ['🪪', '#0f766e', '#2dd4bf'],
            'address' => ['📍', '#0369a1', '#38bdf8'], 'bank' => ['🏦', '#1e3a8a', '#3b82f6'], 'debit' => ['💳', '#1e3a8a', '#3b82f6'],
            'suspension' => ['🛠️', '#b45309', '#f59e0b'], 'recovery' => ['🔓', '#b45309', '#f59e0b'], 'appeal' => ['⚖️', '#7c2d12', '#fb923c'],
            'unverified' => ['📊', '#1d4ed8', '#60a5fa'], 'verification' => ['✅', '#047857', '#34d399'], 'verified' => ['✅', '#047857', '#34d399'], 'business manager' => ['📊', '#1d4ed8', '#60a5fa'],
            'facebook' => ['📘', '#1d4ed8', '#60a5fa'], 'meta' => ['📘', '#1d4ed8', '#60a5fa'], 'llc' => ['🏢', '#6d28d9', '#a78bfa'],
            'ads' => ['📣', '#be123c', '#fb7185'], 'ad account' => ['📣', '#be123c', '#fb7185'], 'website' => ['🌐', '#0e7490', '#22d3ee'],
        ];
        foreach ($topics as $kw => [$em, $c1, $c2]) {
            if (str_contains($t, $kw)) { [$icon, $a, $b] = [$em, $c1, $c2]; break; }
        }
        $words = preg_split('/\s+/u', trim($this->title)) ?: [];
        $lines = ['', ''];
        $i = 0;
        foreach ($words as $w) {
            if (mb_strlen(trim($lines[$i].' '.$w)) > 20 && $i < 1) { $i++; }
            $lines[$i] = trim($lines[$i].' '.$w);
        }
        $lines = array_map(fn ($l) => htmlspecialchars(mb_strlen($l) > 24 ? mb_substr($l, 0, 23).'…' : $l, ENT_XML1), $lines);
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 800 600"><defs><linearGradient id="g" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="'.$a.'"/><stop offset="1" stop-color="'.$b.'"/></linearGradient></defs>'
            .'<rect width="800" height="600" fill="url(#g)"/><circle cx="680" cy="90" r="190" fill="#fff" opacity=".10"/><circle cx="90" cy="540" r="150" fill="#fff" opacity=".10"/><circle cx="400" cy="300" r="120" fill="#fff" opacity=".14"/>'
            .'<text x="400" y="335" font-size="150" text-anchor="middle">'.htmlspecialchars($icon, ENT_XML1).'</text>'
            .'<text x="400" y="455" font-family="Arial,Helvetica,sans-serif" font-size="38" font-weight="700" fill="#fff" text-anchor="middle">'.$lines[0].'</text>'
            .'<text x="400" y="505" font-family="Arial,Helvetica,sans-serif" font-size="38" font-weight="700" fill="#fff" text-anchor="middle">'.$lines[1].'</text>'
            .'</svg>';

        return 'data:image/svg+xml;charset=utf-8,'.rawurlencode($svg);
    }
    /** Business-information style cover for Business Manager products (generic placeholder details, no real company data). */
    private function businessManagerCover(): string
    {
        $t = mb_strtolower($this->title);
        $verified = ! str_contains($t, 'unverified');
        $ok = $verified ? '#22a447' : '#9ca3af';
        $word = $verified ? 'Verified' : 'Not verified';
        $pg = str_contains($t, 'page verified') ? '<rect x="60" y="470" width="190" height="26" rx="13" fill="#e0f2fe"/><text x="155" y="488" font-size="14" font-weight="700" fill="#0369a1" text-anchor="middle" font-family="Arial,sans-serif">PAGE VERIFIED</text>' : '';
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 800 600" font-family="Arial,Helvetica,sans-serif"><rect width="800" height="600" fill="#f0f2f5"/>'
            .'<rect x="30" y="30" width="740" height="150" rx="16" fill="#fff"/>'
            .'<rect x="60" y="62" width="110" height="86" rx="12" fill="#eef0f4"/><text x="115" y="114" font-size="38" text-anchor="middle">🏢</text>'
            .'<text x="200" y="88" font-size="30" font-weight="700" fill="#111827">Your Business Name</text>'
            .'<text x="200" y="124" font-size="20" fill="#374151">Business Manager ID: <tspan fill="#cbd0d8">●●●●●●●●●●●●</tspan></text>'
            .'<text x="200" y="154" font-size="20" fill="#374151">Primary Page: <tspan fill="#1d4ed8">Your Business Page</tspan></text>'
            .'<rect x="30" y="200" width="740" height="370" rx="16" fill="#fff"/>'
            .'<text x="60" y="246" font-size="26" font-weight="700" fill="#111827">Business Details</text>'
            .'<text x="60" y="288" font-size="17" font-weight="700" fill="#111827">Legal Name of Business</text><rect x="60" y="298" width="230" height="12" rx="6" fill="#e5e7eb"/>'
            .'<text x="60" y="344" font-size="17" font-weight="700" fill="#111827">Address</text><rect x="60" y="354" width="260" height="12" rx="6" fill="#e5e7eb"/><rect x="60" y="376" width="180" height="12" rx="6" fill="#e5e7eb"/>'
            .'<text x="60" y="424" font-size="17" font-weight="700" fill="#111827">Website</text><rect x="60" y="434" width="200" height="12" rx="6" fill="#e5e7eb"/>'
            .'<rect x="360" y="270" width="390" height="250" rx="14" fill="#fff" stroke="#4a90c8" stroke-width="5"/>'
            .'<text x="390" y="338" font-size="32" font-weight="800" fill="#111827">Business Verification Status</text>'
            .'<circle cx="408" cy="412" r="24" fill="'.$ok.'"/><path d="M396 412 l9 9 l17 -19" stroke="#fff" stroke-width="6" fill="none" stroke-linecap="round" stroke-linejoin="round"/>'
            .'<text x="450" y="425" font-size="44" font-weight="600" fill="#111827">'.$word.'</text>'
            .'<text x="390" y="490" font-size="24" fill="#9ca3af">'.e(config('app.name')).' · Ready to use</text>'
            .$pg.'</svg>';

        return 'data:image/svg+xml;charset=utf-8,'.rawurlencode($svg);
    }
    /** Ads-manager style cover for TikTok ad account products (generic dashboard look, no third-party logo). */
    private function tiktokAdsCover(): string
    {
        $words = preg_split('/\s+/u', trim($this->title)) ?: [];
        $lines = ['', ''];
        $i = 0;
        foreach ($words as $w) {
            if (mb_strlen(trim($lines[$i].' '.$w)) > 26 && $i < 1) { $i++; }
            $lines[$i] = trim($lines[$i].' '.$w);
        }
        $lines = array_map(fn ($l) => htmlspecialchars(mb_strlen($l) > 30 ? mb_substr($l, 0, 29).'…' : $l, ENT_XML1), $lines);
        $bars = '';
        foreach ([60, 95, 80, 130, 110, 160, 145] as $k => $h) {
            $bars .= '<rect x="'.(430 + $k * 46).'" y="'.(500 - $h).'" width="30" height="'.$h.'" rx="6" fill="'.($k % 2 ? '#ff2d55' : '#25f4ee').'"/>';
        }
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 800 600" font-family="Arial,Helvetica,sans-serif"><defs><linearGradient id="t" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#0b0b12"/><stop offset="1" stop-color="#1f1330"/></linearGradient></defs>'
            .'<rect width="800" height="600" fill="url(#t)"/><circle cx="700" cy="70" r="170" fill="#ff2d55" opacity=".16"/><circle cx="80" cy="560" r="170" fill="#25f4ee" opacity=".14"/>'
            .'<rect x="40" y="40" width="720" height="70" rx="16" fill="#fff" opacity=".08"/>'
            .'<circle cx="82" cy="75" r="20" fill="#25f4ee"/><circle cx="92" cy="75" r="20" fill="#ff2d55" opacity=".85"/>'
            .'<text x="130" y="84" font-size="26" font-weight="700" fill="#fff">Ads Manager</text>'
            .'<rect x="610" y="58" width="120" height="34" rx="17" fill="#22c55e"/><text x="670" y="81" font-size="18" font-weight="700" fill="#fff" text-anchor="middle">Active</text>'
            .'<rect x="40" y="140" width="340" height="360" rx="20" fill="#fff" opacity=".08"/>'
            .'<text x="66" y="190" font-size="20" fill="#cbd5e1">Ad account</text>'
            .'<text x="66" y="236" font-size="34" font-weight="800" fill="#fff">Ready to run</text>'
            .'<rect x="66" y="270" width="220" height="12" rx="6" fill="#fff" opacity=".25"/><rect x="66" y="298" width="170" height="12" rx="6" fill="#fff" opacity=".18"/>'
            .'<rect x="66" y="344" width="120" height="70" rx="12" fill="#fff" opacity=".10"/><text x="126" y="388" font-size="28" font-weight="800" fill="#25f4ee" text-anchor="middle">USD</text>'
            .'<rect x="204" y="344" width="120" height="70" rx="12" fill="#fff" opacity=".10"/><text x="264" y="388" font-size="26" font-weight="800" fill="#ff2d55" text-anchor="middle">Safe</text>'
            .'<rect x="410" y="140" width="350" height="360" rx="20" fill="#fff" opacity=".08"/>'
            .'<text x="434" y="184" font-size="20" fill="#cbd5e1">Performance</text>'.$bars
            .'<text x="400" y="548" font-size="34" font-weight="800" fill="#fff" text-anchor="middle">'.$lines[0].'</text>'
            .'<text x="400" y="584" font-size="26" font-weight="600" fill="#cbd5e1" text-anchor="middle">'.$lines[1].'</text></svg>';

        return 'data:image/svg+xml;charset=utf-8,'.rawurlencode($svg);
    }
    public function thumbUrl(): ?string { return $this->thumbnail ? asset('storage/'.$this->thumbnail) : null; }
}
