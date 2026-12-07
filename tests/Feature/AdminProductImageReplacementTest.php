<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\User;
use Illuminate\Contracts\Filesystem\Factory as FilesystemFactory;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Tests\TestCase;

class AdminProductImageReplacementTest extends TestCase
{
    use RefreshDatabase;

    public function test_update_replaces_primary_image_and_preserves_gallery_images(): void
    {
        $disk = Storage::fake('public');
        $oldPath = 'products/old-image-' . Str::uuid() . '.jpg';
        $galleryPath = 'products/gallery/unrelated-' . Str::uuid() . '.jpg';
        $disk->put($oldPath, 'old primary image');
        $disk->put($galleryPath, 'unrelated gallery image');
        [$admin, $category, $product] = $this->createProductWithPrimaryImage($oldPath);
        $galleryImage = $product->images()->create([
            'image_path' => $galleryPath,
            'sort_order' => 1,
            'is_primary' => false,
        ]);
        [$temporaryPath, $upload] = $this->createPngUpload('replacement.png');

        try {
            $response = $this->actingAs($admin, 'admin')->put(
                route('admin.products.update', $product->id),
                [
                    'category_id' => $category->id,
                    'name' => 'Updated Bouquet',
                    'price' => 150000,
                    'description' => 'Updated description',
                    'image' => $upload,
                    'is_available' => true,
                ]
            );

            $response->assertRedirect(route('admin.products.index'));
            $response->assertSessionHasNoErrors();

            $product->refresh();
            $primaryImage = $product->images()->where('is_primary', true)->firstOrFail();
            $galleryImage->refresh();

            $this->assertNotSame($oldPath, $product->image_path);
            $this->assertSame($primaryImage->image_path, $product->image_path);
            $this->assertSame($product->image_path, $primaryImage->image_path);
            $this->assertSame($galleryPath, $galleryImage->image_path);
            $this->assertFalse($galleryImage->is_primary);
            $disk->assertExists($product->image_path);
            $disk->assertExists($galleryPath);
            $disk->assertMissing($oldPath);
        } finally {
            $this->removeTemporaryUpload($temporaryPath);
        }
    }

    public function test_replacing_primary_image_preserves_the_original_photo_for_legacy_order_items(): void
    {
        $disk = Storage::fake('public');
        $oldPath = 'products/order-snapshot-' . Str::uuid() . '.jpg';
        $disk->put($oldPath, 'ordered product image');
        [$admin, $category, $product] = $this->createProductWithPrimaryImage($oldPath);
        $order = $this->createOrderWithItem($product, null);
        [$temporaryPath, $upload] = $this->createPngUpload('replacement.png');

        try {
            $response = $this->actingAs($admin, 'admin')->put(
                route('admin.products.update', $product->id),
                [
                    'category_id' => $category->id,
                    'name' => 'Updated Bouquet',
                    'price' => 150000,
                    'description' => 'Updated description',
                    'image' => $upload,
                    'is_available' => true,
                ]
            );

            $response->assertRedirect(route('admin.products.index'));
            $this->assertSame($oldPath, $order->items()->firstOrFail()->fresh()->product_image_path);
            $disk->assertExists($oldPath);
            $disk->assertExists($product->fresh()->image_path);
        } finally {
            $this->removeTemporaryUpload($temporaryPath);
        }
    }

