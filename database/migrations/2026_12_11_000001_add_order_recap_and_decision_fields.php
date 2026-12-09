<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('delivery_city', 100)->nullable()->after('delivery_address')->index();
            $table->timestamp('owner_rejected_at')->nullable()->after('owner_accepted_at');
            $table->text('rejection_reason')->nullable()->after('owner_note');
            $table->timestamp('final_price_confirmed_at')->nullable()->after('quote_accepted_at');
        });

        Schema::create('order_price_revisions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->string('changed_by_type', 20)->nullable();
            $table->unsignedBigInteger('changed_by_id')->nullable();
            $table->decimal('previous_total', 12, 2)->nullable();
            $table->decimal('new_total', 12, 2);
            $table->text('note')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['order_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_price_revisions');

        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex(['delivery_city']);
            $table->dropColumn([
                'delivery_city',
                'owner_rejected_at',
                'rejection_reason',
                'final_price_confirmed_at',
            ]);
        });
    }
};
