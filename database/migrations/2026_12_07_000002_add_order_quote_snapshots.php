<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->json('quote_snapshot')->nullable();
            $table->timestamp('quote_sent_at')->nullable();
            $table->timestamp('quote_accepted_at')->nullable();
            $table->timestamp('quote_revision_requested_at')->nullable();
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->string('product_image_path')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            $table->dropColumn('product_image_path');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn([
                'quote_snapshot',
                'quote_sent_at',
                'quote_accepted_at',
                'quote_revision_requested_at',
            ]);
        });
    }
};
