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

    public function test_home_and_catalog_render_labeled_demo_photography(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('images/demo/flowers/buket-pastel.webp', false)
            ->assertSee('images/demo/flowers/tulip-closeup.webp', false)
            ->assertSee('images/demo/flowers/mixed-rose-bouquet.webp', false)
            ->assertSee('Foto demonstrasi');

        $this->get('/katalog')
            ->assertOk()
            ->assertSee('images/demo/flowers/buket-pastel.webp', false)
            ->assertSee('images/demo/flowers/tulip-bouquet.webp', false)
            ->assertSee('images/demo/flowers/mixed-rose-bouquet.webp', false)
            ->assertSee('Foto demonstrasi');
    }

    public function test_customer_copy_uses_florist_identity(): void
    {
        $this->get(route('static.about'))
            ->assertOk()
            ->assertSee('florist di Samarinda')
            ->assertDontSee('butik', false);

        $this->get(route('static.contact'))
            ->assertOk()
            ->assertSee('Hubungi toko bunga BLOOMÉ')
            ->assertDontSee('butik', false);
    }

    public function test_local_empty_catalog_renders_non_persistent_demo_products_with_filters_and_sorting(): void
    {
        config([
            'app.env' => 'local',
            'catalog.demo_enabled' => true,
        ]);

        $this->get('/katalog')
            ->assertOk()
            ->assertSee('MODE DEMO LOKAL')
            ->assertSee('2 rangkaian')
            ->assertSee('DEMO · contoh')
            ->assertSee('Mawar Merona Elegance')
            ->assertSee('Pastel Dream Bouquet')
            ->assertSee('images/demo/flowers/mawar-merah.webp', false)
            ->assertSee('images/demo/flowers/buket-pastel.webp', false)
            ->assertDontSee(route('catalog.show', 'mawar-merona-elegance'), false);

        $this->get('/katalog?sort=termurah')
            ->assertOk()
            ->assertSeeInOrder(['Mawar Merona Elegance', 'Pastel Dream Bouquet']);

        $this->get('/katalog?sort=termahal')
            ->assertOk()
            ->assertSeeInOrder(['Pastel Dream Bouquet', 'Mawar Merona Elegance']);

        $this->get('/katalog?kategori=buket-bunga')
            ->assertOk()
            ->assertSee('2 rangkaian');

        $this->get('/katalog?kategori=buket-snack')
            ->assertOk()
            ->assertSee('0 rangkaian')
            ->assertDontSee('Mawar Merona Elegance');

        $this->assertDatabaseCount('products', 0);
    }

    public function test_local_demo_catalog_yields_to_real_products_and_can_be_disabled(): void
    {
        config([
            'app.env' => 'local',
            'catalog.demo_enabled' => true,
        ]);

        $category = Category::create([
            'name' => 'Buket Bunga',
            'slug' => 'buket-bunga',
            'description' => null,
            'is_active' => true,
        ]);
        Product::create([
            'category_id' => $category->id,
            'name' => 'Rangkaian Pemilik',
            'slug' => 'rangkaian-pemilik',
            'price' => 275000,
            'description' => 'Data produk yang tersimpan.',
            'image_path' => null,
            'is_available' => true,
        ]);

        $this->get('/katalog')
            ->assertOk()
            ->assertSee('1 rangkaian')
            ->assertSee('Rangkaian Pemilik')
            ->assertDontSee('MODE DEMO LOKAL')
            ->assertDontSee('DEMO · contoh');

        $this->assertDatabaseCount('products', 1);
    }

    public function test_demo_catalog_requires_local_environment_and_enabled_config(): void
    {
        config([
            'app.env' => 'local',
            'catalog.demo_enabled' => false,
        ]);

        $this->get('/katalog')
            ->assertOk()
            ->assertSee('0 rangkaian')
            ->assertDontSee('Mawar Merona Elegance');

        config([
            'app.env' => 'production',
            'catalog.demo_enabled' => true,
        ]);

        $this->get('/katalog')
            ->assertOk()
            ->assertSee('0 rangkaian')
            ->assertDontSee('Pastel Dream Bouquet');
    }

    public function test_catalog_product_demo_image_uses_local_asset_and_label(): void
    {
        $category = Category::create([
            'name' => 'Buket Bunga',
            'slug' => 'buket-bunga-demo-images',
            'description' => null,
            'is_active' => true,
        ]);
        Product::create([
            'category_id' => $category->id,
            'name' => 'Mawar Merona Elegance',
            'slug' => 'mawar-merona-elegance',
            'price' => 185000,
            'description' => 'Contoh rangkaian untuk pengujian.',
            'image_path' => 'demo/flowers/mawar-merah.webp',
            'is_available' => true,
        ]);

        $this->get('/katalog')
            ->assertOk()
            ->assertSee('images/demo/flowers/mawar-merah.webp', false)
            ->assertSee('Foto demonstrasi');

        $this->get(route('catalog.show', 'mawar-merona-elegance'))
            ->assertOk()
            ->assertSee('images/demo/flowers/mawar-merah.webp', false)
            ->assertSee('images/demo/flowers/mixed-rose-bouquet.webp', false)
            ->assertSee('Foto demonstrasi · bukan foto asli BLOOMÉ');

        Product::create([
            'category_id' => $category->id,
            'name' => 'Pastel Dream Bouquet',
            'slug' => 'pastel-dream-bouquet',
            'price' => 220000,
            'description' => 'Contoh rangkaian untuk pengujian.',
            'image_path' => 'demo/flowers/buket-pastel.webp',
            'is_available' => true,
        ]);

        $this->get(route('catalog.show', 'pastel-dream-bouquet'))
            ->assertOk()
            ->assertSee('images/demo/flowers/tulip-bouquet.webp', false)
            ->assertSee('Tampilkan foto 3 dari 3');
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

    public function test_unavailable_product_is_listed_with_read_only_detail(): void
    {
        $category = Category::create([
            'name' => 'Koleksi Tersembunyi',
            'slug' => 'koleksi-tersembunyi',
            'description' => null,
            'is_active' => true,
        ]);
        Product::create([
            'category_id' => $category->id,
            'name' => 'Produk Habis',
            'slug' => 'produk-habis',
            'price' => 150000,
            'description' => 'Tidak tersedia',
            'image_path' => null,
            'is_available' => false,
        ]);

        $this->get('/katalog')
            ->assertOk()
            ->assertSee('Produk Habis')
            ->assertSee('Habis')
            ->assertSee('availability-badge--unavailable', false);

        $this->get('/katalog/produk-habis')
            ->assertOk()
            ->assertSee('Habis untuk sementara')
            ->assertDontSee('data-estimator-form')
            ->assertDontSee('Pesan via WhatsApp');
    }

    public function test_unavailable_product_estimate_is_not_found(): void
    {
        $category = Category::create([
            'name' => 'Koleksi Habis',
            'slug' => 'koleksi-habis',
            'description' => null,
            'is_active' => true,
        ]);
        Product::create([
            'category_id' => $category->id,
            'name' => 'Estimasi Habis',
            'slug' => 'estimasi-habis',
            'price' => 100000,
            'description' => null,
            'image_path' => null,
            'is_available' => false,
        ]);

        $this->postJson('/katalog/estimasi-habis/estimasi', [
            'option_value_ids' => [],
            'add_on_ids' => [],
        ])->assertNotFound();
    }

    public function test_product_detail_displays_saved_add_on_description(): void
    {
        $category = Category::create([
            'name' => 'Rangkaian Bunga',
            'slug' => 'rangkaian-bunga',
            'description' => null,
            'is_active' => true,
        ]);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Buket Personal',
            'slug' => 'buket-personal',
            'price' => 150000,
            'description' => null,
            'image_path' => null,
            'is_available' => true,
        ]);
        $addOn = AddOn::create([
            'name' => 'Kartu ucapan',
            'price' => 10000,
            'description' => 'Kartu kecil untuk menyampaikan pesan Anda.',
            'image_path' => null,
            'is_available' => true,
        ]);
        $product->addOns()->attach($addOn->id);

        $this->get('/katalog/buket-personal')
            ->assertOk()
            ->assertSee('Kartu kecil untuk menyampaikan pesan Anda.');
    }

    public function test_nested_radio_option_ids_are_flattened_for_estimation(): void
    {
        $category = Category::create([
            'name' => 'Test Category',
            'slug' => 'test-nested-options',
            'description' => null,
            'is_active' => true,
        ]);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Nested Option Bouquet',
            'slug' => 'nested-option-bouquet',
            'price' => 100000,
            'description' => null,
            'image_path' => null,
            'is_available' => true,
        ]);
        $firstOption = PersonalizationOption::create([
            'name' => 'Warna',
            'type' => 'radio',
            'is_required' => true,
        ]);
        $firstValue = PersonalizationValue::create([
            'option_id' => $firstOption->id,
            'value_name' => 'Pink',
            'additional_price' => 10000,
            'is_available' => true,
        ]);
        $secondOption = PersonalizationOption::create([
            'name' => 'Ukuran',
            'type' => 'radio',
            'is_required' => true,
        ]);
        $secondValue = PersonalizationValue::create([
            'option_id' => $secondOption->id,
            'value_name' => 'Sedang',
            'additional_price' => 20000,
            'is_available' => true,
        ]);
        $firstOption->products()->attach($product->id);
        $secondOption->products()->attach($product->id);

        $this->postJson('/katalog/nested-option-bouquet/estimasi', [
            'option_value_ids' => [
                (string) $firstOption->id => $firstValue->id,
                (string) $secondOption->id => $secondValue->id,
            ],
            'add_on_ids' => [],
        ])
            ->assertOk()
            ->assertJson([
                'personalization_total' => 30000.0,
                'estimated_total' => 130000.0,
            ]);
    }

    public function test_inactive_categories_are_hidden_from_public_pages(): void
    {
        Category::create([
        'name' => 'Kategori Aktif',
        'slug' => 'kategori-aktif',
        'description' => null,
        'is_active' => true,
        ]);
        Category::create([
        'name' => 'Kategori Tidak Aktif',
        'slug' => 'kategori-tidak-aktif',
        'description' => null,
        'is_active' => false,
        ]);

        $this->get('/')->assertOk()->assertSee('Kategori Aktif')->assertDontSee('Kategori Tidak Aktif');
        $this->get('/katalog')->assertOk()->assertSee('Kategori Aktif')->assertDontSee('Kategori Tidak Aktif');
    }

    public function test_products_in_inactive_categories_are_not_publicly_accessible(): void
    {
        $category = Category::create([
            'name' => 'Kategori Nonaktif',
            'slug' => 'kategori-nonaktif',
            'description' => null,
            'is_active' => false,
        ]);
        Product::create([
            'category_id' => $category->id,
            'name' => 'Produk Kategori Nonaktif',
            'slug' => 'produk-kategori-nonaktif',
            'price' => 100000,
            'description' => null,
            'image_path' => null,
            'is_available' => true,
        ]);

        $this->get('/')
            ->assertOk()
            ->assertDontSee('Produk Kategori Nonaktif');
        $this->get('/katalog')
            ->assertOk()
            ->assertDontSee('Produk Kategori Nonaktif');
        $this->get('/katalog/produk-kategori-nonaktif')->assertNotFound();
        $this->postJson('/katalog/produk-kategori-nonaktif/estimasi', [
            'option_value_ids' => [],
            'add_on_ids' => [],
        ])->assertNotFound();
    }

    public function test_admin_can_update_category_active_status(): void
    {
        $admin = Admin::create([
        'name' => 'Test Admin',
        'email' => 'category-admin@example.test',
        'password' => bcrypt('password123'),
        ]);
        $category = Category::create([
        'name' => 'Kategori Lama',
        'slug' => 'kategori-lama',
        'description' => null,
        'is_active' => true,
        ]);

        $this->actingAs($admin, 'admin')
        ->put('/admin/kategori/' . $category->id, [
            'name' => 'Kategori Baru',
            'description' => 'Deskripsi baru',
            'is_active' => 0,
        ])
        ->assertRedirect();

        $this->assertDatabaseHas('categories', [
        'id' => $category->id,
        'name' => 'Kategori Baru',
        'is_active' => false,
        ]);
    }

    public function test_admin_can_mark_product_unavailable_without_replacing_image(): void
    {
        $admin = Admin::create([
        'name' => 'Test Admin',
        'email' => 'product-admin@example.test',
        'password' => bcrypt('password123'),
        ]);
        $category = Category::create([
        'name' => 'Kategori Produk',
        'slug' => 'kategori-produk',
        'description' => null,
        'is_active' => true,
        ]);
        $product = Product::create([
        'category_id' => $category->id,
        'name' => 'Produk Admin',
        'slug' => 'produk-admin',
        'price' => 150000,
        'description' => 'Deskripsi produk',
        'image_path' => null,
        'is_available' => true,
        ]);

        $this->actingAs($admin, 'admin')
        ->put('/admin/produk/' . $product->id, [
            'category_id' => $category->id,
            'name' => 'Produk Admin',
            'price' => 150000,
            'description' => 'Deskripsi produk',
        ])
        ->assertRedirect();

        $this->assertDatabaseHas('products', [
        'id' => $product->id,
        'is_available' => false,
        ]);
    }

    public function test_admin_master_pages_render_when_authenticated(): void
    {
        $admin = Admin::create([
        'name' => 'Test Admin',
        'email' => 'master-admin@example.test',
        'password' => bcrypt('password123'),
        ]);

        foreach ([
        '/admin/dashboard',
        '/admin/produk',
        '/admin/kategori',
        '/admin/personalisasi',
        '/admin/add-on',
        '/admin/pengaturan',
        ] as $path) {
        $this->actingAs($admin, 'admin')->get($path)->assertOk();
        }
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
