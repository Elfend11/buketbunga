<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\Admin;
use App\Models\PersonalizationOption;
use App\Models\PersonalizationValue;
use App\Models\AddOn;
use App\Models\BusinessSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class FoundationRepairTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_route_renders_with_empty_catalog(): void
    {
        $this->get('/')->assertOk();
    }

    public function test_product_schema_uses_canonical_fields(): void
    {
        $category = Category::create([
            'name' => 'Buket Bunga',
            'slug' => 'buket-bunga',
            'description' => null,
            'is_active' => true,
        ]);

        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Test Bouquet',
            'slug' => 'test-bouquet',
            'price' => 100000,
            'description' => 'Test description',
            'image_path' => 'products/test.jpg',
            'is_available' => true,
        ]);

        $this->assertSame('100000.00', $product->fresh()->price);
    }

    public function test_catalog_estimate_rejects_ids_unrelated_to_product(): void
    {
        $category = Category::create([
            'name' => 'Buket Bunga',
            'slug' => 'buket-bunga',
            'description' => null,
            'is_active' => true,
        ]);

        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Test Bouquet',
            'slug' => 'test-bouquet',
            'price' => 100000,
            'description' => 'Test description',
            'image_path' => 'products/test.jpg',
            'is_available' => true,
        ]);

        $this->postJson('/katalog/test-bouquet/estimasi', [
            'option_value_ids' => [999],
            'add_on_ids' => [999],
        ])->assertOk()->assertJson([
            'base_price' => 100000.0,
            'personalization_total' => 0.0,
            'add_on_total' => 0.0,
            'estimated_total' => 100000.0,
        ]);
    }

    public function test_admin_login_route_renders_and_logout_is_protected_by_post(): void
    {
        $this->get('/admin/login')->assertOk();
        $this->post('/admin/logout')->assertRedirect('/admin/login');
    }

    public function test_forbidden_transaction_routes_are_not_registered(): void
    {
        $forbiddenPaths = [
            '/pesan/test-bouquet',
            '/pesanan/BLM-TEST',
            '/pembayaran/BLM-TEST',
            '/lacak-pesanan',
            '/lacak-pesanan/BLM-TEST',
        ];

        foreach ($forbiddenPaths as $path) {
            $this->get($path)->assertNotFound();
        }
    }

    public function test_custom_consultation_is_informational_and_does_not_store_a_request(): void
    {
        $this->get('/custom-bouquet')->assertOk();
        $this->assertFalse(Schema::hasTable('customers'));
        $this->assertFalse(Schema::hasTable('orders'));
    }

    public function test_required_personalization_must_be_selected(): void
    {
        $category = Category::create([
            'name' => 'Buket Bunga',
            'slug' => 'buket-bunga',
            'description' => null,
            'is_active' => true,
        ]);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Required Option Bouquet',
            'slug' => 'required-option-bouquet',
            'price' => 100000,
            'description' => 'Test description',
            'image_path' => null,
            'is_available' => true,
        ]);
        $option = PersonalizationOption::create([
            'name' => 'Warna',
            'type' => 'radio',
            'is_required' => true,
        ]);
        PersonalizationValue::create([
            'option_id' => $option->id,
            'value_name' => 'Pink',
            'additional_price' => 10000,
            'is_available' => true,
        ]);
        $option->products()->attach($product->id);

        $this->postJson('/katalog/required-option-bouquet/estimasi', [
            'option_value_ids' => [],
            'add_on_ids' => [],
        ])->assertUnprocessable();
    }

    public function test_catalog_pages_and_empty_state_render(): void
    {
        $this->get('/')->assertOk();
        $this->get('/katalog')->assertOk()->assertSee('Tidak ada produk');
        $this->get('/katalog/not-found-product')->assertNotFound();
    }

    public function test_estimate_uses_valid_personalization_and_add_on_prices(): void
    {
        $category = Category::create([
            'name' => 'Test Category',
            'slug' => 'test-category',
            'description' => null,
            'is_active' => true,
        ]);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Functional Test Bouquet',
            'slug' => 'functional-test-bouquet',
            'price' => 150000,
            'description' => 'Isolated test description',
            'image_path' => null,
            'is_available' => true,
        ]);
        $option = PersonalizationOption::create([
            'name' => 'Warna',
            'type' => 'radio',
            'is_required' => true,
        ]);
        $value = PersonalizationValue::create([
            'option_id' => $option->id,
            'value_name' => 'Pink',
            'additional_price' => 25000,
            'is_available' => true,
        ]);
        $addOn = AddOn::create([
            'name' => 'Lampu LED',
            'price' => 30000,
            'description' => null,
            'is_available' => true,
        ]);
        $option->products()->attach($product->id);
        $product->addOns()->attach($addOn->id);

        $this->postJson('/katalog/functional-test-bouquet/estimasi', [
            'option_value_ids' => [$value->id],
            'add_on_ids' => [$addOn->id],
            'note' => 'Pesan test',
        ])
            ->assertOk()
            ->assertJson([
                'base_price' => 150000.0,
                'personalization_total' => 25000.0,
                'add_on_total' => 30000.0,
                'estimated_total' => 205000.0,
            ]);
    }

    public function test_estimate_ignores_unavailable_or_unrelated_add_on(): void
    {
        $category = Category::create([
            'name' => 'Test Category',
            'slug' => 'test-category',
            'description' => null,
            'is_active' => true,
        ]);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Unavailable Add-on Bouquet',
            'slug' => 'unavailable-add-on-bouquet',
            'price' => 120000,
            'description' => 'Isolated test description',
            'image_path' => null,
            'is_available' => true,
        ]);
        $unavailableAddOn = AddOn::create([
            'name' => 'Tidak Tersedia',
            'price' => 50000,
            'description' => null,
            'is_available' => false,
        ]);
        $unrelatedAddOn = AddOn::create([
            'name' => 'Add-on Lain',
            'price' => 40000,
            'description' => null,
            'is_available' => true,
        ]);

        $this->postJson('/katalog/unavailable-add-on-bouquet/estimasi', [
            'option_value_ids' => [],
            'add_on_ids' => [$unavailableAddOn->id, $unrelatedAddOn->id],
        ])
            ->assertOk()
            ->assertJson([
                'base_price' => 120000.0,
                'personalization_total' => 0.0,
                'add_on_total' => 0.0,
                'estimated_total' => 120000.0,
            ]);
    }

    public function test_whatsapp_link_is_absent_when_business_number_is_missing(): void
    {
        config(['services.bloome.whatsapp_number' => null]);
        BusinessSetting::query()->where('key', 'whatsapp_number')->delete();

        $category = Category::create([
            'name' => 'Test Category',
            'slug' => 'test-category',
            'description' => null,
            'is_active' => true,
        ]);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'No WhatsApp Bouquet',
            'slug' => 'no-whatsapp-bouquet',
            'price' => 100000,
            'description' => 'Isolated test description',
            'image_path' => null,
            'is_available' => true,
        ]);

        $this->get('/katalog/no-whatsapp-bouquet')
            ->assertOk()
            ->assertSee('Nomor WhatsApp');
    }

    public function test_admin_master_data_routes_require_authentication(): void
    {
        $paths = [
            '/admin/dashboard',
            '/admin/produk',
            '/admin/kategori',
            '/admin/personalisasi',
            '/admin/add-on',
            '/admin/pengaturan',
        ];

        foreach ($paths as $path) {
            $this->get($path)->assertRedirect('/admin/login');
        }
    }
}
