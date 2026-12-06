<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_code', 30)->unique();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('conversation_id')->nullable()->constrained('conversations')->nullOnDelete();
            $table->string('order_type', 20)->default('catalog');
            $table->string('status', 40)->default('draft')->index();
            $table->decimal('subtotal_amount', 12, 2)->default(0);
            $table->decimal('total_amount', 12, 2)->default(0);
            $table->json('custom_details')->nullable();
            $table->text('delivery_address')->nullable();
            $table->string('delivery_map_url', 500)->nullable();
            $table->text('greeting_card_message')->nullable();
            $table->text('customer_note')->nullable();
            $table->text('owner_note')->nullable();
            $table->timestamp('customer_confirmed_at')->nullable();
            $table->timestamp('owner_confirmed_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'created_at']);
            $table->index(['conversation_id', 'created_at']);
            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
