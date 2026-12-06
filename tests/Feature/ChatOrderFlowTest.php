<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Category;
use App\Models\Conversation;
use App\Models\ConversationMessage;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ChatOrderFlowTest extends TestCase
{
    use RefreshDatabase;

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
        foreach ([route('login'), route('register'), route('admin.login')] as $url) {
            $this->get($url)
                ->assertOk()
                ->assertSee('data-password-toggle', false)
                ->assertSee('aria-label="Tampilkan', false)
                ->assertSee('aria-pressed="false"', false);
        }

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

        $this->get(route('admin.chat.index'))->assertRedirect(route('admin.login'));
        $this->get(route('admin.chat.show', $conversation))->assertRedirect(route('admin.login'));
        $this->get(route('admin.orders.index'))->assertRedirect(route('admin.login'));
    }

    public function test_customer_chat_assistant_flow_renders_and_replies(): void
    {
        $user = $this->makeUser();
        $product = $this->makeProduct();

        $this->actingAs($user, 'web')
            ->get(route('chat.start'))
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
            ->assertSee('Tulis pesan');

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

        $this->actingAs($user, 'web')
            ->postJson(route('chat.location', $conversation), [
                'location_type' => 'delivery',
                'label' => 'Rumah penerima',
                'address' => 'Jl. Test No. 1, Samarinda',
                'maps_url' => 'https://maps.google.com/?q=-0.5,117.1',
            ])
            ->assertOk()
            ->assertJsonStructure(['messages']);

        $this->assertDatabaseHas('conversation_messages', [
            'conversation_id' => $conversation->id,
            'message_type' => ConversationMessage::TYPE_LOCATION,
            'sender_type' => ConversationMessage::SENDER_CUSTOMER,
        ]);
    }

    public function test_customer_can_upload_private_chat_image(): void
    {
        Storage::fake('local');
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
        Storage::disk('local')->assertExists($message->attachment_path);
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
            ->assertSee('Apakah bisa kirim hari ini?');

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

    public function test_admin_can_update_order_status_and_customer_receives_system_message(): void
    {
        $admin = $this->makeAdmin();
        $user = $this->makeUser('status-customer@example.test');
        $conversation = $this->makeConversation($user);
        $product = $this->makeProduct('Buket Status');

        $this->actingAs($user, 'web')
            ->post(route('chat.pick_product', $conversation), ['product_id' => $product->id]);

        $order = Order::where('user_id', $user->id)->firstOrFail();
        $order->update(['status' => Order::STATUS_PENDING_OWNER]);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.orders.index'))
            ->assertOk()
            ->assertSee($order->order_code);

        $this->actingAs($admin, 'admin')
            ->patch(route('admin.orders.status', $order), [
                'status' => Order::STATUS_PROCESSING,
                'total_amount' => 175000,
                'owner_note' => 'Harga final termasuk kartu ucapan.',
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
