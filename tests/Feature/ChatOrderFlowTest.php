<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\AddOn;
use App\Models\Category;
use App\Models\Conversation;
use App\Models\ConversationMessage;
use App\Models\Order;
use App\Models\PersonalizationOption;
use App\Models\PersonalizationValue;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\CatalogProductSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ChatOrderFlowTest extends TestCase
{
    use RefreshDatabase;

    private array $isolatedStorageRoots = [];

    protected function tearDown(): void
    {
        foreach ($this->isolatedStorageRoots as $root) {
            File::deleteDirectory($root);
        }

        Storage::forgetDisk('local');
        parent::tearDown();
    }

    private function useIsolatedLocalDisk(string $directory): void
    {
        $root = storage_path('framework/testing/' . $directory . '-' . uniqid('', true));
        $this->isolatedStorageRoots[] = $root;

        Storage::set('local', Storage::build([
            'driver' => 'local',
            'root' => $root,
        ]));
    }

    private function makeUser(string $email = 'customer@example.test'): User
    {
        return User::create([
            'name' => 'Pelanggan BLOOMÉ',
            'email' => $email,
            'phone' => '08123456789',
            'address' => 'Jl. Cerita Indah No. 1, Samarinda',
            'password' => 'password123',
        ]);
    }

    private function makeAdmin(string $email = 'owner@example.test'): Admin
    {
        return Admin::create([
            'name' => 'Owner BLOOMÉ',
            'email' => $email,
            'password' => 'password123',
        ]);
    }

    private function makeProduct(string $name = 'Buket Mawar Pink'): Product
    {
        $category = Category::firstOrCreate(
            ['slug' => 'buket-bunga-test'],
            ['name' => 'Buket Bunga', 'description' => null, 'is_active' => true]
        );

        return Product::create([
            'category_id' => $category->id,
            'name' => $name,
            'slug' => \Illuminate\Support\Str::slug($name),
            'price' => 150000,
            'description' => 'Rangkaian mawar segar untuk pengujian.',
            'image_path' => null,
            'is_available' => true,
        ]);
    }

    private function makeConversation(User $user): Conversation
    {
        return Conversation::create([
            'user_id' => $user->id,
            'subject' => 'Konsultasi & Pemesanan BLOOMÉ',
            'status' => Conversation::STATUS_BOT_ACTIVE,
            'bot_state' => 'main_menu',
            'last_message_at' => now(),
        ]);
    }

    private function quoteActionData(Order $order): array
    {
        return ['quote_action_token' => $order->fresh()->quoteActionToken()];
    }

    public function test_guest_nav_hides_chat_and_orders_but_logged_in_customer_sees_them(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertDontSee(route('chat.index'), false)
            ->assertDontSee(route('chat.start'), false)
            ->assertDontSee(route('orders.index'), false)
            ->assertSee(route('login'), false)
            ->assertSee(route('register'), false);

        $user = $this->makeUser();

        $this->actingAs($user, 'web')
            ->get(route('home'))
            ->assertOk()
            ->assertSee(route('chat.index'), false)
            ->assertSee(route('orders.index'), false)
            ->assertSee('Keluar');
    }

    public function test_login_and_registration_password_fields_have_visibility_toggles(): void
    {
        foreach ([route('login'), route('register')] as $url) {
            $this->get($url)
                ->assertOk()
                ->assertSee('data-password-toggle', false)
                ->assertSee('aria-label="Tampilkan', false)
                ->assertSee('aria-pressed="false"', false);
        }

        $this->get(route('admin.login'))->assertRedirect(route('login'));

        $this->get(route('register'))
            ->assertOk()
            ->assertSee('name="password_confirmation"', false)
            ->assertSee('Tampilkan konfirmasi kata sandi', false);
    }

    public function test_guest_cannot_access_customer_chat_or_orders(): void
    {
        $user = $this->makeUser();
        $conversation = $this->makeConversation($user);

        $this->get(route('chat.index'))->assertRedirect(route('login'));
        $this->get(route('chat.show', $conversation))->assertRedirect(route('login'));
        $this->get(route('orders.index'))->assertRedirect(route('login'));
        $this->post(route('chat.messages.store', $conversation), ['body' => 'Halo'])->assertRedirect(route('login'));
    }

    public function test_admin_chat_and_order_routes_require_admin_authentication(): void
    {
        $user = $this->makeUser();
        $conversation = $this->makeConversation($user);

        $this->get(route('admin.chat.index'))->assertRedirect(route('login'));
        $this->get(route('admin.chat.show', $conversation))->assertRedirect(route('login'));
        $this->get(route('admin.orders.index'))->assertRedirect(route('login'));
    }

    public function test_customer_chat_assistant_flow_renders_and_replies(): void
    {
        $user = $this->makeUser();
        $product = $this->makeProduct();

        $this->actingAs($user, 'web')
            ->post(route('chat.create'))
            ->assertRedirect();

        $conversation = Conversation::where('user_id', $user->id)->firstOrFail();

        $this->assertDatabaseHas('conversation_messages', [
            'conversation_id' => $conversation->id,
            'sender_type' => ConversationMessage::SENDER_ASSISTANT,
            'message_type' => ConversationMessage::TYPE_MENU,
        ]);

        $this->actingAs($user, 'web')
            ->get(route('chat.show', $conversation))
            ->assertOk()
            ->assertSee('Asisten BLOOMÉ')
            ->assertSee('id="chat-vue-root"', false)
            ->assertSee('data-initial-messages=', false);

        $this->actingAs($user, 'web')
            ->post(route('chat.messages.store', $conversation), ['body' => '1'])
            ->assertRedirect(route('chat.show', $conversation));

        $this->assertDatabaseHas('conversation_messages', [
            'conversation_id' => $conversation->id,
            'sender_type' => ConversationMessage::SENDER_ASSISTANT,
            'message_type' => ConversationMessage::TYPE_PRODUCT_CARD,
            'product_id' => $product->id,
        ]);
    }

    public function test_chat_get_pages_do_not_create_conversations_or_orders(): void
    {
        $user = $this->makeUser('get-side-effect@example.test');
        $product = $this->makeProduct('Buket Tanpa Efek GET');

        $this->actingAs($user, 'web')
            ->get(route('chat.start'))
            ->assertOk()
            ->assertSee('Mulai konsultasi');
        $this->assertDatabaseCount('conversations', 0);
        $this->assertDatabaseCount('orders', 0);

        $this->actingAs($user, 'web')
            ->get(route('chat.start', ['product' => $product->slug]))
            ->assertOk()
            ->assertSee('Konfirmasi pilihan');
        $this->assertDatabaseCount('conversations', 0);
        $this->assertDatabaseCount('orders', 0);

        $this->actingAs($user, 'web')
            ->post(route('chat.order.create'), [
                'product' => $product->slug,
                'quantity' => 1,
            ])
            ->assertRedirect();
        $this->assertDatabaseCount('conversations', 1);
        $this->assertDatabaseCount('orders', 1);
    }

    public function test_estimated_catalog_choices_stay_in_session_until_order_submission(): void
    {
        $user = $this->makeUser('catalog-intent@example.test');
        $product = $this->makeProduct('Buket Intent Aman');
        $option = PersonalizationOption::create([
            'name' => 'Warna wrapping',
            'type' => 'select',
            'is_required' => true,
        ]);
        $selectedValue = PersonalizationValue::create([
            'option_id' => $option->id,
            'value_name' => 'Cream',
            'additional_price' => 10000,
            'is_available' => true,
        ]);
        $tamperedValue = PersonalizationValue::create([
            'option_id' => $option->id,
            'value_name' => 'Burgundy',
            'additional_price' => 20000,
            'is_available' => true,
        ]);
        $product->personalizationOptions()->attach($option);

        $estimate = $this->actingAs($user, 'web')->postJson(
            route('catalog.estimate', $product->slug),
            [
                'option_value_ids' => [$selectedValue->id],
                'quantity' => 2,
                'note' => 'Catatan privat, jangan tampil di URL',
            ]
        )->assertOk()->json();

        $this->assertStringNotContainsString('Catatan privat', $estimate['chat_order_url']);
        $this->assertStringNotContainsString('Catatan', $estimate['chat_order_url']);
        $query = [];
        parse_str((string) parse_url($estimate['chat_order_url'], PHP_URL_QUERY), $query);
        $intentId = $query['intent'] ?? null;
        $this->assertIsString($intentId);

        $this->actingAs($user, 'web')->get($estimate['chat_order_url'])
            ->assertOk()
            ->assertSee('Cream')
            ->assertSee('Catatan privat, jangan tampil di URL');
        $this->assertDatabaseCount('orders', 0);

        $this->actingAs($user, 'web')->post(route('chat.order.create'), [
            'product' => $product->slug,
            'intent' => $intentId,
            'option_value_ids' => [$tamperedValue->id],
            'quantity' => 2,
        ])->assertRedirect();

        $item = \App\Models\OrderItem::whereHas('order', fn ($query) => $query->where('user_id', $user->id))
            ->firstOrFail();
        $this->assertSame('Cream', $item->personalization_summary[0]['value_name']);
        $this->assertSame(2, $item->quantity);
        $this->assertSame('Catatan privat, jangan tampil di URL', $item->notes);
    }

    public function test_new_chat_shows_one_welcome_menu_and_owner_choice_hands_off(): void
    {
        $user = $this->makeUser();

        $this->actingAs($user, 'web')
            ->post(route('chat.create'))
            ->assertRedirect();

        $conversation = Conversation::where('user_id', $user->id)->firstOrFail();
        $showChat = fn () => $this->actingAs($user, 'web')->get(route('chat.show', $conversation));

        $showChat()
            ->assertOk()
            ->assertSee('id="chat-vue-root"', false)
            ->assertSee('Lihat katalog dan pilih buket')
            ->assertSee('Chat langsung dengan owner');

        $showChat()->assertOk();
        $this->assertSame(
            1,
            $conversation->messages()
                ->where('sender_type', ConversationMessage::SENDER_ASSISTANT)
                ->where('message_type', ConversationMessage::TYPE_MENU)
                ->count()
        );

        $this->actingAs($user, 'web')
            ->postJson(route('chat.menu', $conversation), ['choice' => '4'])
            ->assertOk()
            ->assertJsonPath('conversation.status', Conversation::STATUS_WAITING_OWNER)
            ->assertJsonPath('messages.0.sender_type', ConversationMessage::SENDER_CUSTOMER)
            ->assertJsonPath('messages.0.body', '4. Chat langsung dengan owner')
            ->assertJsonPath('messages.1.sender_type', ConversationMessage::SENDER_SYSTEM);
    }

    public function test_custom_bouquet_form_uses_named_route_and_creates_a_chat_summary(): void
    {
        $user = $this->makeUser();

        $this->actingAs($user, 'web')
            ->post(route('chat.create'))
            ->assertRedirect();

        $conversation = Conversation::where('user_id', $user->id)->firstOrFail();

        $this->actingAs($user, 'web')
            ->post(route('chat.messages.store', $conversation), ['body' => '2'])
            ->assertRedirect(route('chat.show', $conversation));

        $customPrompt = $conversation->messages()
            ->where('sender_type', ConversationMessage::SENDER_ASSISTANT)
            ->where('message_type', ConversationMessage::TYPE_MENU)
            ->get()
            ->first(fn (ConversationMessage $message) => !empty($message->metadata['custom_page_url']));

        $this->assertNotNull($customPrompt);
        $this->assertSame(route('custom.create', [], false), $customPrompt->metadata['custom_page_url']);
        $this->assertSame('open_custom_modal', $customPrompt->metadata['choices'][0]['action']);

        $this->get(route('custom.create'))
            ->assertOk()
            ->assertSee('data-custom-bouquet-form', false)
            ->assertSee('action="' . route('chat.custom.start') . '"', false)
            ->assertSee('name="reference_image"', false)
            ->assertSee('Nama pemesan')
            ->assertSee('Tujuan atau momen pemberian')
            ->assertSee('Buat Ringkasan Pesanan');

        $invalidDetails = [
            'mode' => 'custom',
            'customer_name' => 'Pelanggan BLOOMÉ',
            'flower_type' => 'Mawar',
            'color_theme' => 'Blush pink',
            'size' => 'Sedang',
        ];

        $this->actingAs($user, 'web')
            ->post(route('chat.custom.start'), $invalidDetails)
            ->assertSessionHasErrors('occasion');
        $this->assertDatabaseCount('orders', 0);

        $details = $invalidDetails + [
            'budget' => '250000',
            'occasion' => 'Wisuda',
            'greeting_card' => 'Selamat wisuda!',
            'special_notes' => 'Pita warna burgundy',
        ];

        $this->actingAs($user, 'web')
            ->post(route('chat.custom.start'), $details)
            ->assertRedirect(route('chat.show', $conversation));

        $order = Order::where('user_id', $user->id)->firstOrFail();
        $this->assertSame(Order::TYPE_CUSTOM, $order->order_type);
        $this->assertSame(Order::STATUS_DRAFT, $order->status);
        $this->assertSame('Pelanggan BLOOMÉ', $order->custom_details['customer_name']);
        $this->assertSame('Wisuda', $order->custom_details['occasion']);
        $this->assertEquals(250000, $order->custom_details['budget']);

        $summary = $conversation->messages()
            ->where('message_type', ConversationMessage::TYPE_ORDER_SUMMARY)
            ->firstOrFail();
        $this->assertSame($order->id, $summary->order_id);
        $this->assertSame('Wisuda', $summary->metadata['custom_details']['occasion']);

        $this->actingAs($user, 'web')
            ->get(route('orders.index'))
            ->assertOk()
            ->assertSee('Budget pelanggan (estimasi)')
            ->assertSee('Rp 250.000');

        $this->actingAs($user, 'web')
            ->get(route('orders.show', $order))
            ->assertOk()
            ->assertSee('Budget pelanggan (estimasi)')
            ->assertSee('Menunggu konfirmasi harga owner');

        $admin = $this->makeAdmin();
        $this->actingAs($admin, 'admin')
            ->get(route('admin.orders.index'))
            ->assertOk()
            ->assertSee('Estimasi budget')
            ->assertSee('Rp 250.000');

        $this->actingAs($admin, 'admin')
            ->get(route('admin.orders.show', $order))
            ->assertOk()
            ->assertSee('Budget pelanggan (estimasi)')
            ->assertSee('Penawaran menjadi tahap pembayaran hanya setelah customer menyetujuinya.');
    }

    public function test_custom_reference_upload_is_validated_and_attached_to_the_chat_summary(): void
    {
        $this->useIsolatedLocalDisk('custom-reference-upload');
        $user = $this->makeUser('custom-photo@example.test');
        $details = [
            'customer_name' => $user->name,
            'flower_type' => 'Mawar',
            'color_theme' => 'Blush pink',
            'size' => 'Sedang',
            'budget' => '250000',
            'occasion' => 'Wisuda',
        ];

        $this->actingAs($user, 'web')
            ->from(route('custom.create'))
            ->post(route('chat.custom.start'), $details + [
                'reference_image' => UploadedFile::fake()->create('reference.pdf', 5, 'application/pdf'),
            ])
            ->assertSessionHasErrors('reference_image');

        $this->actingAs($user, 'web')
            ->from(route('custom.create'))
            ->post(route('chat.custom.start'), $details + [
                'reference_image' => UploadedFile::fake()->image('too-large.png')->size(5121),
            ])
            ->assertSessionHasErrors('reference_image');

        $this->assertDatabaseCount('orders', 0);

        $this->actingAs($user, 'web')
            ->post(route('chat.custom.start'), $details + [
                'reference_image' => UploadedFile::fake()->image('reference.png'),
            ])
            ->assertRedirect();

        $conversation = Conversation::where('user_id', $user->id)->firstOrFail();
        $imageMessage = $conversation->messages()
            ->where('message_type', ConversationMessage::TYPE_IMAGE)
            ->firstOrFail();
        $summary = $conversation->messages()
            ->where('message_type', ConversationMessage::TYPE_ORDER_SUMMARY)
            ->firstOrFail();
        $order = Order::where('user_id', $user->id)->firstOrFail();

        $this->assertSame(ConversationMessage::SENDER_CUSTOMER, $imageMessage->sender_type);
        $this->assertTrue(Storage::disk('local')->exists($imageMessage->attachment_path));
        $this->assertSame($imageMessage->id, $summary->metadata['custom_details']['reference_image_message_id']);
        $this->assertSame($imageMessage->id, $order->custom_details['reference_image_message_id']);

        $payload = $this->actingAs($user, 'web')
            ->getJson(route('chat.messages', $conversation))
            ->assertOk()
            ->json();
        $serializedImage = collect($payload['messages'])->firstWhere('id', $imageMessage->id);
        $serializedSummary = collect($payload['messages'])->firstWhere('id', $summary->id);

        $this->assertSame(route('chat.attachment', [$conversation, $imageMessage]), $serializedImage['attachment_url']);
        $this->assertSame(
            route('chat.attachment', [$conversation, $imageMessage]),
            $serializedSummary['metadata']['custom_details']['reference_image_url']
        );

    }

    public function test_customer_chat_product_cards_refresh_from_current_catalog_data(): void
    {
        $user = $this->makeUser('live-catalog-chat@example.test');
        $conversation = $this->makeConversation($user);
        $product = $this->makeProduct('Buket Mawar Live');

        $this->actingAs($user, 'web')
            ->postJson(route('chat.menu', $conversation), ['choice' => '1'])
            ->assertOk();

        $this->actingAs($user, 'web')
            ->getJson(route('chat.messages', $conversation))
            ->assertOk()
            ->assertJsonPath('product_cards.0.metadata.price', 150000)
            ->assertJsonPath('product_cards.0.metadata.is_available', true);

        $product->update(['price' => 210000]);
        $this->actingAs($user, 'web')
            ->getJson(route('chat.messages', $conversation))
            ->assertOk()
            ->assertJsonPath('product_cards.0.metadata.price', 210000);

        $product->update(['is_available' => false]);
        $this->actingAs($user, 'web')
            ->getJson(route('chat.messages', $conversation))
            ->assertOk()
            ->assertJsonPath('product_cards.0.metadata.is_available', false)
            ->assertJsonPath('product_cards.0.metadata.price', null)
            ->assertJsonPath('product_cards.0.metadata.detail_url', null);
    }

    public function test_assistant_catalog_consultation_lists_personalization_and_hides_add_ons(): void
    {
        $user = $this->makeUser('catalog-options-chat@example.test');
        $conversation = $this->makeConversation($user);
        $activeProduct = $this->makeProduct('Buket Aktif');
        $inactiveProduct = $this->makeProduct('Buket Tidak Aktif');
        $inactiveProduct->update(['is_available' => false]);

        $activeOption = PersonalizationOption::create([
            'name' => 'Wrapping aktif',
            'type' => 'radio',
            'is_required' => false,
        ]);
        PersonalizationValue::create([
            'option_id' => $activeOption->id,
            'value_name' => 'Blush',
            'additional_price' => 10000,
            'is_available' => true,
        ]);
        $inactiveOption = PersonalizationOption::create([
            'name' => 'Wrapping produk habis',
            'type' => 'radio',
            'is_required' => false,
        ]);
        PersonalizationValue::create([
            'option_id' => $inactiveOption->id,
            'value_name' => 'Gold',
            'additional_price' => 20000,
            'is_available' => true,
        ]);
        $activeProduct->personalizationOptions()->attach($activeOption);
        $inactiveProduct->personalizationOptions()->attach($inactiveOption);

        $activeAddOn = AddOn::create([
            'name' => 'Kartu aktif',
            'price' => 12000,
            'is_available' => true,
        ]);
        $inactiveAddOn = AddOn::create([
            'name' => 'Add-on produk habis',
            'price' => 30000,
            'is_available' => true,
        ]);
        $activeProduct->addOns()->attach($activeAddOn);
        $inactiveProduct->addOns()->attach($inactiveAddOn);

        $response = $this->actingAs($user, 'web')
            ->postJson(route('chat.menu', $conversation), ['choice' => '3'])
            ->assertOk();

        $assistantText = collect($response->json('messages'))
            ->pluck('body')
            ->filter()
            ->implode("\n");

        $this->assertStringContainsString('Wrapping aktif: Blush (+Rp 10.000)', $assistantText);
        $this->assertStringNotContainsString('Kartu aktif', $assistantText);
        $this->assertStringNotContainsString('Wrapping produk habis', $assistantText);
        $this->assertStringNotContainsString('Add-on produk habis', $assistantText);
        $this->assertStringNotContainsString('Add-on', $assistantText);
        $this->assertStringNotContainsString('sedang diperbarui', $assistantText);
    }

    public function test_imported_unconfirmed_product_is_visible_but_cannot_be_ordered_or_estimated(): void
    {
        $this->seed(CatalogProductSeeder::class);
        $product = Product::where('slug', 'buket-pita-kotak-pink')->firstOrFail();

        $this->get(route('catalog.index'))
            ->assertOk()
            ->assertSee($product->name)
            ->assertSee('Harga perlu dikonfirmasi')
            ->assertDontSee('Rp 190.000')
            ->assertSee($product->image_url, false);

        $this->get(route('catalog.show', $product->slug))
            ->assertOk()
            ->assertSee('Harga dan ketersediaan perlu dikonfirmasi')
            ->assertDontSee('Rp 190.000')
            ->assertDontSee('data-estimator-form', false);

        $user = $this->makeUser();
        $this->actingAs($user, 'web')
            ->get(route('chat.start', ['product' => $product->slug]))
            ->assertNotFound();

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_select_personalization_values_render_and_are_saved_with_catalog_order(): void
    {
        $user = $this->makeUser('select-customization@example.test');
        $product = $this->makeProduct('Buket Pilihan Select');
        $product->update(['image_path' => 'bloome/buket-mawar-pink.jpeg']);
        $option = PersonalizationOption::create([
            'name' => 'Ukuran buket',
            'type' => 'select',
            'is_required' => true,
        ]);
        $value = PersonalizationValue::create([
            'option_id' => $option->id,
            'value_name' => 'Sedang',
            'additional_price' => 25000,
            'is_available' => true,
        ]);
        $product->personalizationOptions()->attach($option);

        $this->get(route('catalog.show', $product->slug))
            ->assertOk()
            ->assertSee('name="option_value_ids[' . $option->id . ']"', false)
            ->assertSee('value="' . $value->id . '"', false)
            ->assertSee('Sedang');

        $this->actingAs($user, 'web')
            ->get(route('chat.start', [
                'product' => $product->slug,
                'option_value_ids' => [$value->id],
            ]))
            ->assertOk()
            ->assertSee('Konfirmasi pilihan')
            ->assertSee('Sedang');

        $this->actingAs($user, 'web')
            ->post(route('chat.order.create'), [
                'product' => $product->slug,
                'option_value_ids' => [$value->id],
                'quantity' => 1,
            ])
            ->assertRedirect();

        $item = \App\Models\OrderItem::whereHas('order', fn ($query) => $query->where('user_id', $user->id))
            ->firstOrFail();
        $this->assertSame('Sedang', $item->personalization_summary[0]['value_name']);
        $this->assertSame('Ukuran buket', $item->personalization_summary[0]['option_name']);
        $this->assertSame(175000.0, (float) $item->subtotal);
        $this->assertSame('bloome/buket-mawar-pink.jpeg', $item->product_image_path);

        $product->update(['price' => 210000, 'image_path' => 'bloome/buket-mawar-lavender.jpeg']);
        $value->update(['value_name' => 'Burgundy', 'additional_price' => 40000]);

        $item->refresh();
        $this->assertSame('bloome/buket-mawar-pink.jpeg', $item->product_image_path);
        $this->assertSame('Sedang', $item->personalization_summary[0]['value_name']);
        $this->assertSame(150000.0, (float) $item->unit_price);
        $this->assertSame(175000.0, (float) $item->subtotal);

        $order = $item->order;
        $this->actingAs($user, 'web')->post(route('orders.confirm', $order));
        $admin = $this->makeAdmin('snapshot-quote-owner@example.test');
        $this->actingAs($admin, 'admin')->post(route('admin.orders.quote', $order), [
            'custom_fee' => 0,
        ])->assertRedirect(route('admin.orders.show', $order));

        $order->refresh();
        $this->assertSame('175000.00', $order->total_amount);
        $this->assertSame('bloome/buket-mawar-pink.jpeg', $order->quote_snapshot['items'][0]['product_image_path']);
        $this->assertSame('Sedang', $order->quote_snapshot['items'][0]['personalization_summary'][0]['value_name']);
    }

    public function test_custom_bouquet_uses_catalog_options_for_reference_estimate_without_setting_final_price(): void
    {
        $user = $this->makeUser('custom-catalog@example.test');
        $conversation = $this->makeConversation($user);
        $product = $this->makeProduct('Katalog Referensi Mawar');
        $option = PersonalizationOption::create([
            'name' => 'Warna wrapping referensi',
            'type' => 'radio',
            'is_required' => true,
        ]);
        $optionValue = PersonalizationValue::create([
            'option_id' => $option->id,
            'value_name' => 'Blush Pink',
            'additional_price' => 20000,
            'color_hex' => '#E99AAF',
            'is_available' => true,
        ]);
        $secondOptionValue = PersonalizationValue::create([
            'option_id' => $option->id,
            'value_name' => 'Burgundy',
            'additional_price' => 30000,
            'color_hex' => '#701F3A',
            'is_available' => true,
        ]);
        $addOn = AddOn::create([
            'name' => 'Paper bag referensi',
            'price' => 15000,
            'description' => 'Paper bag premium.',
            'is_available' => true,
        ]);
        $product->personalizationOptions()->attach($option);
        $product->addOns()->attach($addOn);

        $this->get(route('custom.create'))
            ->assertOk()
            ->assertSee('Katalog Referensi Mawar')
            ->assertSee('id="custom-catalog-data"', false);

        $details = [
            'mode' => 'custom',
            'customer_name' => $user->name,
            'flower_type' => 'Mawar pink',
            'color_theme' => 'Blush pink',
            'size' => 'Sedang',
            'budget' => '200000',
            'occasion' => 'Wisuda',
            'needed_date' => now()->addDays(3)->toDateString(),
            'wrapping_request' => 'Paper wrap merah muda',
            'catalog_reference_key' => 'product:' . $product->id,
            'catalog_option_value_ids' => [$option->id => $optionValue->id],
        ];

        $this->actingAs($user, 'web')
            ->post(route('chat.custom.start'), array_merge($details, [
                'catalog_add_on_ids' => [$addOn->id],
            ]))
            ->assertSessionHasErrors('catalog_add_on_ids');
        $this->actingAs($user, 'web')
            ->post(route('chat.custom.start', array_merge($details, [
                'catalog_option_value_ids' => [$option->id => [$optionValue->id, $secondOptionValue->id]],
            ])))
            ->assertSessionHasErrors('catalog_option_value_ids');
        $this->assertDatabaseCount('orders', 0);

        $this->actingAs($user, 'web')
            ->post(route('chat.custom.start'), $details)
            ->assertRedirect(route('chat.show', $conversation));

        $order = Order::where('user_id', $user->id)->firstOrFail();
        $this->assertEquals(0, $order->subtotal_amount);
        $this->assertEquals(0, $order->total_amount);
        $this->assertEquals(0, $order->items()->firstOrFail()->subtotal);
        $this->assertSame('Katalog Referensi Mawar', $order->custom_details['reference_product']);
        $this->assertSame('Warna wrapping referensi: Blush Pink', $order->custom_details['catalog_options']);
        $this->assertArrayNotHasKey('catalog_add_ons', $order->custom_details);
        $this->assertSame('Rp 170.000', $order->custom_details['reference_estimated_total']);
        $this->assertSame('Paper wrap merah muda', $order->custom_details['wrapping_request']);
        $this->assertSame($details['needed_date'], $order->custom_details['needed_date']);

        $summary = $conversation->messages()
            ->where('message_type', ConversationMessage::TYPE_ORDER_SUMMARY)
            ->firstOrFail();
        $this->assertSame('Rp 170.000', $summary->metadata['custom_details']['reference_estimated_total']);
    }

    public function test_customer_can_only_access_own_conversations(): void
    {
        $owner = $this->makeUser('owner-customer@example.test');
        $other = $this->makeUser('other-customer@example.test');
        $conversation = $this->makeConversation($owner);

        $this->actingAs($other, 'web')
            ->get(route('chat.show', $conversation))
            ->assertForbidden();

        $this->actingAs($other, 'web')
            ->post(route('chat.messages.store', $conversation), ['body' => 'Mencoba masuk'])
            ->assertForbidden();

        $this->actingAs($other, 'web')
            ->get(route('chat.messages', $conversation))
            ->assertForbidden();
    }

    public function test_catalog_chat_creates_draft_order_and_customer_can_confirm(): void
    {
        $user = $this->makeUser();
        $conversation = $this->makeConversation($user);
        $product = $this->makeProduct('Buket Lily Burgundy');

        $this->actingAs($user, 'web')
            ->post(route('chat.pick_product', $conversation), [
                'product_id' => $product->id,
                'quantity' => 2,
                'note' => 'Tolong wrapping pink',
            ])
            ->assertRedirect(route('chat.show', $conversation));

        $order = Order::where('user_id', $user->id)->firstOrFail();
        $this->assertSame(Order::STATUS_DRAFT, $order->status);
        $this->assertSame(2, $order->items()->first()->quantity);
        $this->assertDatabaseHas('conversation_messages', [
            'conversation_id' => $conversation->id,
            'message_type' => ConversationMessage::TYPE_ORDER_SUMMARY,
            'order_id' => $order->id,
        ]);

        $this->actingAs($user, 'web')
            ->get(route('orders.show', $order))
            ->assertOk()
            ->assertSee($order->order_code);

        $this->actingAs($user, 'web')
            ->post(route('orders.confirm', $order))
            ->assertRedirect(route('chat.show', $conversation));

        $order->refresh();
        $this->assertSame(Order::STATUS_PENDING_OWNER, $order->status);
        $this->assertNotNull($order->customer_confirmed_at);
        $this->assertDatabaseHas('order_status_histories', [
            'order_id' => $order->id,
            'to_status' => Order::STATUS_PENDING_OWNER,
        ]);
    }

    public function test_customer_cannot_view_or_confirm_another_customers_order(): void
    {
        $owner = $this->makeUser('order-owner@example.test');
        $other = $this->makeUser('order-other@example.test');
        $conversation = $this->makeConversation($owner);
        $product = $this->makeProduct('Buket Rahasia');

        $this->actingAs($owner, 'web')
            ->post(route('chat.pick_product', $conversation), ['product_id' => $product->id]);

        $order = Order::where('user_id', $owner->id)->firstOrFail();

        $this->actingAs($other, 'web')->get(route('orders.show', $order))->assertForbidden();
        $this->actingAs($other, 'web')->post(route('orders.confirm', $order))->assertForbidden();
        $this->actingAs($other, 'web')->patch(route('orders.update_draft', $order), ['quantity' => 5])->assertForbidden();
    }

    public function test_google_maps_location_is_validated_before_sending(): void
    {
        $user = $this->makeUser();
        $conversation = $this->makeConversation($user);

        $this->actingAs($user, 'web')
            ->postJson(route('chat.location', $conversation), [
                'location_type' => 'delivery',
                'address' => 'Jl. Test',
                'maps_url' => 'https://example.com/bukan-maps',
            ])
            ->assertUnprocessable();

        $product = $this->makeProduct('Buket Pesanan Selesai');
        $this->actingAs($user, 'web')->post(route('chat.pick_product', $conversation), [
            'product_id' => $product->id,
        ]);
        $order = Order::where('conversation_id', $conversation->id)->firstOrFail();
        $order->update([
            'status' => Order::STATUS_CANCELLED,
            'delivery_address' => 'Alamat historis',
        ]);

        $this->actingAs($user, 'web')
            ->postJson(route('chat.location', $conversation), [
                'location_type' => 'delivery',
                'label' => 'Rumah penerima',
                'address' => 'Jl. Test No. 1, Samarinda',
                'maps_url' => 'https://maps.google.com/?q=-0.5,117.1',
            ])
            ->assertOk()
            ->assertJsonStructure(['messages']);

        $this->assertSame('Alamat historis', $order->fresh()->delivery_address);
        $this->assertNull($order->fresh()->delivery_map_url);
        $this->assertDatabaseHas('conversation_messages', [
            'conversation_id' => $conversation->id,
            'message_type' => ConversationMessage::TYPE_LOCATION,
            'sender_type' => ConversationMessage::SENDER_CUSTOMER,
        ]);
    }

    public function test_customer_can_upload_private_chat_image(): void
    {
        $this->useIsolatedLocalDisk('customer-chat-image-upload');
        $user = $this->makeUser();
        $conversation = $this->makeConversation($user);

        $this->actingAs($user, 'web')
            ->post(route('chat.image', $conversation), [
                'image' => UploadedFile::fake()->image('referensi.jpg', 320, 240),
                'caption' => 'Referensi warna pink',
            ])
            ->assertRedirect(route('chat.show', $conversation));

        $message = ConversationMessage::where('conversation_id', $conversation->id)
            ->where('message_type', ConversationMessage::TYPE_IMAGE)
            ->firstOrFail();

        $this->assertNotNull($message->attachment_path);
        $this->assertTrue(Storage::disk('local')->exists($message->attachment_path));
    }

    public function test_admin_can_view_conversation_and_reply_to_customer(): void
    {
        $admin = $this->makeAdmin();
        $user = $this->makeUser('chat-customer@example.test');
        $conversation = $this->makeConversation($user);

        ConversationMessage::create([
            'conversation_id' => $conversation->id,
            'sender_type' => ConversationMessage::SENDER_CUSTOMER,
            'sender_id' => $user->id,
            'message_type' => ConversationMessage::TYPE_TEXT,
            'body' => 'Apakah bisa kirim hari ini?',
        ]);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.chat.index'))
            ->assertOk()
            ->assertSee('Pelanggan BLOOMÉ');

        $this->actingAs($admin, 'admin')
            ->get(route('admin.chat.show', $conversation))
            ->assertOk()
            ->assertSee('Apakah bisa kirim hari ini?')
            ->assertSee('admin-chat-workspace', false)
            ->assertSee('<details class="admin-chat-tools-disclosure">', false)
            ->assertSee('Lampiran dan tindakan')
            ->assertSee('data-image-input', false)
            ->assertSee('data-chat-messages', false);

        $this->actingAs($admin, 'admin')
            ->post(route('admin.chat.reply', $conversation), ['body' => 'Bisa, kami siapkan hari ini.'])
            ->assertRedirect(route('admin.chat.show', $conversation));

        $this->assertDatabaseHas('conversation_messages', [
            'conversation_id' => $conversation->id,
            'sender_type' => ConversationMessage::SENDER_OWNER,
            'body' => 'Bisa, kami siapkan hari ini.',
        ]);

        $this->assertDatabaseHas('conversations', [
            'id' => $conversation->id,
            'status' => Conversation::STATUS_OWNER_ACTIVE,
        ]);
    }

    public function test_admin_can_send_product_card_and_private_image_from_chat_actions(): void
    {
        $this->useIsolatedLocalDisk('owner-chat-image-upload');
        $admin = $this->makeAdmin();
        $user = $this->makeUser('owner-actions-customer@example.test');
        $conversation = $this->makeConversation($user);
        $product = $this->makeProduct('Buket Rekomendasi Owner');

        $this->actingAs($admin, 'admin')
            ->post(route('admin.chat.product', $conversation), [
                'product_id' => $product->id,
                'intro' => 'Pilihan dari owner',
            ])
            ->assertRedirect(route('admin.chat.show', $conversation));

        $this->actingAs($admin, 'admin')
            ->post(route('admin.chat.image', $conversation), [
                'image' => UploadedFile::fake()->image('owner-reference.jpg', 320, 240),
                'caption' => 'Contoh wrapping',
            ])
            ->assertRedirect(route('admin.chat.show', $conversation));

        $this->assertDatabaseHas('conversation_messages', [
            'conversation_id' => $conversation->id,
            'sender_type' => ConversationMessage::SENDER_OWNER,
            'message_type' => ConversationMessage::TYPE_PRODUCT_CARD,
        ]);

        $imageMessage = ConversationMessage::where('conversation_id', $conversation->id)
            ->where('sender_type', ConversationMessage::SENDER_OWNER)
            ->where('message_type', ConversationMessage::TYPE_IMAGE)
            ->firstOrFail();

        $this->assertSame('Contoh wrapping', $imageMessage->body);
        $this->assertTrue(Storage::disk('local')->exists($imageMessage->attachment_path));
    }

    public function test_owner_quote_requires_customer_approval_before_processing(): void
    {
        $admin = $this->makeAdmin();
        $user = $this->makeUser('status-customer@example.test');
        $conversation = $this->makeConversation($user);
        $product = $this->makeProduct('Buket Status');

        $this->actingAs($user, 'web')
            ->post(route('chat.pick_product', $conversation), ['product_id' => $product->id]);

        $order = Order::where('user_id', $user->id)->firstOrFail();
        $this->actingAs($user, 'web')
            ->post(route('orders.confirm', $order))
            ->assertRedirect(route('chat.show', $conversation));
        $order->refresh();

        $this->actingAs($admin, 'admin')
            ->get(route('admin.orders.index'))
            ->assertOk()
            ->assertSee($order->order_code);

        $this->actingAs($admin, 'admin')
            ->post(route('admin.orders.quote', $order), [
                'custom_fee' => 25000,
                'custom_fee_label' => 'Kartu ucapan',
                'owner_note' => 'Penawaran mencakup kartu ucapan.',
            ])
            ->assertRedirect(route('admin.orders.show', $order));

        $order->refresh();
        $this->assertSame(Order::STATUS_AWAITING_CUSTOMER_APPROVAL, $order->status);
        $this->assertSame('175000.00', $order->total_amount);
        $this->assertSame('Kartu ucapan', $order->quote_snapshot['custom_fee_label']);
        $this->assertNotNull($order->quote_sent_at);
        $this->assertDatabaseHas('conversation_messages', [
            'conversation_id' => $conversation->id,
            'sender_type' => ConversationMessage::SENDER_OWNER,
            'message_type' => ConversationMessage::TYPE_ORDER_SUMMARY,
            'order_id' => $order->id,
        ]);

        $this->actingAs($admin, 'admin')
            ->from(route('admin.orders.show', $order))
            ->patch(route('admin.orders.status', $order), [
                'status' => Order::STATUS_PROCESSING,
            ])
            ->assertSessionHasErrors('status');
        $this->assertSame(Order::STATUS_AWAITING_CUSTOMER_APPROVAL, $order->fresh()->status);

        $this->actingAs($user, 'web')
            ->post(route('orders.confirm', $order), $this->quoteActionData($order))
            ->assertRedirect(route('chat.show', $conversation));
        $order->refresh();
        $this->assertSame(Order::STATUS_AWAITING_PAYMENT, $order->status);
        $this->assertNotNull($order->quote_accepted_at);

        $this->actingAs($admin, 'admin')
            ->patch(route('admin.orders.status', $order), [
                'status' => Order::STATUS_PROCESSING,
                'owner_note' => 'Produksi dimulai setelah konfirmasi.',
            ])
            ->assertRedirect();
        $order->refresh();
        $this->assertSame(Order::STATUS_PROCESSING, $order->status);
        $this->assertSame('175000.00', $order->total_amount);
        $this->assertDatabaseHas('conversation_messages', [
            'conversation_id' => $conversation->id,
            'message_type' => ConversationMessage::TYPE_STATUS_UPDATE,
            'order_id' => $order->id,
        ]);
    }

    public function test_owner_cannot_quote_catalog_product_that_is_no_longer_available(): void
    {
        $admin = $this->makeAdmin('unavailable-owner@example.test');
        $user = $this->makeUser('unavailable-customer@example.test');
        $conversation = $this->makeConversation($user);
        $product = $this->makeProduct('Buket Tidak Tersedia');

        $this->actingAs($user, 'web')->post(route('chat.pick_product', $conversation), [
            'product_id' => $product->id,
        ]);
        $order = Order::where('user_id', $user->id)->firstOrFail();
        $this->actingAs($user, 'web')->post(route('orders.confirm', $order));
        $product->update(['is_available' => false]);

        $this->actingAs($admin, 'admin')
            ->from(route('admin.chat.show', $conversation))
            ->post(route('admin.orders.quote', $order), ['custom_fee' => 0])
            ->assertSessionHasErrors('order');

        $this->assertSame(Order::STATUS_PENDING_OWNER, $order->fresh()->status);
        $this->assertNull($order->fresh()->quote_sent_at);
    }

    public function test_owner_can_cancel_an_unapproved_quote_and_customer_actions_are_closed(): void
    {
        $admin = $this->makeAdmin('cancel-quote-owner@example.test');
        $user = $this->makeUser('cancel-quote-customer@example.test');
        $conversation = $this->makeConversation($user);
        $product = $this->makeProduct('Buket Penawaran Batal');

        $this->actingAs($user, 'web')->post(route('chat.pick_product', $conversation), [
            'product_id' => $product->id,
        ]);
        $order = Order::where('user_id', $user->id)->firstOrFail();
        $this->actingAs($user, 'web')->post(route('orders.confirm', $order));
        $this->actingAs($admin, 'admin')->post(route('admin.orders.quote', $order), [
            'custom_fee' => 0,
        ]);

        $this->actingAs($admin, 'admin')
            ->patch(route('admin.orders.status', $order), [
                'status' => Order::STATUS_CANCELLED,
            ])
            ->assertRedirect();

        $order->refresh();
        $this->assertSame(Order::STATUS_CANCELLED, $order->status);
        $this->assertSame('cancelled', $order->quote_snapshot['status']);
        $this->assertSame('Penawaran dibatalkan', $order->priceStatusLabel());
        $this->actingAs($user, 'web')
            ->get(route('orders.show', $order))
            ->assertOk()
            ->assertDontSee('Setujui Penawaran');
    }

    public function test_owner_can_accept_order_without_skipping_customer_quote_approval(): void
    {
        $admin = $this->makeAdmin('accept-owner@example.test');
        $user = $this->makeUser('accept-customer@example.test');
        $conversation = $this->makeConversation($user);
        $product = $this->makeProduct('Buket Diterima Owner');

        $this->actingAs($user, 'web')->post(route('chat.pick_product', $conversation), [
            'product_id' => $product->id,
        ]);
        $order = Order::where('user_id', $user->id)->firstOrFail();
        $this->actingAs($user, 'web')->post(route('orders.confirm', $order));
        $order->refresh();

        $this->actingAs($admin, 'admin')
            ->get(route('admin.orders.show', $order))
            ->assertOk()
            ->assertSee('name="action"', false)
            ->assertSee('accepted')
            ->assertSee('Diterima')
            ->assertSee('rejected')
            ->assertSee('Ditolak');

        $this->actingAs($admin, 'admin')
            ->from(route('admin.orders.show', $order))
            ->patch(route('admin.orders.status', $order), [
                'action' => 'unknown',
            ])
            ->assertSessionHasErrors('action');

        $this->actingAs($admin, 'admin')
            ->from(route('admin.orders.show', $order))
            ->patch(route('admin.orders.status', $order), [
                'action' => 'accepted',
                'status' => Order::STATUS_CANCELLED,
            ])
            ->assertSessionHasErrors(['action', 'status']);

        $this->assertNull($order->fresh()->owner_accepted_at);
        $this->assertSame(Order::STATUS_PENDING_OWNER, $order->fresh()->status);
        $this->assertFalse($order->fresh()->hasOwnerDecision());

        $this->actingAs($admin, 'admin')
            ->from(route('admin.orders.show', $order))
            ->patch(route('admin.orders.status', $order), [
                'action' => 'accepted',
                'owner_note' => 'Pesanan diterima untuk disiapkan penawarannya.',
            ])
            ->assertRedirect(route('admin.orders.show', $order));

        $order->refresh();
        $this->assertNotNull($order->owner_accepted_at);
        $this->assertSame(Order::STATUS_ACCEPTED, $order->status);
        $this->assertFalse($order->hasAcceptedQuote());
        $this->assertDatabaseHas('order_status_histories', [
            'order_id' => $order->id,
            'from_status' => Order::STATUS_PENDING_OWNER,
            'to_status' => Order::STATUS_ACCEPTED,
            'note' => 'Pesanan diterima untuk disiapkan penawarannya.',
        ]);
        $this->assertDatabaseHas('conversation_messages', [
            'conversation_id' => $conversation->id,
            'sender_type' => ConversationMessage::SENDER_SYSTEM,
            'message_type' => ConversationMessage::TYPE_STATUS_UPDATE,
            'order_id' => $order->id,
        ]);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.orders.show', $order))
            ->assertOk()
            ->assertSee('Keputusan owner:')
            ->assertSee('Diterima');

        $this->actingAs($user, 'web')
            ->get(route('orders.show', $order))
            ->assertOk()
            ->assertSee('Owner menerima pesanan pada')
            ->assertSee('Diterima');
    }

    public function test_owner_can_reject_order_from_owner_decision_dropdown(): void
    {
        $admin = $this->makeAdmin('decision-reject-owner@example.test');
        $user = $this->makeUser('decision-reject-customer@example.test');
        $conversation = $this->makeConversation($user);
        $product = $this->makeProduct('Buket Ditolak Owner');

        $this->actingAs($user, 'web')->post(route('chat.pick_product', $conversation), [
            'product_id' => $product->id,
        ]);
        $order = Order::where('user_id', $user->id)->firstOrFail();
        $this->actingAs($user, 'web')->post(route('orders.confirm', $order));

        $this->actingAs($admin, 'admin')
            ->from(route('admin.orders.show', $order))
            ->patch(route('admin.orders.status', $order), [
                'action' => 'rejected',
                'owner_note' => 'Pesanan tidak dapat dipenuhi.',
            ])
            ->assertRedirect(route('admin.orders.show', $order));

        $order->refresh();
        $this->assertSame(Order::STATUS_REJECTED, $order->status);
        $this->assertNotNull($order->owner_rejected_at);
        $this->assertSame('Pesanan tidak dapat dipenuhi.', $order->rejection_reason);
        $this->assertSame('Pesanan ditolak owner', $order->priceStatusLabel());
        $this->assertDatabaseHas('order_status_histories', [
            'order_id' => $order->id,
            'from_status' => Order::STATUS_PENDING_OWNER,
            'to_status' => Order::STATUS_REJECTED,
            'note' => 'Pesanan tidak dapat dipenuhi.',
        ]);

        $this->actingAs($admin, 'admin')
            ->from(route('admin.orders.show', $order))
            ->patch(route('admin.orders.status', $order), [
                'action' => 'accepted',
            ])
            ->assertSessionHasErrors('action');
        $this->assertSame(Order::STATUS_REJECTED, $order->fresh()->status);
    }

    public function test_owner_can_accept_legacy_pending_order_without_customer_confirmation_timestamp(): void
    {
        $admin = $this->makeAdmin('legacy-accept-owner@example.test');
        $user = $this->makeUser('legacy-accept-customer@example.test');
        $conversation = $this->makeConversation($user);
        $product = $this->makeProduct('Buket Legacy Diterima');

        $this->actingAs($user, 'web')->post(route('chat.pick_product', $conversation), [
            'product_id' => $product->id,
        ]);
        $order = Order::where('user_id', $user->id)->firstOrFail();
        $this->actingAs($user, 'web')->post(route('orders.confirm', $order));
        DB::table('orders')->where('id', $order->id)->update(['customer_confirmed_at' => null]);
        $this->assertNull($order->fresh()->customer_confirmed_at);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.orders.show', $order))
            ->assertOk()
            ->assertSee('value="accepted"', false)
            ->assertSee('Diterima')
            ->assertSee('value="rejected"', false)
            ->assertSee('Ditolak');

        $this->actingAs($admin, 'admin')
            ->from(route('admin.orders.show', $order))
            ->patch(route('admin.orders.status', $order), [
                'action' => 'accepted',
            ])
            ->assertRedirect(route('admin.orders.show', $order));

        $order->refresh();
        $this->assertSame(Order::STATUS_ACCEPTED, $order->status);
        $this->assertNull($order->customer_confirmed_at);
        $this->assertNotNull($order->owner_accepted_at);
        $this->assertDatabaseHas('order_status_histories', [
            'order_id' => $order->id,
            'from_status' => Order::STATUS_PENDING_OWNER,
            'to_status' => Order::STATUS_ACCEPTED,
            'note' => 'Owner menerima pesanan.',
        ]);
        $this->assertDatabaseHas('conversation_messages', [
            'order_id' => $order->id,
            'body' => 'Owner menerima pesanan ' . $order->order_code . '. Pesanan dapat dilanjutkan ke penawaran harga dan tahap Sedang Dibuat.',
        ]);

        $this->actingAs($admin, 'admin')
            ->from(route('admin.orders.show', $order))
            ->post(route('admin.orders.quote', $order), [])
            ->assertRedirect(route('admin.orders.show', $order))
            ->assertSessionHasErrors('order');
        $this->assertNull($order->fresh()->quote_sent_at);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.orders.show', $order))
            ->assertOk()
            ->assertSee('Keputusan owner:')
            ->assertSee('Diterima')
            ->assertSee('Konfirmasi customer tetap diperlukan sebelum penawaran dapat disiapkan.');

        $this->actingAs($user, 'web')
            ->get(route('orders.show', $order))
            ->assertOk()
            ->assertSee('Owner menerima pesanan')
            ->assertSee('Konfirmasi customer tetap diperlukan sebelum penawaran dapat disiapkan.');
    }

    public function test_custom_budget_is_not_used_as_final_price_and_owner_quote_is_snapshotted(): void
    {
        $admin = $this->makeAdmin('custom-quote-owner@example.test');
        $user = $this->makeUser('custom-quote-customer@example.test');
        $conversation = $this->makeConversation($user);

        $this->actingAs($user, 'web')->post(route('chat.custom.start'), [
            'mode' => 'custom',
            'customer_name' => $user->name,
            'flower_type' => 'Mawar',
            'color_theme' => 'Cream',
            'size' => 'Sedang',
            'budget' => 250000,
            'occasion' => 'Wisuda',
        ])->assertRedirect(route('chat.show', $conversation));

        $order = Order::where('user_id', $user->id)->firstOrFail();
        $this->assertSame('0.00', $order->total_amount);
        $this->assertEquals(250000, $order->custom_details['budget']);

        $this->actingAs($user, 'web')->post(route('orders.confirm', $order));
        $this->actingAs($admin, 'admin')->post(route('admin.orders.quote', $order), [
            'custom_fee' => 325000,
            'custom_fee_label' => 'Harga buket custom',
        ])->assertRedirect(route('admin.orders.show', $order));

        $order->refresh();
        $this->assertSame('325000.00', $order->total_amount);
        $this->assertSame(0.0, (float) $order->subtotal_amount);
        $this->assertSame(325000.0, (float) $order->quote_snapshot['total_amount']);
        $this->assertNull($order->quote_snapshot['delivery_fee']);
        $this->assertEquals(250000, $order->custom_details['budget']);
    }

    public function test_chat_workspace_exposes_order_review_and_customer_offer_actions(): void
    {
        $admin = $this->makeAdmin('workspace-owner@example.test');
        $user = $this->makeUser('workspace-customer@example.test');
        $product = $this->makeProduct('Buket Review Chat');
        $option = PersonalizationOption::create([
            'name' => 'Warna wrapping',
            'type' => 'select',
            'is_required' => true,
        ]);
        $value = PersonalizationValue::create([
            'option_id' => $option->id,
            'value_name' => 'Cream',
            'additional_price' => 10000,
            'is_available' => true,
        ]);
        $product->personalizationOptions()->attach($option);

        $this->actingAs($user, 'web')->get(route('chat.start', [
            'product' => $product->slug,
            'option_value_ids' => [$value->id],
        ]))->assertOk()->assertSee('Konfirmasi pilihan');

        $this->actingAs($user, 'web')->post(route('chat.order.create'), [
            'product' => $product->slug,
            'option_value_ids' => [$value->id],
            'quantity' => 1,
        ])->assertRedirect();
        $order = Order::where('user_id', $user->id)->firstOrFail();
        $conversation = $order->conversation;

        $this->actingAs($user, 'web')->post(route('orders.confirm', $order));
        $this->actingAs($admin, 'admin')
            ->get(route('admin.chat.show', $conversation))
            ->assertOk()
            ->assertSee('Info &amp; Pesanan', false)
            ->assertSee('Tinjau Pesanan')
            ->assertSee('Buket Review Chat')
            ->assertSee('Cream')
            ->assertSee('Susun penawaran owner')
            ->assertSee(route('admin.orders.quote', $order), false)
            ->assertDontSee('Personalisasi</span>', false);

        $this->actingAs($admin, 'admin')->post(route('admin.orders.quote', $order), [
            'custom_fee' => 0,
        ]);

        $this->actingAs($user, 'web')
            ->get(route('orders.show', $order))
            ->assertOk()
            ->assertSee('Menunggu persetujuan customer')
            ->assertSee('Setujui Penawaran')
            ->assertSee('Kirim Permintaan Revisi');
    }

    public function test_customer_can_request_quote_revision_and_owner_can_resend(): void
    {
        $admin = $this->makeAdmin('revision-owner@example.test');
        $user = $this->makeUser('revision-customer@example.test');
        $conversation = $this->makeConversation($user);
        $product = $this->makeProduct('Buket Revisi');

        $this->actingAs($user, 'web')->post(route('chat.pick_product', $conversation), [
            'product_id' => $product->id,
        ]);
        $order = Order::where('user_id', $user->id)->firstOrFail();
        $this->actingAs($user, 'web')->post(route('orders.confirm', $order));
        $this->actingAs($admin, 'admin')->post(route('admin.orders.quote', $order), [
            'custom_fee' => 0,
        ])->assertRedirect(route('admin.orders.show', $order));

        $firstQuote = $order->fresh()->quote_snapshot;
        $firstQuoteToken = $order->fresh()->quoteActionToken();
        $this->actingAs($user, 'web')->post(route('orders.revision', $order), [
            'note' => 'Mohon gunakan wrapping warna cream.',
            'quote_action_token' => $firstQuoteToken,
        ])->assertRedirect(route('chat.show', $conversation));

        $order->refresh();
        $this->assertSame(Order::STATUS_PENDING_OWNER, $order->status);
        $this->assertSame($firstQuote['total_amount'], $order->quote_snapshot['total_amount']);
        $this->assertNotNull($order->quote_revision_requested_at);
        $this->assertDatabaseHas('conversation_messages', [
            'conversation_id' => $conversation->id,
            'sender_type' => ConversationMessage::SENDER_CUSTOMER,
            'order_id' => $order->id,
            'body' => 'Permintaan revisi penawaran ' . $order->order_code . ': Mohon gunakan wrapping warna cream.',
        ]);

        $this->actingAs($admin, 'admin')->post(route('admin.orders.quote', $order), [
            'custom_fee' => 10000,
            'custom_fee_label' => 'Penyesuaian wrapping',
        ])->assertRedirect(route('admin.orders.show', $order));

        $order->refresh();
        $this->assertSame(Order::STATUS_AWAITING_CUSTOMER_APPROVAL, $order->status);
        $this->assertNull($order->quote_revision_requested_at);
        $this->assertSame(160000.0, (float) $order->total_amount);
        $this->assertSame('Penyesuaian wrapping', $order->quote_snapshot['custom_fee_label']);

        $this->actingAs($user, 'web')
            ->post(route('orders.confirm', $order), ['quote_action_token' => $firstQuoteToken])
            ->assertSessionHasErrors('order');
        $this->assertSame(Order::STATUS_AWAITING_CUSTOMER_APPROVAL, $order->fresh()->status);
        $this->assertSame(
            $order->fresh()->quoteActionToken(),
            $order->fresh()->quote_snapshot['quote_id']
        );

        $this->actingAs($user, 'web')
            ->post(route('orders.revision', $order), [
                'note' => 'Revisi lama',
                'quote_action_token' => $firstQuoteToken,
            ])
            ->assertSessionHasErrors('order');
        $this->assertSame(Order::STATUS_AWAITING_CUSTOMER_APPROVAL, $order->fresh()->status);

        $this->actingAs($user, 'web')
            ->post(route('orders.confirm', $order), $this->quoteActionData($order))
            ->assertRedirect(route('chat.show', $conversation));
        $this->assertSame(Order::STATUS_AWAITING_PAYMENT, $order->fresh()->status);
    }

    public function test_chat_polling_endpoint_returns_incremental_messages_with_html(): void
    {
        $user = $this->makeUser('poll-customer@example.test');
        $conversation = $this->makeConversation($user);

        $first = ConversationMessage::create([
            'conversation_id' => $conversation->id,
            'sender_type' => ConversationMessage::SENDER_CUSTOMER,
            'sender_id' => $user->id,
            'message_type' => ConversationMessage::TYPE_TEXT,
            'body' => 'Pesan pertama',
        ]);

        $second = ConversationMessage::create([
            'conversation_id' => $conversation->id,
            'sender_type' => ConversationMessage::SENDER_OWNER,
            'sender_id' => $this->makeAdmin('poll-owner@example.test')->id,
            'message_type' => ConversationMessage::TYPE_TEXT,
            'body' => 'Balasan owner',
        ]);

        $response = $this->actingAs($user, 'web')
            ->getJson(route('chat.messages', ['conversation' => $conversation, 'after_id' => $first->id]))
            ->assertOk()
            ->assertJsonPath('conversation.id', $conversation->id);

        $messages = $response->json('messages');
        $this->assertCount(1, $messages);
        $this->assertSame($second->id, $messages[0]['id']);
        $this->assertStringContainsString('Balasan owner', $messages[0]['html']);
    }

    public function test_customer_and_admin_chat_pages_require_completed_views(): void
    {
        $user = $this->makeUser('views-customer@example.test');
        $admin = $this->makeAdmin('views-owner@example.test');
        $conversation = $this->makeConversation($user);

        $this->actingAs($user, 'web')->get(route('chat.show', $conversation))->assertOk();
        $this->actingAs($user, 'web')->get(route('orders.index'))->assertOk();
        $this->actingAs($admin, 'admin')->get(route('admin.chat.show', $conversation))->assertOk();
        $this->actingAs($admin, 'admin')->get(route('admin.orders.index'))->assertOk();
    }
}
