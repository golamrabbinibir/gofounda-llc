<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class CategoryController extends Controller
{
    public function index()
    {
        return view('admin.categories', ['categories' => Category::withCount('products')->orderBy('sort_order')->get()]);
    }

    public function store(Request $r)
    {
        $d = $r->validate(['name' => 'required|max:120', 'icon' => 'nullable|max:20', 'sort_order' => 'nullable|integer']);
        $slug = Str::slug($d['name']);
        $i = 2;
        while (Category::where('slug', $slug)->exists()) {
            $slug = Str::slug($d['name']).'-'.$i++;
        }
        Category::create($d + ['slug' => $slug, 'is_active' => true, 'sort_order' => $d['sort_order'] ?? 0]);

        return back()->with('status', 'Category added.');
    }

    public function update(Request $r, Category $category)
    {
        $d = $r->validate(['name' => 'required|max:120', 'icon' => 'nullable|max:20', 'sort_order' => 'nullable|integer']);
        $category->update($d + ['is_active' => $r->boolean('is_active')] + (\Illuminate\Support\Facades\Schema::hasColumn('categories', 'show_on_home') ? ['show_on_home' => $r->boolean('show_on_home')] : []));

        return back()->with('status', 'Category updated.');
    }

    public function destroy(Category $category)
    {
        if ($category->products()->exists()) {
            return back()->withErrors(['category' => 'Move or delete this category\'s products first.']);
        }
        $category->delete();

        return back()->with('status', 'Category deleted.');
    }
}