    public function test_failed_replacement_storage_preserves_the_old_product_image(): void
    {
        $disk = Storage::fake('public');
        $oldPath = 'products/old-image-' . Str::uuid() . '.jpg';
        $disk->put($oldPath, 'old primary image');
        [$admin, $category, $product] = $this->createProductWithPrimaryImage($oldPath);
        [$temporaryPath, $upload] = $this->createPngUpload('replacement.png');
        $filesystem = \Mockery::mock(FilesystemAdapter::class);
        $filesystem->shouldReceive('putFileAs')->once()->andReturn(false);
        $filesystemFactory = \Mockery::mock(FilesystemFactory::class);
        $filesystemFactory->shouldReceive('disk')->once()->with('public')->andReturn($filesystem);
        $this->app->instance(FilesystemFactory::class, $filesystemFactory);
        $this->withoutExceptionHandling();

        try {
            $exception = null;
            try {
                $this->actingAs($admin, 'admin')->put(
                    route('admin.products.update', $product->id),
                    [
                        'category_id' => $category->id,
                        'name' => 'Updated Bouquet',
                        'price' => 150000,
                        'description' => 'Updated description',
                        'image' => $upload,
                        'is_available' => true,
                    ]
                );
            } catch (RuntimeException $caught) {
                $exception = $caught;
            }

            $this->assertInstanceOf(RuntimeException::class, $exception);
            $this->assertSame('Gagal menyimpan gambar ke penyimpanan.', $exception->getMessage());
            $this->assertSame($oldPath, $product->fresh()->image_path);
            $this->assertSame(
                $oldPath,
                $product->images()->where('is_primary', true)->value('image_path')
            );
            $disk->assertExists($oldPath);
            $this->assertSame([$oldPath], $disk->allFiles('products'));
        } finally {
            $this->removeTemporaryUpload($temporaryPath);
        }
    }

    public function test_database_failure_after_upload_rolls_back_references_and_cleans_new_file(): void
    {
        $disk = Storage::fake('public');
        $oldPath = 'products/old-image-' . Str::uuid() . '.jpg';
        $disk->put($oldPath, 'old primary image');
        [$admin, $category, $product] = $this->createProductWithPrimaryImage($oldPath);
        [$temporaryPath, $upload] = $this->createPngUpload('replacement.png');
        Product::updating(static function (): void {
            throw new RuntimeException('Simulated product persistence failure.');
        });
        $this->withoutExceptionHandling();

        try {
            $exception = null;
            try {
                $this->actingAs($admin, 'admin')->put(
                    route('admin.products.update', $product->id),
                    [
                        'category_id' => $category->id,
                        'name' => 'Updated Bouquet',
                        'price' => 150000,
                        'description' => 'Updated description',
                        'image' => $upload,
                        'is_available' => true,
                    ]
                );
            } catch (RuntimeException $caught) {
                $exception = $caught;
            }

            $this->assertInstanceOf(RuntimeException::class, $exception);
            $this->assertSame('Simulated product persistence failure.', $exception->getMessage());
            $this->assertSame($oldPath, $product->fresh()->image_path);
            $this->assertSame(
                $oldPath,
                $product->images()->where('is_primary', true)->value('image_path')
            );
            $disk->assertExists($oldPath);
            $this->assertSame([$oldPath], $disk->allFiles('products'));
        } finally {
            $this->removeTemporaryUpload($temporaryPath);
        }
    }

    public function test_replacement_does_not_delete_a_path_referenced_by_another_product(): void
    {
        $disk = Storage::fake('public');
        $oldPath = 'products/shared-image-' . Str::uuid() . '.jpg';
        $disk->put($oldPath, 'shared image');
        [$admin, $category, $product] = $this->createProductWithPrimaryImage($oldPath);
        $otherProduct = Product::create([
            'category_id' => $category->id,
            'name' => 'Other Bouquet',
            'slug' => 'other-bouquet-' . Str::uuid(),
            'price' => 120000,
            'description' => 'Other product',
            'image_path' => $oldPath,
            'is_available' => true,
        ]);
        $otherProduct->images()->create([
            'image_path' => $oldPath,
            'sort_order' => 0,
            'is_primary' => true,
        ]);
        [$temporaryPath, $upload] = $this->createPngUpload('replacement.png');

        try {
            $response = $this->actingAs($admin, 'admin')->put(
                route('admin.products.update', $product->id),
                [
                    'category_id' => $category->id,
                    'name' => 'Updated Bouquet',
                    'price' => 150000,
                    'description' => 'Updated description',
                    'image' => $upload,
                    'is_available' => true,
                ]
            );

            $response->assertRedirect(route('admin.products.index'));
            $disk->assertExists($oldPath);
            $this->assertSame($oldPath, $otherProduct->fresh()->image_path);
        } finally {
            $this->removeTemporaryUpload($temporaryPath);
        }
    }

