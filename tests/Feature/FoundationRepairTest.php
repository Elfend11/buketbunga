<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\Admin;
use App\Models\PersonalizationOption;
use App\Models\PersonalizationValue;
use App\Models\AddOn;
use App\Models\BusinessSetting;
use App\Models\ProductImage;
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

    public function test_homepage_does_not_render_unsaved_catalog_products(): void
    {
        $response = $this->get('/')
            ->assertOk()
            ->assertDontSee('Buket unggulan')
            ->assertDontSee('Buket Pita Kotak Pink')
            ->assertDontSee('Buket Lily Burgundy')
            ->assertDontSee('Rp 190.000')
            ->assertDontSee('Temukan koleksi')
            ->assertDontSee('Dibuat personal')
            ->assertDontSee('DEMO')
            ->assertDontSee('Harga demonstrasi')
            ->assertDontSee('Buket Baby Breath Pink');

        $this->assertSame(0, substr_count($response->getContent(), 'class="product-card"'));
    }

    public function test_customer_pages_do_not_render_catalog_photos_without_saved_products(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertDontSee('images/demo/flowers/', false)
            ->assertDontSee('Foto demonstrasi')
            ->assertDontSee('DEMO · contoh');

        $this->get('/katalog')
            ->assertOk()
            ->assertDontSee('images/demo/flowers/', false)
            ->assertDontSee('images/bloome/', false)
            ->assertDontSee('Foto demonstrasi')
            ->assertDontSee('DEMO · contoh');

        $this->get(route('static.about'))
            ->assertOk()
            ->assertDontSee('images/demo/flowers/', false);
    }

    public function test_customer_catalog_and_custom_forms_hide_add_on_selection_without_removing_saved_data(): void
    {
        $category = Category::create([
            'name' => 'Buket Bunga',
            'slug' => 'buket-bunga-tanpa-addon',
            'is_active' => true,
        ]);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Buket Tanpa Pilihan Add-on',
            'slug' => 'buket-tanpa-pilihan-addon',
            'price' => 180000,
            'price_confirmed' => true,
            'is_available' => true,
        ]);
        $addOn = AddOn::create([
            'name' => 'Add-on historis saja',
            'price' => 15000,
            'is_available' => true,
        ]);
        $product->addOns()->attach($addOn->id);

        $this->get(route('catalog.show', $product->slug))
            ->assertOk()
            ->assertSee($product->name)
            ->assertDontSee('Add-on historis saja')
            ->assertDontSee('add_on_ids[]', false)
            ->assertDontSee('addon-choice', false);

        $this->get(route('custom.create'))
            ->assertOk()
            ->assertDontSee('Add-on historis saja')
            ->assertDontSee('catalog_add_on_ids', false)
            ->assertDontSee('custom-catalog-addons', false);

        $this->assertDatabaseHas('add_ons', ['id' => $addOn->id]);
        $this->assertDatabaseHas('product_add_ons', [
            'product_id' => $product->id,
            'add_on_id' => $addOn->id,
        ]);
    }

    public function test_customer_photo_slides_use_saved_product_images(): void
    {
        $category = Category::create([
            'name' => 'Buket Bunga',
            'slug' => 'buket-bunga-foto-tersimpan',
            'is_active' => true,
        ]);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Buket Foto Tersimpan',
            'slug' => 'buket-foto-tersimpan',
            'price' => 180000,
            'price_confirmed' => true,
            'description' => 'Produk untuk uji galeri katalog.',
            'image_path' => 'bloome/buket-pita-kotak-pink.jpeg',
            'is_available' => true,
        ]);
        ProductImage::create([
            'product_id' => $product->id,
            'image_path' => 'bloome/buket-lily-burgundy.jpeg',
            'sort_order' => 1,
            'is_primary' => false,
        ]);

        $pages = [route('home'), route('catalog.index'), route('static.about')];

        foreach ($pages as $page) {
            $content = $this->get($page)->assertOk()->getContent();
            $this->assertSame(2, substr_count($content, 'class="photo-slide '));
            $this->assertSame(2, substr_count($content, 'data-photo-to='));
            $this->assertStringContainsString('data-interval="7000"', $content);
            $this->assertStringContainsString('data-photo-prev', $content);
            $this->assertStringContainsString('data-photo-next', $content);
            $this->assertStringNotContainsString('ASSET-CREDITS.md', $content);
            $this->assertStringNotContainsString('commons.wikimedia.org', $content);
            $this->assertStringContainsString('images/bloome/buket-pita-kotak-pink.jpeg', $content);
            $this->assertStringContainsString('images/bloome/buket-lily-burgundy.jpeg', $content);
            $this->assertStringNotContainsString('images/demo/flowers/', $content);
        }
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

    public function test_about_page_shows_business_contact_details_and_direct_links(): void
    {
        config(['services.bloome.whatsapp_number' => '081545075771']);
        BusinessSetting::query()->where('key', 'whatsapp_number')->delete();
        $expectedUrl = app(\App\Services\WhatsAppLinkGeneratorService::class)->generateCustomConsultationLink();

        $response = $this->get(route('static.about'))
            ->assertOk()
            ->assertSee('BLOOMÉ — Flowers & Stories')
            ->assertSee('mailto:nabilafebriyaniadhaamanda@gmail.com', false)
            ->assertSee('081545075771')
            ->assertSee('href="' . $expectedUrl . '"', false)
            ->assertSee('https://wa.me/6281545075771?', false)
            ->assertSee('Jl. Cipto Mangunkusumo, Simpang Tiga, Kec. Loa Janan Ilir, Kota Samarinda, Kalimantan Timur 75132')
            ->assertSee('Pelanggan dapat menjelajahi katalog, memilih personalisasi, melihat estimasi harga');
        $visibleText = mb_strtolower(html_entity_decode(strip_tags($response->getContent()), ENT_QUOTES, 'UTF-8'));

        $this->assertStringNotContainsString('demo', $visibleText);
        $this->assertStringNotContainsString('placeholder', $visibleText);

        BusinessSetting::set('whatsapp_number', '6281234567890', 'contact');
        $this->get(route('static.about'))
            ->assertOk()
            ->assertSee('6281234567890')
            ->assertSee('https://wa.me/6281234567890?', false);
    }

    public function test_shared_layout_has_three_main_links_and_a_minimal_signature_footer(): void
    {
        $pages = [
            route('home'),
            route('catalog.index'),
            route('static.about'),
            route('static.contact'),
            route('custom.create'),
        ];

        foreach ($pages as $page) {
            $content = $this->get($page)->assertOk()->getContent();
            preg_match('/<nav class="main-nav" id="main-navigation"[^>]*>(.*?)<\/nav>/s', $content, $nav);
            preg_match_all('/<a href="([^"]+)">([^<]+)<\/a>/', $nav[1] ?? '', $links);

            $this->assertSame(
                [route('home'), route('catalog.index'), route('static.about')],
                $links[1],
                "Unexpected main navigation links on {$page}"
            );
            $this->assertSame(['Beranda', 'Katalog', 'Tentang'], $links[2]);

            preg_match('/<footer class="site-footer">(.*?)<\/footer>/s', $content, $footer);
            $footerText = preg_replace('/\s+/', ' ', strip_tags($footer[1] ?? ''));
            $this->assertSame('BLOOMÉ', trim($footerText), "Unexpected footer content on {$page}");
        }
    }

    public function test_contact_page_retains_business_contacts_and_whatsapp_action(): void
    {
        config(['services.bloome.whatsapp_number' => '081545075771']);
        BusinessSetting::query()->where('key', 'whatsapp_number')->delete();

        $this->get(route('static.contact'))
            ->assertOk()
            ->assertSee('mailto:nabilafebriyaniadhaamanda@gmail.com', false)
            ->assertSee('Jalan Cipto Mangunkusumo, Simpang Tiga, Loa Janan Ilir, Kota Samarinda, Kalimantan Timur')
            ->assertSee('Hubungi via WhatsApp')
            ->assertSee('https://wa.me/6281545075771', false);

        BusinessSetting::set('whatsapp_number', '6281234567890', 'contact');

        $this->get(route('static.contact'))
            ->assertOk()
            ->assertSee('https://wa.me/6281234567890?', false)
            ->assertSee('Mulai Chat di Website');

        $this->get(route('custom.create'))
            ->assertOk()
            ->assertSee('Buat Ringkasan Pesanan')
            ->assertSee('data-custom-review', false)
            ->assertSee(route('chat.start'), false)
            ->assertDontSee('Buka WhatsApp untuk konsultasi');
    }

    public function test_empty_catalog_does_not_render_unpersisted_photos(): void
    {
        $catalogResponse = $this->get('/katalog')
            ->assertOk()
            ->assertSee('0 rangkaian ditemukan')
            ->assertDontSee('Buket Pita Kotak Pink')
            ->assertDontSee('Buket Lily Burgundy')
            ->assertDontSee('Buket Baby Breath Pink')
            ->assertDontSee('images/bloome/', false)
            ->assertDontSee('images/demo/flowers/', false)
            ->assertSee('Cari rangkaian')
            ->assertDontSee('Referensi demo');

        $this->assertSame(0, substr_count($catalogResponse->getContent(), 'class="product-card"'));
        $this->assertSame(0, substr_count($catalogResponse->getContent(), 'class="visual-gallery-card"'));

        $this->get('/katalog?sort=termurah')
            ->assertOk()
            ->assertSee('0 rangkaian ditemukan');

        $this->get('/katalog?sort=termahal')
            ->assertOk()
            ->assertSee('0 rangkaian ditemukan');

        $this->get('/katalog?kategori=buket-bunga')
            ->assertOk()
            ->assertSee('0 rangkaian ditemukan');

        $this->get('/katalog?kategori=buket-snack')
            ->assertOk()
            ->assertSee('0 rangkaian ditemukan');

        $this->get('/katalog?q=baby+breath')
            ->assertOk()
            ->assertSee('0 rangkaian ditemukan')
            ->assertDontSee('class="visual-gallery-card"', false);

        $this->assertDatabaseCount('products', 0);
    }

    public function test_catalog_search_filters_saved_products_and_preserves_other_filters(): void
    {
        $category = Category::create([
            'name' => 'Buket Mawar',
            'slug' => 'buket-mawar',
            'description' => null,
            'is_active' => true,
        ]);
        Product::create([
            'category_id' => $category->id,
            'name' => 'Senja Merona',
            'slug' => 'senja-merona',
            'price' => 180000,
            'description' => 'Rangkaian mawar bernuansa pink.',
            'image_path' => null,
            'is_available' => true,
        ]);
        Product::create([
            'category_id' => $category->id,
            'name' => 'Lily Lembut',
            'slug' => 'lily-lembut',
            'price' => 220000,
            'description' => 'Rangkaian lily bernuansa putih.',
            'image_path' => null,
            'is_available' => true,
        ]);

        $this->get('/katalog?q=senja&kategori=buket-mawar&sort=termurah')
            ->assertOk()
            ->assertSee('1 rangkaian ditemukan')
            ->assertSee('Senja Merona')
            ->assertDontSee('Lily Lembut');
    }

    public function test_saved_products_are_the_only_catalog_source(): void
    {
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
            ->assertDontSee('DEMO · contoh')
            ->assertDontSee('MODE DEMO LOKAL');

        $this->assertDatabaseCount('products', 1);
    }

    public function test_unsaved_catalog_references_are_not_rendered_in_local_or_production(): void
    {
        config(['app.env' => 'local']);

        $this->get('/katalog')
            ->assertOk()
            ->assertSee('0 rangkaian ditemukan')
            ->assertDontSee('Mawar Merona Elegance');

        config(['app.env' => 'production']);

        $this->get('/katalog')
            ->assertOk()
            ->assertSee('0 rangkaian ditemukan')
            ->assertDontSee('Pastel Dream Bouquet');
    }

    public function test_catalog_product_local_image_has_no_demo_copy(): void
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
            ->assertDontSee('Foto demonstrasi')
            ->assertDontSee('DEMO · contoh');

        $this->get(route('catalog.show', 'mawar-merona-elegance'))
            ->assertOk()
            ->assertSee('images/demo/flowers/mawar-merah.webp', false)
            ->assertDontSee('images/demo/flowers/mixed-rose-bouquet.webp', false)
            ->assertDontSee('Foto demonstrasi')
            ->assertDontSee('DEMO · contoh');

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
            ->assertSee('images/demo/flowers/buket-pastel.webp', false)
            ->assertDontSee('Tampilkan foto 3 dari 3')
            ->assertDontSee('Foto demonstrasi');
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
        ])->assertUnprocessable()->assertJsonValidationErrors('option_value_ids');

        $this->postJson('/katalog/test-bouquet/estimasi', [
            'option_value_ids' => [],
            'add_on_ids' => [999],
        ])->assertUnprocessable()->assertJsonValidationErrors('add_on_ids');
    }

    public function test_admin_login_alias_uses_shared_login_and_logout_is_protected_by_post(): void
    {
        $this->get('/admin/login')->assertRedirect('/login');
        $this->get('/login')->assertOk()->assertSee('Masuk ke BLOOMÉ');
        $this->post('/admin/logout')->assertRedirect('/login');
    }

    public function test_legacy_whatsapp_transaction_routes_are_not_registered(): void
    {
        $forbiddenPaths = [
            '/pesan/test-bouquet',
            '/pembayaran/BLM-TEST',
            '/lacak-pesanan',
            '/lacak-pesanan/BLM-TEST',
            '/whatsapp-order/BLM-TEST',
        ];

        foreach ($forbiddenPaths as $path) {
            $this->get($path)->assertNotFound();
        }
    }

    public function test_custom_consultation_leads_to_authenticated_chat_and_orders_table_exists(): void
    {
        $this->get('/custom-bouquet')
            ->assertOk()
            ->assertSee('Buat Ringkasan Pesanan')
            ->assertSee('data-custom-bouquet-form', false)
            ->assertSee(route('chat.start'), false);

        $this->assertTrue(Schema::hasTable('orders'));
        $this->assertTrue(Schema::hasTable('order_items'));
        $this->assertTrue(Schema::hasTable('order_status_histories'));
        $this->assertTrue(Schema::hasTable('conversations'));
        $this->assertTrue(Schema::hasTable('conversation_messages'));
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
        ])->assertUnprocessable();
    }

    public function test_catalog_pages_and_empty_state_render(): void
    {
        $this->get('/')->assertOk();
        $this->get('/katalog')->assertOk()->assertSee('Katalog sedang disiapkan');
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
        ])->assertNotFound();
    }

    public function test_product_detail_hides_saved_add_on_without_removing_it(): void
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
            ->assertDontSee('Kartu kecil untuk menyampaikan pesan Anda.')
            ->assertDontSee('add_on_ids[]', false);

        $this->assertDatabaseHas('add_ons', ['id' => $addOn->id]);
        $this->assertDatabaseHas('product_add_ons', [
            'product_id' => $product->id,
            'add_on_id' => $addOn->id,
        ]);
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

        $this->get('/')->assertOk()->assertDontSee('Kategori Aktif')->assertDontSee('Kategori Tidak Aktif');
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
        '/admin/pengaturan',
        ] as $path) {
        $this->actingAs($admin, 'admin')->get($path)->assertOk();
        }
    }

    public function test_estimate_uses_personalization_and_rejects_add_on_ids(): void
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
            'note' => 'Pesan test',
        ])
            ->assertOk()
            ->assertJson([
                'base_price' => 150000.0,
                'personalization_total' => 25000.0,
                'estimated_total' => 175000.0,
            ]);
        $this->postJson('/katalog/functional-test-bouquet/estimasi', [
            'option_value_ids' => [$value->id],
            'add_on_ids' => [$addOn->id],
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('add_on_ids');
    }

    public function test_estimate_rejects_unavailable_or_unrelated_add_on_ids(): void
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
            ->assertUnprocessable()
            ->assertJsonValidationErrors('add_on_ids');
    }

    public function test_catalog_ordering_uses_website_chat_instead_of_whatsapp_number(): void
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
            ->assertSee('Pesan lewat Chat')
            ->assertSee('chat/mulai?product=no-whatsapp-bouquet', false)
            ->assertDontSee('Pesan via WhatsApp')
            ->assertDontSee('Nomor WhatsApp');
    }

    public function test_whatsapp_order_message_includes_selected_choices_and_product_url(): void
    {
        config(['services.bloome.whatsapp_number' => '081545075771']);
        BusinessSetting::query()->where('key', 'whatsapp_number')->delete();

        $category = Category::create([
            'name' => 'Test Category',
            'slug' => 'test-category',
            'description' => null,
            'is_active' => true,
        ]);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Pink Lily Bouquet',
            'slug' => 'pink-lily-bouquet',
            'price' => 180000,
            'description' => 'Pink flowers',
            'image_path' => null,
            'is_available' => true,
        ]);

        $link = app(\App\Services\WhatsAppLinkGeneratorService::class)
            ->generateCatalogOrderLink(
                $product,
                ['Wrapping: blush pink'],
                ['Kartu ucapan'],
                205000,
                'Selamat wisuda'
            );

        $this->assertNotNull($link);
        $this->assertSame('/6281545075771', parse_url($link, PHP_URL_PATH));
        parse_str((string) parse_url($link, PHP_URL_QUERY), $query);
        $message = $query['text'] ?? '';

        $this->assertStringContainsString(route('catalog.show', $product->slug), $message);
        $this->assertStringContainsString('Wrapping: blush pink', $message);
        $this->assertStringContainsString('Kartu ucapan', $message);
        $this->assertStringContainsString('Selamat wisuda', $message);
        $this->assertStringContainsString('205.000', $message);
    }

    public function test_admin_master_data_routes_require_authentication(): void
    {
        $paths = [
            '/admin/dashboard',
            '/admin/produk',
            '/admin/kategori',
            '/admin/personalisasi',
            '/admin/pengaturan',
        ];

        foreach ($paths as $path) {
            $this->get($path)->assertRedirect('/login');
        }
    }
}
