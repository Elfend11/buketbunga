<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreProductRequest;
use App\Http\Requests\UpdateProductRequest;
use App\Models\Category;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductImage;
use App\Services\FileUploadSanitizerService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Throwable;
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
        $query = Product::with(['category', 'personalizationOptions.values'])->latest();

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
        $priceConfirmed = array_key_exists('price_confirmed', $validated)
            ? $request->boolean('price_confirmed')
            : true;

        try {
            DB::transaction(function () use ($validated, $request, $imagePath, $priceConfirmed): void {
                $product = Product::create([
                    'category_id' => $validated['category_id'],
                    'name' => $validated['name'],
                    'slug' => Str::slug($validated['name']) . '-' . Str::random(4),
                    'price' => $validated['price'],
                    'price_confirmed' => $priceConfirmed,
                    'description' => $validated['description'],
                    'image_path' => $imagePath,
                    'is_available' => $priceConfirmed && $request->boolean('is_available'),
                ]);
                ProductImage::create([
                    'product_id' => $product->id,
                    'image_path' => $imagePath,
                    'sort_order' => 0,
                    'is_primary' => true,
                ]);
            });
        } catch (Throwable $exception) {
            $this->cleanupUnreferencedImages([$imagePath]);
            throw $exception;
        }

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
        $validated = $request->validated();
        $newImagePath = $request->hasFile('image')
            ? $this->fileService->storeImage($request->file('image'), 'products')
            : null;
        $oldImagePaths = [];

        try {
            DB::transaction(function () use ($id, $validated, $request, $newImagePath, &$oldImagePaths): void {
                $product = Product::query()->lockForUpdate()->findOrFail($id);
                $priceConfirmed = array_key_exists('price_confirmed', $validated)
                    ? $request->boolean('price_confirmed')
                    : $product->price_confirmed;

                if ($newImagePath !== null) {
                    $oldImagePaths[] = $product->image_path;
                    if ($product->image_path) {
                        OrderItem::query()
                            ->where('product_id', $product->id)
                            ->whereNull('product_image_path')
                            ->update(['product_image_path' => $product->image_path]);
                    }
                    $images = ProductImage::query()
                        ->where('product_id', $product->id)
                        ->orderBy('sort_order')
                        ->orderBy('id')
                        ->lockForUpdate()
                        ->get();
                    $primaryImage = $images->first(fn (ProductImage $image) => $image->is_primary);

                    if ($primaryImage) {
                        $oldImagePaths[] = $primaryImage->image_path;
                    }

                    if ($primaryImage) {
                        ProductImage::query()
                            ->where('product_id', $product->id)
                            ->where('id', '!=', $primaryImage->id)
                            ->update(['is_primary' => false]);
                        $primaryImage->image_path = $newImagePath;
                        $primaryImage->sort_order = 0;
                        $primaryImage->is_primary = true;
                        $primaryImage->save();
                    } else {
                        ProductImage::query()
                            ->where('product_id', $product->id)
                            ->update(['is_primary' => false]);
                        ProductImage::create([
                            'product_id' => $product->id,
                            'image_path' => $newImagePath,
                            'sort_order' => 0,
                            'is_primary' => true,
                        ]);
                    }

                    $product->image_path = $newImagePath;
                }

                $product->fill([
                    'category_id' => $validated['category_id'],
                    'name' => $validated['name'],
                    'price' => $validated['price'],
                    'price_confirmed' => $priceConfirmed,
                    'description' => $validated['description'],
                    'is_available' => $priceConfirmed && $request->boolean('is_available'),
                ]);
                $product->save();
            });
        } catch (Throwable $exception) {
            if ($newImagePath !== null) {
                $this->cleanupUnreferencedImages([$newImagePath]);
            }

            throw $exception;
        }

        $cleanupFailed = $this->cleanupUnreferencedImages($oldImagePaths);
        $response = redirect()->route('admin.products.index');

        return $cleanupFailed
            ? $response->with('warning', 'Produk diperbarui, tetapi sebagian foto lama belum dapat dibersihkan.')
            : $response->with('success', 'Data produk buket bunga berhasil diperbarui!');
    }

    /**
     * Mengubah Status Stok Ketersediaan Instan (Tersedia / Habis)
     */
    public function toggleStatus(int $id)
    {
        $product = Product::findOrFail($id);
        if (!$product->price_confirmed && !$product->is_available) {
            return back()->with('error', 'Konfirmasi harga produk sebelum mengaktifkannya di katalog.');
        }

        $product->is_available = !$product->is_available;
        $product->save();

        $statusLabel = $product->is_available ? 'Tersedia' : 'Habis';
        return back()->with('success', "Status produk [{$product->name}] diubah menjadi {$statusLabel}.");
    }

    public function storeGalleryImage(Request $request, int $id)
    {
        $request->validate([
            'image' => ['required', 'file', 'mimes:jpeg,jpg,png,webp', 'max:3072'],
            'is_primary' => ['nullable', 'boolean'],
        ]);

        $path = $this->fileService->storeImage($request->file('image'), 'products/gallery');
        $makePrimary = $request->boolean('is_primary');

        try {
            DB::transaction(function () use ($id, $path, $makePrimary): void {
                $product = Product::query()->lockForUpdate()->findOrFail($id);
                $sortOrder = ProductImage::query()->where('product_id', $product->id)->count();

                if ($makePrimary) {
                    ProductImage::query()
                        ->where('product_id', $product->id)
                        ->update(['is_primary' => false]);
                    $product->image_path = $path;
                    $product->save();
                }

                ProductImage::create([
                    'product_id' => $product->id,
                    'image_path' => $path,
                    'sort_order' => $sortOrder,
                    'is_primary' => $makePrimary,
                ]);
            });
        } catch (Throwable $exception) {
            $this->cleanupUnreferencedImages([$path]);
            throw $exception;
        }

        return back()->with('success', 'Foto galeri berhasil ditambahkan.');
    }

    public function destroyGalleryImage(int $id, int $imageId)
    {
        $removedImagePath = null;

        DB::transaction(function () use ($id, $imageId, &$removedImagePath): void {
            $product = Product::query()->lockForUpdate()->findOrFail($id);
            $image = ProductImage::query()
                ->where('product_id', $product->id)
                ->whereKey($imageId)
                ->lockForUpdate()
                ->firstOrFail();
            $removedImagePath = $image->image_path;

            if ($image->is_primary) {
                $orderSnapshotImage = $product->image_path ?: $image->image_path;
                OrderItem::query()
                    ->where('product_id', $product->id)
                    ->whereNull('product_image_path')
                    ->update(['product_image_path' => $orderSnapshotImage]);

                $fallback = ProductImage::query()
                    ->where('product_id', $product->id)
                    ->where('id', '!=', $image->id)
                    ->orderBy('sort_order')
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->first();

                ProductImage::query()
                    ->where('product_id', $product->id)
                    ->update(['is_primary' => false]);

                if ($fallback) {
                    $fallback->is_primary = true;
                    $fallback->save();
                    $product->image_path = $fallback->image_path;
                } else {
                    $product->image_path = null;
                }

                $product->save();
            }

            $image->delete();
        });

        $cleanupFailed = $this->cleanupUnreferencedImages([$removedImagePath]);
        $response = back();

        return $cleanupFailed
            ? $response->with('warning', 'Foto dihapus, tetapi berkas lama belum dapat dibersihkan.')
            : $response->with('success', 'Foto galeri berhasil dihapus.');
    }

    /**
     * Menghapus produk dari katalog.
     */
    public function destroy(int $id)
    {
        $imagePaths = [];

        DB::transaction(function () use ($id, &$imagePaths): void {
            $product = Product::query()->lockForUpdate()->findOrFail($id);
            $imagePaths = ProductImage::query()
                ->where('product_id', $product->id)
                ->lockForUpdate()
                ->pluck('image_path')
                ->all();
            $imagePaths[] = $product->image_path;

            if ($product->image_path) {
                OrderItem::query()
                    ->where('product_id', $product->id)
                    ->whereNull('product_image_path')
                    ->update(['product_image_path' => $product->image_path]);
            }

            ProductImage::query()->where('product_id', $product->id)->delete();
            $product->delete();
        });

        $cleanupFailed = $this->cleanupUnreferencedImages($imagePaths);
        $response = redirect()->route('admin.products.index');

        return $cleanupFailed
            ? $response->with('warning', 'Produk dihapus, tetapi sebagian foto belum dapat dibersihkan.')
            : $response->with('success', 'Produk buket bunga berhasil dihapus.');
    }

    private function cleanupUnreferencedImages(array $paths): bool
    {
        $cleanupFailed = false;

        foreach (array_unique(array_filter($paths)) as $path) {
            try {
                if (
                    Product::query()->where('image_path', $path)->exists()
                    || ProductImage::query()->where('image_path', $path)->exists()
                    || OrderItem::query()->where('product_image_path', $path)->exists()
                ) {
                    continue;
                }

                $this->fileService->deleteImage($path);
            } catch (Throwable $exception) {
                report($exception);
                $cleanupFailed = true;
            }
        }

        return $cleanupFailed;
    }
}