    public function test_gallery_delete_database_failure_preserves_the_image_file(): void
    {
        $disk = Storage::fake('public');
        $oldPath = 'products/primary-image-' . Str::uuid() . '.jpg';
        $fallbackPath = 'products/gallery/fallback-' . Str::uuid() . '.jpg';
        $disk->put($oldPath, 'primary image');
        $disk->put($fallbackPath, 'fallback image');
        [$admin, , $product] = $this->createProductWithPrimaryImage($oldPath);
        $primaryImage = $product->images()->where('is_primary', true)->firstOrFail();
        $product->images()->create([
            'image_path' => $fallbackPath,
            'sort_order' => 1,
            'is_primary' => false,
        ]);
        ProductImage::deleting(static function (): void {
            throw new RuntimeException('Simulated image-row deletion failure.');
        });
        $this->withoutExceptionHandling();

        $exception = null;
        try {
            $this->actingAs($admin, 'admin')->delete(
                route('admin.products.gallery.destroy', [$product->id, $primaryImage->id])
            );
        } catch (RuntimeException $caught) {
            $exception = $caught;
        }

        $this->assertInstanceOf(RuntimeException::class, $exception);
        $this->assertSame(
            'Simulated image-row deletion failure.',
            $exception->getMessage()
        );
        $this->assertSame($oldPath, $product->fresh()->image_path);
        $this->assertDatabaseHas('product_images', [
            'id' => $primaryImage->id,
            'image_path' => $oldPath,
            'is_primary' => true,
        ]);
        $disk->assertExists($oldPath);
        $disk->assertExists($fallbackPath);
    }

    public function test_deleting_primary_gallery_image_promotes_fallback_before_cleanup(): void
    {
        $disk = Storage::fake('public');
        $oldPath = 'products/primary-image-' . Str::uuid() . '.jpg';
        $fallbackPath = 'products/gallery/fallback-' . Str::uuid() . '.jpg';
        $disk->put($oldPath, 'primary image');
        $disk->put($fallbackPath, 'fallback image');
        [$admin, , $product] = $this->createProductWithPrimaryImage($oldPath);
        $primaryImage = $product->images()->where('is_primary', true)->firstOrFail();
        $fallbackImage = $product->images()->create([
            'image_path' => $fallbackPath,
            'sort_order' => 1,
            'is_primary' => false,
        ]);

        $response = $this->actingAs($admin, 'admin')->delete(
            route('admin.products.gallery.destroy', [$product->id, $primaryImage->id])
        );

        $response->assertRedirect();
        $this->assertSame($fallbackPath, $product->fresh()->image_path);
        $this->assertTrue($fallbackImage->fresh()->is_primary);
        $disk->assertMissing($oldPath);
        $disk->assertExists($fallbackPath);
    }

    public function test_product_delete_database_failure_preserves_product_and_image_files(): void
    {
        $disk = Storage::fake('public');
        $imagePath = 'products/delete-failure-' . Str::uuid() . '.jpg';
        $disk->put($imagePath, 'product image');
        [$admin, , $product] = $this->createProductWithPrimaryImage($imagePath);
        Product::deleting(static function (): void {
            throw new RuntimeException('Simulated product deletion failure.');
        });
        $this->withoutExceptionHandling();

        $exception = null;
        try {
            $this->actingAs($admin, 'admin')->delete(
                route('admin.products.destroy', $product->id)
            );
        } catch (RuntimeException $caught) {
            $exception = $caught;
        }

        $this->assertInstanceOf(RuntimeException::class, $exception);
        $this->assertSame('Simulated product deletion failure.', $exception->getMessage());
        $this->assertDatabaseHas('products', ['id' => $product->id, 'image_path' => $imagePath]);
        $this->assertDatabaseHas('product_images', [
            'product_id' => $product->id,
            'image_path' => $imagePath,
            'is_primary' => true,
        ]);
        $disk->assertExists($imagePath);
    }

