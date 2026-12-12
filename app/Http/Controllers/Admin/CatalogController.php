<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class CatalogController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Admin/Catalog', [
            'products' => Product::withCount('variants')->latest()->paginate(20),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'category' => ['required', 'in:women,men,kids,unisex,accessories'],
            'base_price' => ['required', 'numeric', 'min:0'],
            'description' => ['nullable', 'string'],
            'size' => ['required', 'string', 'max:20'],
            'color_name' => ['required', 'string', 'max:50'],
            'color_hex' => ['nullable', 'string', 'max:7'],
            'stock' => ['required', 'integer', 'min:0'],
        ]);

        DB::transaction(function () use ($data) {
            $product = Product::create([
                'title' => $data['title'],
                'slug' => Str::slug($data['title']).'-'.Str::lower(Str::random(6)),
                'category' => $data['category'],
                'base_price' => $data['base_price'],
                'description' => $data['description'] ?? null,
                'status' => 'active',
            ]);

            $product->variants()->create([
                'sku' => Str::upper(Str::slug($data['title'], '-')).'-'.$data['size'].'-'.Str::upper(Str::slug($data['color_name'], '-')),
                'size' => $data['size'],
                'color_name' => $data['color_name'],
                'color_hex' => $data['color_hex'] ?? null,
                'price' => $data['base_price'],
                'stock' => $data['stock'],
            ]);
        });

        return back()->with('success', 'Product and first variant created.');
    }
}
