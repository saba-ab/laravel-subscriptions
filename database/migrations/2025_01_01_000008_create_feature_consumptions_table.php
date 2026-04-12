<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create(config('subscriptions.tables.feature_consumptions', 'feature_consumptions'), function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->foreignId('subscription_id')->constrained(config('subscriptions.tables.subscriptions', 'subscriptions'))->cascadeOnDelete();
            $table->foreignId('feature_id')->constrained(config('subscriptions.tables.features', 'features'))->cascadeOnDelete();
            $table->unsignedBigInteger('amount');
            $table->string('idempotency_key')->nullable();
            $table->timestamp('consumed_at');
            $table->json('metadata')->nullable();
            $table->timestamps();
            $table->unique(['subscription_id', 'feature_id', 'idempotency_key']);
            $table->index(['subscription_id', 'feature_id', 'consumed_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(config('subscriptions.tables.feature_consumptions', 'feature_consumptions'));
    }
};
