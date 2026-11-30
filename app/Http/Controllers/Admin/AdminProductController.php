<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreProductRequest;
use App\Http\Requests\UpdateProductRequest;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Services\FileUploadSanitizerService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class AdminProductController extends Controller
{
    protected FileUploadSanitizerService $fileService;

    public function __construct(FileUploadSanitizerService $fileService)
    {
        $this->fileService = $fileService;
    }

    /**
     * Tabel Master Produk Buket
     * Task ID: ARC-006 / UX-027
     */
    public function index(Request $request)
    {
        $query = Product::with('category')->latest();

        if ($request->filled('kategori')) {
            $query->where('category_id', $request->kategori);
        }

        if ($request->filled('q')) {
            $query->where('name', 'LIKE', '%' . $request->q . '%');
        }

        $products = $query->paginate(10)->withQueryString();
        $categories = Category::all();

        return view('admin.products.index', compact('products', 'categories'));
    }

    public function create()
    {
        $categories = Category::all();
        return view('admin.products.create', compact('categories'));
    }

    public function store(StoreProductRequest $request)
    {
        $validated = $request->validated();

        $imagePath = $this->fileService->storeImage($request->file('image'), 'products');

        $product = Product::create([
            'category_id' => $validated['category_id'],
            'name' => $validated['name'],
            'slug' => Str::slug($validated['name']) . '-' . Str::random(4),
            'price' => $validated['price'],
            'description' => $validated['description'],
            'image_path' => $imagePath,
            'is_available' => $request->boolean('is_available', true),
        ]);
        ProductImage::create([
            'product_id' => $product->id,
            'image_path' => $imagePath,
            'sort_order' => 0,
            'is_primary' => true,
        ]);

        return redirect()->route('admin.products.index')
            ->with('success', 'Produk buket bunga baru berhasil ditambahkan!');
    }

    public function edit(int $id)
    {
        $product = Product::findOrFail($id);
        $categories = Category::all();
        return view('admin.products.edit', compact('product', 'categories'));
    }

    public function update(UpdateProductRequest $request, int $id)
    {
        $product = Product::findOrFail($id);
        $validated = $request->validated();

        if ($request->hasFile('image')) {
            // Hapus gambar lama
            $this->fileService->deleteImage($product->image_path);
            $product->image_path = $this->fileService->storeImage($request->file('image'), 'products');
            $primaryImage = $product->images()->where('is_primary', true)->first();
            if ($primaryImage) {
                $this->fileService->deleteImage($primaryImage->image_path);
                $primaryImage->update([
                    'image_path' => $product->image_path,
                    'sort_order' => 0,
                ]);
            } else {
                ProductImage::create([
                    'product_id' => $product->id,
                    'image_path' => $product->image_path,
                    'sort_order' => 0,
                    'is_primary' => true,
                ]);
            }
        }

        $product->update([
            'category_id' => $validated['category_id'],
            'name' => $validated['name'],
            'price' => $validated['price'],
            'description' => $validated['description'],
            'is_available' => $request->boolean('is_available', true),
        ]);

        return redirect()->route('admin.products.index')
            ->with('success', 'Data produk buket bunga berhasil diperbarui!');
    }

    /**
     * Mengubah Status Stok Ketersediaan Instan (Tersedia / Habis)
     */
    public function toggleStatus(int $id)
    {
        $product = Product::findOrFail($id);
        $product->is_available = !$product->is_available;
        $product->save();

        $statusLabel = $product->is_available ? 'Tersedia' : 'Habis';
        return back()->with('success', "Status produk [{$product->name}] diubah menjadi {$statusLabel}.");
    }

    public function storeGalleryImage(Request $request, int $id)
    {
        $product = Product::findOrFail($id);
        $request->validate([
            'image' => ['required', 'file', 'mimes:jpeg,jpg,png,webp', 'max:3072'],
            'is_primary' => ['nullable', 'boolean'],
        ]);

        $path = $this->fileService->storeImage($request->file('image'), 'products/gallery');
        $makePrimary = $request->boolean('is_primary');

        if ($makePrimary) {
            $product->images()->update(['is_primary' => false]);
            $product->image_path = $path;
            $product->save();
        }

        ProductImage::create([
            'product_id' => $product->id,
            'image_path' => $path,
            'sort_order' => $product->images()->count(),
            'is_primary' => $makePrimary,
        ]);

        return back()->with('success', 'Foto galeri berhasil ditambahkan.');
    }

    public function destroyGalleryImage(int $id, int $imageId)
    {
        $product = Product::findOrFail($id);
        $image = $product->images()->whereKey($imageId)->firstOrFail();
        $wasPrimary = $image->is_primary;
        $this->fileService->deleteImage($image->image_path);
        $image->delete();

        if ($wasPrimary) {
            $fallback = $product->images()->orderBy('sort_order')->first();
            if ($fallback) {
                $fallback->update(['is_primary' => true]);
                $product->update(['image_path' => $fallback->image_path]);
            } else {
                $product->update(['image_path' => null]);
            }
        }

        return back()->with('success', 'Foto galeri berhasil dihapus.');
    }

    /**
     * Menghapus produk dari katalog.
     */
    public function destroy(int $id)
    {
        $product = Product::findOrFail($id);
        foreach ($product->images as $galleryImage) {
            $this->fileService->deleteImage($galleryImage->image_path);
        }
        $this->fileService->deleteImage($product->image_path);
        $product->delete();

        return redirect()->route('admin.products.index')
            ->with('success', 'Produk buket bunga berhasil dihapus.');
    }
}