    public function test_successful_product_delete_removes_unreferenced_images_after_database_delete(): void
    {
        $disk = Storage::fake('public');
        $imagePath = 'products/delete-success-' . Str::uuid() . '.jpg';
        $disk->put($imagePath, 'product image');
        [$admin, , $product] = $this->createProductWithPrimaryImage($imagePath);

        $response = $this->actingAs($admin, 'admin')->delete(
            route('admin.products.destroy', $product->id)
        );

        $response->assertRedirect(route('admin.products.index'));
        $this->assertDatabaseMissing('products', ['id' => $product->id]);
        $this->assertDatabaseMissing('product_images', ['product_id' => $product->id]);
        $disk->assertMissing($imagePath);
    }

    public function test_product_delete_preserves_the_photo_snapshot_for_legacy_order_items(): void
    {
        $disk = Storage::fake('public');
        $imagePath = 'products/order-delete-snapshot-' . Str::uuid() . '.jpg';
        $disk->put($imagePath, 'ordered product image');
        [$admin, , $product] = $this->createProductWithPrimaryImage($imagePath);
        $order = $this->createOrderWithItem($product, null);

        $this->actingAs($admin, 'admin')
            ->delete(route('admin.products.destroy', $product->id))
            ->assertRedirect(route('admin.products.index'));

        $item = $order->items()->firstOrFail()->fresh();
        $this->assertNull($item->product_id);
        $this->assertSame($imagePath, $item->product_image_path);
        $disk->assertExists($imagePath);
    }

    private function createProductWithPrimaryImage(string $imagePath): array
    {
        $admin = Admin::create([
            'name' => 'Staging Admin',
            'email' => Str::uuid() . '@example.test',
            'password' => Hash::make(Str::random(40)),
        ]);
        $category = Category::create([
            'name' => 'Test Category',
            'slug' => 'test-category-' . Str::uuid(),
            'description' => 'Test category description',
            'is_active' => true,
        ]);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Original Bouquet',
            'slug' => 'original-bouquet-' . Str::uuid(),
            'price' => 100000,
            'description' => 'Original description',
            'image_path' => $imagePath,
            'is_available' => true,
        ]);
        $product->images()->create([
            'image_path' => $imagePath,
            'sort_order' => 0,
            'is_primary' => true,
        ]);

        return [$admin, $category, $product];
    }

    private function createOrderWithItem(Product $product, ?string $snapshotImagePath): Order
    {
        $user = User::create([
            'name' => 'Order Snapshot Customer',
            'email' => Str::uuid() . '@example.test',
            'phone' => '08123456789',
            'address' => 'Samarinda',
            'password' => Str::random(32),
        ]);
        $order = Order::create([
            'order_code' => 'BLM-' . Str::upper(Str::random(12)),
            'user_id' => $user->id,
            'order_type' => Order::TYPE_CATALOG,
            'status' => Order::STATUS_DRAFT,
            'subtotal_amount' => 100000,
            'total_amount' => 100000,
        ]);
        $order->items()->create([
            'product_id' => $product->id,
            'product_name' => $product->name,
            'product_image_path' => $snapshotImagePath,
            'unit_price' => 100000,
            'quantity' => 1,
            'subtotal' => 100000,
        ]);

        return $order;
    }

    private function createPngUpload(string $clientName): array
    {
        $temporaryPath = tempnam(sys_get_temp_dir(), 'bloom-upload-');
        $this->assertNotFalse($temporaryPath);
        $png = base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAAAAAA6fptVAAAACklEQVR4nGNgAAAAAgABSK+kcQAAAABJRU5ErkJggg==',
            true
        );
        $this->assertNotFalse($png);
        file_put_contents($temporaryPath, $png);

        return [
            $temporaryPath,
            new UploadedFile($temporaryPath, $clientName, null, UPLOAD_ERR_OK, true),
        ];
    }

    private function removeTemporaryUpload(string $path): void
    {
        if (file_exists($path)) {
            unlink($path);
        }
    }
}
