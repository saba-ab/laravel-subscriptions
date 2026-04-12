<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create(config('subscriptions.tables.subscription_items', 'subscription_items'), function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->foreignId('subscription_id')->constrained(config('subscriptions.tables.subscriptions', 'subscriptions'))->cascadeOnDelete();
            $table->morphs('itemable');
            $table->unsignedInteger('quantity')->default(1);
            $table->unsignedBigInteger('used_quantity')->default(0);
            $table->timestamp('period_start')->nullable();
            $table->timestamp('period_end')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
            $table->index(['subscription_id', 'itemable_type', 'itemable_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(config('subscriptions.tables.subscription_items', 'subscription_items'));
    }
};
