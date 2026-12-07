<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Category;
use App\Models\Product;
use Database\Seeders\CatalogProductSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AdminCatalogConsistencyTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_and_customer_catalogs_render_the_same_saved_product_image(): void
    {
        $admin = $this->makeAdmin();
        $category = Category::create([
            'name' => 'Buket Konsistensi',
            'slug' => 'buket-konsistensi',
            'is_active' => true,
        ]);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Buket Data Tersimpan',
            'slug' => 'buket-data-tersimpan',
            'price' => 175000,
            'description' => 'Produk untuk pengujian katalog bersama.',
            'image_path' => 'bloome/buket-pita-kotak-pink.jpeg',
            'is_available' => true,
        ]);
        $imageUrl = asset('images/' . $product->image_path);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.products.index'))
            ->assertOk()
            ->assertSee($product->name)
            ->assertSee($imageUrl, false);

        $this->get(route('catalog.index'))
            ->assertOk()
            ->assertSee($product->name)
            ->assertSee($imageUrl, false)
            ->assertDontSee('images/demo/flowers/', false)
            ->assertDontSee('images/bloome/buket-uang-mawar-pink.jpeg', false);
    }

    public function test_imported_catalog_products_are_persistent_unconfirmed_and_idempotent(): void
    {
        $this->seed(CatalogProductSeeder::class);

        $product = Product::where('slug', 'buket-pita-kotak-pink')->firstOrFail();
        $this->assertFalse($product->price_confirmed);
        $this->assertFalse($product->is_available);
        $this->assertSame('bloome/buket-pita-kotak-pink.jpeg', $product->image_path);
        $this->assertSame($product->image_path, $product->images()->firstOrFail()->image_path);
        $this->assertDatabaseCount('categories', 1);
        $this->assertDatabaseCount('products', 6);
        $this->assertDatabaseCount('product_images', 6);

        $product->update(['price' => 999999, 'description' => 'Owner-edited product']);
        $this->seed(CatalogProductSeeder::class);

        $this->assertDatabaseCount('products', 6);
        $this->assertDatabaseCount('product_images', 6);
        $this->assertSame('999999.00', (string) $product->fresh()->price);
        $this->assertSame('Owner-edited product', $product->fresh()->description);

        $imageUrl = asset('images/' . $product->image_path);
        $this->actingAs($this->makeAdmin(), 'admin')
            ->get(route('admin.products.index'))
            ->assertOk()
            ->assertSee($product->name)
            ->assertSee('Perlu konfirmasi')
            ->assertSee($imageUrl, false)
            ->assertDontSee('Rp 999.999');

        $this->get(route('catalog.index'))
            ->assertOk()
            ->assertSee($product->name)
            ->assertSee('Harga perlu dikonfirmasi')
            ->assertSee($imageUrl, false)
            ->assertDontSee('Rp 999.999');
    }

    public function test_owner_can_confirm_an_imported_price_before_publishing_the_product(): void
    {
        $this->seed(CatalogProductSeeder::class);
        $admin = $this->makeAdmin();
        $product = Product::where('slug', 'buket-pita-kotak-pink')->firstOrFail();

        $this->actingAs($admin, 'admin')
            ->put(route('admin.products.update', $product->id), [
                'category_id' => $product->category_id,
                'name' => $product->name,
                'price' => 205000,
                'price_confirmed' => 1,
                'description' => $product->description,
                'is_available' => 1,
            ])
            ->assertRedirect(route('admin.products.index'));

        $product->refresh();
        $this->assertTrue($product->price_confirmed);
        $this->assertTrue($product->is_available);

        $this->get(route('catalog.index'))
            ->assertOk()
            ->assertSee($product->name)
            ->assertSee('Rp 205.000');
    }

    public function test_dashboard_has_balanced_activity_sections_and_addon_admin_route_is_removed(): void
    {
        $this->actingAs($this->makeAdmin(), 'admin')
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Percakapan terbaru')
            ->assertSee('Pesanan terbaru')
            ->assertSee('admin-dashboard-panel')
            ->assertDontSee('admin.addons.index', false)
            ->assertDontSee('Add-on')
            ->assertDontSee('/admin/add-on', false);

        $this->get('/admin/add-on')
            ->assertNotFound();

        $this->assertTrue(Schema::hasTable('add_ons'));
        $this->assertTrue(Schema::hasTable('product_add_ons'));
    }

    private function makeAdmin(): Admin
    {
        return Admin::create([
            'name' => 'Owner BLOOMÉ',
            'email' => 'owner@example.test',
            'password' => 'admin-access-password-2026',
        ]);
    }
}
