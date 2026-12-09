<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Category;
use App\Models\Conversation;
use App\Models\ConversationMessage;
use App\Models\Order;
use App\Models\OrderPriceRevision;
use App\Models\Product;
use App\Models\User;
use App\Services\AdminOrderReportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class AdminOrderRecapTest extends TestCase
{
    use RefreshDatabase;

    private int $sequence = 0;

    private function makeUser(string $email = 'recap-customer@example.test', string $name = 'Pelanggan Rekap'): User
    {
        return User::create([
            'name' => $name,
            'email' => $email,
            'phone' => '081200000001',
            'address' => 'Jl. Rekap No. 1, Samarinda',
            'password' => 'password123',
        ]);
    }

    private function makeAdmin(string $email = 'recap-owner@example.test'): Admin
    {
        return Admin::create([
            'name' => 'Owner Rekap',
            'email' => $email,
            'password' => 'password123',
        ]);
    }

    private function makeProduct(string $name, float $price = 100000): Product
    {
        $category = Category::firstOrCreate(
            ['slug' => 'rekap-buket'],
            ['name' => 'Rekap Buket', 'description' => null, 'is_active' => true]
        );

        return Product::create([
            'category_id' => $category->id,
            'name' => $name,
            'slug' => Str::slug($name) . '-' . Str::lower(Str::random(4)),
            'price' => $price,
            'description' => 'Produk untuk pengujian rekap pesanan.',
            'image_path' => null,
            'is_available' => true,
        ]);
    }

    private function makeOrder(
        User $user,
        string $status = Order::STATUS_PENDING_OWNER,
        ?string $city = null,
        ?Product $product = null,
        int $quantity = 1,
        ?string $createdAt = null,
        array $overrides = []
    ): Order {
        $this->sequence++;
        $subtotal = $product ? (float) $product->price * $quantity : 0.0;

        $attributes = array_merge([
            'order_code' => 'RKP-' . str_pad((string) $this->sequence, 5, '0', STR_PAD_LEFT) . '-' . Str::upper(Str::random(3)),
            'user_id' => $user->id,
            'order_type' => Order::TYPE_CATALOG,
            'status' => $status,
            'subtotal_amount' => $subtotal,
            'total_amount' => $subtotal,
            'delivery_city' => $city,
        ], $overrides);

        $attributes['order_code'] = $overrides['order_code'] ?? $attributes['order_code'];

        $order = Order::create($attributes);

        if ($product) {
            $order->items()->create([
                'product_id' => $product->id,
                'product_name' => $product->name,
                'unit_price' => (float) $product->price,
                'quantity' => $quantity,
                'personalization_summary' => [],
                'add_ons_summary' => [],
                'personalization_total' => 0,
                'add_on_total' => 0,
                'subtotal' => $subtotal,
            ]);
        }

        $timestampFields = [];
        if ($status === Order::STATUS_ACCEPTED) {
            $timestampFields['owner_accepted_at'] = $createdAt ?: now();
        }
        if ($status === Order::STATUS_REJECTED) {
            $timestampFields['owner_rejected_at'] = $createdAt ?: now();
        }
        if ($createdAt) {
            $timestampFields['created_at'] = $createdAt;
            $timestampFields['updated_at'] = $createdAt;
        }
        if ($timestampFields !== []) {
            $order->forceFill($timestampFields)->save();
        }

        return $order;
    }

    public function test_dashboard_report_groups_locations_and_excludes_rejected_cancelled_and_non_sales_orders(): void
    {
        $user = $this->makeUser();
        $anggrek = $this->makeProduct('Anggrek Rekap', 100000);
        $mawar = $this->makeProduct('Mawar Rekap', 50000);

        $this->makeOrder($user, Order::STATUS_ACCEPTED, 'Samarinda', $anggrek, 2, '2026-11-01 10:00:00');
        $this->makeOrder($user, Order::STATUS_CRAFTING, 'Samarinda', $anggrek, 1, '2026-11-02 10:00:00');
        $this->makeOrder($user, Order::STATUS_COMPLETED, 'Balikpapan', $mawar, 2, '2026-11-03 10:00:00');
        $this->makeOrder($user, Order::STATUS_REJECTED, 'Balikpapan', $anggrek, 5, '2026-11-04 10:00:00');
        $this->makeOrder($user, Order::STATUS_CANCELLED, 'Samarinda', $mawar, 4, '2026-11-05 10:00:00');
        $this->makeOrder($user, Order::STATUS_PENDING_OWNER, null, $anggrek, 9, '2026-11-06 10:00:00');
        $this->makeOrder($user, Order::STATUS_ACCEPTED, 'Samarinda', $mawar, 7, '2026-12-10 10:00:00');

        $report = app(AdminOrderReportService::class)->build([
            'date_from' => '2026-11-01',
            'date_to' => '2026-11-30',
        ]);

        $this->assertSame(6, $report['total_orders']);
        $this->assertSame(3, $report['sale_orders']);
        $this->assertSame(5, $report['units_sold']);
        $this->assertSame(400000.0, $report['sales_revenue']);
        $this->assertSame(1, $report['accepted_orders']);
        $this->assertSame(1, $report['rejected_orders']);
        $this->assertSame(1, $report['crafting_orders']);
        $this->assertSame(1, $report['completed_orders']);
        $this->assertSame(1, $report['cancelled_orders']);
        $this->assertSame(1, $report['status_counts'][Order::STATUS_PENDING_OWNER]);

        $bestSellers = $report['best_sellers']->keyBy('product_id');
        $this->assertSame(3, $bestSellers[$anggrek->id]['units_sold']);
        $this->assertSame(2, $bestSellers[$mawar->id]['units_sold']);
        $this->assertSame($anggrek->name, $report['best_sellers']->first()['product_name']);

        $locations = $report['locations']->keyBy('label');
        $this->assertSame(3, $locations['Samarinda']['orders_count']);
        $this->assertSame(2, $locations['Samarinda']['sales_count']);
        $this->assertSame($anggrek->name, $locations['Samarinda']['best_seller']['product_name']);
        $this->assertSame(2, $locations['Balikpapan']['orders_count']);
        $this->assertSame(1, $locations['Balikpapan']['sales_count']);
        $this->assertSame(1, $locations[Order::UNASSIGNED_LOCATION_LABEL]['orders_count']);
        $this->assertSame(0, $locations[Order::UNASSIGNED_LOCATION_LABEL]['sales_count']);

        $samarinda = app(AdminOrderReportService::class)->build([
            'location' => 'Samarinda',
            'date_from' => '2026-11-01',
            'date_to' => '2026-11-30',
        ]);
        $this->assertSame(3, $samarinda['total_orders']);
        $this->assertSame(2, $samarinda['sale_orders']);
        $this->assertSame(3, $samarinda['units_sold']);
        $this->assertSame(300000.0, $samarinda['sales_revenue']);
        $this->assertCount(1, $samarinda['locations']);
        $this->assertSame('Samarinda', $samarinda['locations']->first()['label']);

        $december = app(AdminOrderReportService::class)->build([
            'date_from' => '2026-12-01',
            'date_to' => '2026-12-31',
        ]);
        $this->assertSame(1, $december['total_orders']);
        $this->assertSame(1, $december['sale_orders']);
        $this->assertSame(7, $december['units_sold']);
        $this->assertSame(350000.0, $december['sales_revenue']);
    }

    public function test_admin_dashboard_and_order_index_apply_location_and_period_filters(): void
    {
        $admin = $this->makeAdmin();
        $user = $this->makeUser('filter-customer@example.test');
        $product = $this->makeProduct('Buket Filter', 125000);

        $samarinda = $this->makeOrder($user, Order::STATUS_ACCEPTED, 'Samarinda', $product, 1, '2026-11-02 09:00:00');
        $balikpapan = $this->makeOrder($user, Order::STATUS_ACCEPTED, 'Balikpapan', $product, 1, '2026-11-03 09:00:00');
        $outside = $this->makeOrder($user, Order::STATUS_ACCEPTED, 'Samarinda', $product, 1, '2026-12-03 09:00:00');

        $this->actingAs($admin, 'admin')
            ->get(route('admin.dashboard', [
                'location' => 'Samarinda',
                'date_from' => '2026-11-01',
                'date_to' => '2026-11-30',
            ]))
            ->assertOk()
            ->assertSee('Rekap per lokasi')
            ->assertSee('Samarinda')
            ->assertSee($product->name)
            ->assertSee($samarinda->order_code);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.orders.index', [
                'location' => 'Samarinda',
                'date_from' => '2026-11-01',
                'date_to' => '2026-11-30',
            ]))
            ->assertOk()
            ->assertSee($samarinda->order_code)
            ->assertDontSee($balikpapan->order_code)
            ->assertDontSee($outside->order_code);
    }

    public function test_owner_accept_and_reject_decisions_are_persisted_and_cannot_be_repeated(): void
    {
        $admin = $this->makeAdmin('decision-owner@example.test');
        $user = $this->makeUser('decision-customer@example.test');

        $accepted = $this->makeOrder($user, Order::STATUS_PENDING_OWNER);
        $this->actingAs($admin, 'admin')
            ->from(route('admin.orders.show', $accepted))
            ->patch(route('admin.orders.status', $accepted), [
                'action' => 'accepted',
                'owner_note' => 'Pesanan diterima dan akan disiapkan.',
            ])
            ->assertRedirect(route('admin.orders.show', $accepted));

        $accepted->refresh();
        $this->assertSame(Order::STATUS_ACCEPTED, $accepted->status);
        $this->assertNotNull($accepted->owner_accepted_at);
        $this->assertNull($accepted->owner_rejected_at);
        $this->assertDatabaseHas('order_status_histories', [
            'order_id' => $accepted->id,
            'from_status' => Order::STATUS_PENDING_OWNER,
            'to_status' => Order::STATUS_ACCEPTED,
            'note' => 'Pesanan diterima dan akan disiapkan.',
        ]);

        $this->actingAs($admin, 'admin')
            ->from(route('admin.orders.show', $accepted))
            ->patch(route('admin.orders.status', $accepted), ['action' => 'rejected'])
            ->assertSessionHasErrors('action');
        $this->assertSame(Order::STATUS_ACCEPTED, $accepted->fresh()->status);
        $this->assertNull($accepted->fresh()->owner_rejected_at);

        $rejected = $this->makeOrder($user, Order::STATUS_PENDING_OWNER);
        $this->actingAs($admin, 'admin')
            ->from(route('admin.orders.show', $rejected))
            ->patch(route('admin.orders.status', $rejected), [
                'action' => 'rejected',
                'owner_note' => 'Bunga tidak tersedia untuk tanggal tersebut.',
            ])
            ->assertRedirect(route('admin.orders.show', $rejected));

        $rejected->refresh();
        $this->assertSame(Order::STATUS_REJECTED, $rejected->status);
        $this->assertNotNull($rejected->owner_rejected_at);
        $this->assertNull($rejected->owner_accepted_at);
        $this->assertSame('Bunga tidak tersedia untuk tanggal tersebut.', $rejected->rejection_reason);
        $this->assertSame('Pesanan ditolak owner', $rejected->priceStatusLabel());
        $this->assertDatabaseHas('order_status_histories', [
            'order_id' => $rejected->id,
            'from_status' => Order::STATUS_PENDING_OWNER,
            'to_status' => Order::STATUS_REJECTED,
        ]);

        $this->actingAs($admin, 'admin')
            ->from(route('admin.orders.show', $rejected))
            ->patch(route('admin.orders.status', $rejected), ['action' => 'accepted'])
            ->assertSessionHasErrors('action');
        $this->assertSame(Order::STATUS_REJECTED, $rejected->fresh()->status);
        $this->assertNull($rejected->fresh()->owner_accepted_at);
    }

    public function test_draft_order_offers_owner_decision_and_acceptance_allows_customer_confirmation(): void
    {
        $admin = $this->makeAdmin('draft-decision-owner@example.test');
        $user = $this->makeUser('draft-decision-customer@example.test');
        $conversation = Conversation::create([
            'user_id' => $user->id,
            'subject' => 'Draft decision',
            'status' => Conversation::STATUS_WAITING_OWNER,
            'last_message_at' => now(),
        ]);
        $order = $this->makeOrder($user, Order::STATUS_DRAFT, 'Samarinda', null, 1, null, [
            'conversation_id' => $conversation->id,
        ]);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.orders.show', $order))
            ->assertOk()
            ->assertSee('name="action"', false)
            ->assertSee('value="accepted"', false)
            ->assertSee('Diterima')
            ->assertSee('value="rejected"', false)
            ->assertSee('Ditolak')
            ->assertSee('value="cancelled"', false)
            ->assertSee('Dibatalkan');

        $this->actingAs($admin, 'admin')
            ->from(route('admin.orders.show', $order))
            ->patch(route('admin.orders.status', $order), [
                'action' => 'accepted',
                'owner_note' => 'Draft diterima owner untuk disiapkan.',
            ])
            ->assertRedirect(route('admin.orders.show', $order));

        $order->refresh();
        $this->assertSame(Order::STATUS_ACCEPTED, $order->status);
        $this->assertNotNull($order->owner_accepted_at);
        $this->assertNull($order->customer_confirmed_at);
        $this->assertDatabaseHas('order_status_histories', [
            'order_id' => $order->id,
            'from_status' => Order::STATUS_DRAFT,
            'to_status' => Order::STATUS_ACCEPTED,
            'note' => 'Draft diterima owner untuk disiapkan.',
        ]);

        $this->actingAs($user, 'web')
            ->post(route('orders.confirm', $order), ['delivery_city' => 'Samarinda'])
            ->assertRedirect(route('chat.show', $order->conversation_id));

        $order->refresh();
        $this->assertSame(Order::STATUS_ACCEPTED, $order->status);
        $this->assertNotNull($order->customer_confirmed_at);
        $this->assertDatabaseHas('order_status_histories', [
            'order_id' => $order->id,
            'from_status' => Order::STATUS_ACCEPTED,
            'to_status' => Order::STATUS_ACCEPTED,
            'note' => 'Pelanggan mengonfirmasi detail pesanan setelah diterima owner.',
        ]);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.orders.show', $order))
            ->assertOk()
            ->assertSee('Susun penawaran owner');
    }

    public function test_pending_order_with_quote_still_shows_owner_decision_options(): void
    {
        $admin = $this->makeAdmin('quote-decision-owner@example.test');
        $user = $this->makeUser('quote-decision-customer@example.test');
        $order = $this->makeOrder($user, Order::STATUS_PENDING_OWNER, 'Samarinda', null, 1, null, [
            'quote_sent_at' => now(),
            'quote_snapshot' => ['total_amount' => 150000, 'status' => 'sent'],
        ]);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.orders.show', $order))
            ->assertOk()
            ->assertSee('name="action"', false)
            ->assertSee('value="accepted"', false)
            ->assertSee('Diterima')
            ->assertSee('value="rejected"', false)
            ->assertSee('Ditolak')
            ->assertSee('Dibatalkan');

        $this->actingAs($admin, 'admin')
            ->from(route('admin.orders.show', $order))
            ->patch(route('admin.orders.status', $order), ['action' => 'accepted'])
            ->assertRedirect(route('admin.orders.show', $order));

        $order->refresh();
        $this->assertSame(Order::STATUS_ACCEPTED, $order->status);
        $this->assertNotNull($order->owner_accepted_at);
        $this->assertDatabaseHas('order_status_histories', [
            'order_id' => $order->id,
            'from_status' => Order::STATUS_PENDING_OWNER,
            'to_status' => Order::STATUS_ACCEPTED,
        ]);
    }

    public function test_owner_can_cancel_from_decision_dropdown_before_accepting(): void
    {
        $admin = $this->makeAdmin('cancel-decision-owner@example.test');
        $user = $this->makeUser('cancel-decision-customer@example.test');
        $order = $this->makeOrder($user, Order::STATUS_PENDING_OWNER);

        $this->actingAs($admin, 'admin')
            ->from(route('admin.orders.show', $order))
            ->patch(route('admin.orders.status', $order), [
                'action' => 'cancelled',
                'owner_note' => 'Customer membatalkan melalui chat.',
            ])
            ->assertRedirect(route('admin.orders.show', $order));

        $order->refresh();
        $this->assertSame(Order::STATUS_CANCELLED, $order->status);
        $this->assertNull($order->owner_accepted_at);
        $this->assertNull($order->owner_rejected_at);
        $this->assertDatabaseHas('order_status_histories', [
            'order_id' => $order->id,
            'from_status' => Order::STATUS_PENDING_OWNER,
            'to_status' => Order::STATUS_CANCELLED,
        ]);
    }

    public function test_live_chat_groups_sessions_per_customer_without_merging_same_names(): void
    {
        $admin = $this->makeAdmin('chat-group-owner@example.test');
        $elsa = $this->makeUser('elsa.one@example.test', 'Elsa Futri');
        $otherElsa = $this->makeUser('elsa.two@example.test', 'Elsa Futri');
        $budi = $this->makeUser('budi@example.test', 'Budi Santoso');

        $first = Conversation::create([
            'user_id' => $elsa->id,
            'subject' => 'Konsultasi buket wisuda',
            'status' => Conversation::STATUS_WAITING_OWNER,
            'last_message_at' => now()->subHours(2),
            'last_message_preview' => 'Sesi pertama Elsa',
        ]);
        $second = Conversation::create([
            'user_id' => $elsa->id,
            'subject' => 'Revisi wrapping',
            'status' => Conversation::STATUS_OWNER_ACTIVE,
            'last_message_at' => now()->subHour(),
            'last_message_preview' => 'Sesi kedua Elsa',
            'owner_unread_count' => 2,
        ]);
        $third = Conversation::create([
            'user_id' => $otherElsa->id,
            'subject' => 'Pesanan baru Elsa lain',
            'status' => Conversation::STATUS_BOT_ACTIVE,
            'last_message_at' => now()->subMinutes(30),
            'last_message_preview' => 'Sesi Elsa dengan akun berbeda',
        ]);
        $budiConversation = Conversation::create([
            'user_id' => $budi->id,
            'subject' => 'Konsultasi Budi',
            'status' => Conversation::STATUS_RESOLVED,
            'last_message_at' => now()->subMinutes(10),
            'last_message_preview' => 'Sesi Budi',
        ]);

        $order = $this->makeOrder($elsa, Order::STATUS_PENDING_OWNER, 'Samarinda', null, 1, null, [
            'conversation_id' => $second->id,
        ]);

        $response = $this->actingAs($admin, 'admin')
            ->get(route('admin.chat.index'))
            ->assertOk()
            ->assertSee('Sesi #' . $first->id)
            ->assertSee('Sesi #' . $second->id)
            ->assertSee('Sesi #' . $third->id)
            ->assertSee('Sesi #' . $budiConversation->id)
            ->assertSee('elsa.one@example.test')
            ->assertSee('elsa.two@example.test')
            ->assertSee($order->order_code)
            ->assertSee(route('admin.chat.show', $second), false)
            ->assertSee(route('admin.orders.show', $order), false);

        $customers = $response->viewData('customers');
        $this->assertSame(3, $customers->count());

        $elsaCard = $customers->getCollection()->firstWhere(fn ($card) => $card['user']?->id === $elsa->id);
        $this->assertSame(2, $elsaCard['session_count']);
        $this->assertCount(2, $elsaCard['sessions']);
        $this->assertSame(2, $elsaCard['unread_total']);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.chat.index', ['status' => Conversation::STATUS_WAITING_OWNER]))
            ->assertOk()
            ->assertSee('Sesi #' . $first->id)
            ->assertDontSee('Sesi #' . $second->id)
            ->assertDontSee('Sesi #' . $third->id);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.chat.index', ['q' => $order->order_code]))
            ->assertOk()
            ->assertSee('Sesi #' . $second->id)
            ->assertDontSee('Sesi #' . $first->id)
            ->assertDontSee('Sesi #' . $budiConversation->id);
    }

    public function test_owner_can_set_and_adjust_final_order_price_without_changing_catalog_price(): void
    {
        $admin = $this->makeAdmin('price-owner@example.test');
        $user = $this->makeUser('price-customer@example.test');
        $product = $this->makeProduct('Buket Harga Final', 150000);
        $order = $this->makeOrder($user, Order::STATUS_PENDING_OWNER, 'Samarinda', $product, 1);

        $this->actingAs($admin, 'admin')
            ->from(route('admin.orders.show', $order))
            ->patch(route('admin.orders.price', $order), [
                'final_total' => 175000,
                'owner_note' => 'Tambahan wrapping premium.',
            ])
            ->assertRedirect(route('admin.orders.show', $order));

        $order->refresh();
        $this->assertSame('175000.00', $order->total_amount);
        $this->assertNotNull($order->final_price_confirmed_at);
        $this->assertSame(150000.0, (float) $product->fresh()->price);
        $this->assertDatabaseHas('order_price_revisions', [
            'order_id' => $order->id,
            'previous_total' => 150000,
            'new_total' => 175000,
            'note' => 'Tambahan wrapping premium.',
        ]);

        $this->actingAs($admin, 'admin')
            ->from(route('admin.orders.show', $order))
            ->patch(route('admin.orders.price', $order), [
                'final_total' => 180000,
                'owner_note' => 'Penyesuaian kartu ucapan.',
            ])
            ->assertRedirect(route('admin.orders.show', $order));

        $this->assertSame('180000.00', $order->fresh()->total_amount);
        $this->assertSame(2, OrderPriceRevision::where('order_id', $order->id)->count());
        $this->assertDatabaseHas('order_price_revisions', [
            'order_id' => $order->id,
            'previous_total' => 175000,
            'new_total' => 180000,
            'note' => 'Penyesuaian kartu ucapan.',
        ]);

        $order->forceFill(['customer_confirmed_at' => now()])->save();
        $this->actingAs($admin, 'admin')
            ->post(route('admin.orders.quote', $order), ['custom_fee' => 0])
            ->assertRedirect(route('admin.orders.show', $order));

        $order->refresh();
        $this->assertSame(180000.0, (float) $order->quote_snapshot['total_amount']);
        $this->assertSame(180000.0, (float) $order->total_amount);
        $this->assertSame(150000.0, (float) $product->fresh()->price);
    }

    public function test_accepted_order_can_transition_to_sedang_dibuat_and_follow_the_production_flow(): void
    {
        $admin = $this->makeAdmin('crafting-owner@example.test');
        $user = $this->makeUser('crafting-customer@example.test');
        $order = $this->makeOrder($user, Order::STATUS_ACCEPTED);

        $this->actingAs($admin, 'admin')
            ->from(route('admin.orders.show', $order))
            ->patch(route('admin.orders.status', $order), ['status' => Order::STATUS_CRAFTING])
            ->assertRedirect(route('admin.orders.show', $order));
        $this->assertSame(Order::STATUS_CRAFTING, $order->fresh()->status);
        $this->assertSame('Sedang Dibuat', $order->fresh()->statusLabel());

        $this->actingAs($admin, 'admin')
            ->from(route('admin.orders.show', $order))
            ->patch(route('admin.orders.status', $order), ['status' => Order::STATUS_COMPLETED])
            ->assertSessionHasErrors('status');
        $this->assertSame(Order::STATUS_CRAFTING, $order->fresh()->status);

        $this->actingAs($admin, 'admin')
            ->from(route('admin.orders.show', $order))
            ->patch(route('admin.orders.status', $order), ['status' => Order::STATUS_READY])
            ->assertRedirect(route('admin.orders.show', $order));
        $this->assertSame(Order::STATUS_READY, $order->fresh()->status);

        $this->actingAs($admin, 'admin')
            ->from(route('admin.orders.show', $order))
            ->patch(route('admin.orders.status', $order), ['status' => Order::STATUS_COMPLETED])
            ->assertRedirect(route('admin.orders.show', $order));
        $this->assertSame(Order::STATUS_COMPLETED, $order->fresh()->status);
    }

    public function test_customer_location_is_stored_from_order_confirmation_and_chat_location(): void
    {
        $user = $this->makeUser('location-customer@example.test');
        $conversation = Conversation::create([
            'user_id' => $user->id,
            'subject' => 'Konsultasi lokasi pengantaran',
            'status' => Conversation::STATUS_BOT_ACTIVE,
            'bot_state' => 'main_menu',
            'last_message_at' => now(),
        ]);
        $product = $this->makeProduct('Buket Lokasi', 150000);
        $order = $this->makeOrder($user, Order::STATUS_DRAFT, null, $product, 1, null, [
            'conversation_id' => $conversation->id,
        ]);

        $this->actingAs($user, 'web')
            ->post(route('orders.confirm', $order), [
                'delivery_city' => 'Balikpapan',
                'delivery_address' => 'Jl. Gunung Guntur No. 8, Balikpapan',
            ])
            ->assertRedirect(route('chat.show', $conversation));

        $order->refresh();
        $this->assertSame(Order::STATUS_PENDING_OWNER, $order->status);
        $this->assertSame('Balikpapan', $order->delivery_city);
        $this->assertSame('Jl. Gunung Guntur No. 8, Balikpapan', $order->delivery_address);
        $this->assertSame('Balikpapan', $order->locationLabel());

        $this->actingAs($user, 'web')
            ->postJson(route('chat.location', $conversation), [
                'location_type' => 'delivery',
                'label' => 'Rumah penerima',
                'city' => 'Samarinda',
                'address' => 'Jl. Bukit Barisan No. 10, Samarinda',
                'maps_url' => 'https://maps.google.com/?q=-0.5,117.1',
            ])
            ->assertOk()
            ->assertJsonStructure(['messages']);

        $order->refresh();
        $this->assertSame('Samarinda', $order->delivery_city);
        $this->assertSame('Jl. Bukit Barisan No. 10, Samarinda', $order->delivery_address);
        $this->assertSame('https://maps.google.com/?q=-0.5,117.1', $order->delivery_map_url);
        $this->assertSame('Samarinda', $order->locationLabel());

        $message = ConversationMessage::where('conversation_id', $conversation->id)
            ->where('message_type', ConversationMessage::TYPE_LOCATION)
            ->firstOrFail();
        $this->assertSame('Samarinda', data_get($message->metadata, 'city'));
    }
}
