<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create(config('subscriptions.tables.subscriptions', 'subscriptions'), function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->morphs('subscriber');
            $table->foreignId('plan_id')->constrained(config('subscriptions.tables.plans', 'plans'));
            $table->string('slug')->default('default');
            $table->string('status');
            $table->unsignedInteger('quantity')->default(1);
            $table->timestamp('current_period_start')->nullable();
            $table->timestamp('current_period_end')->nullable();
            $table->timestamp('trial_ends_at')->nullable();
            $table->timestamp('grace_ends_at')->nullable();
            $table->timestamp('paused_at')->nullable();
            $table->timestamp('canceled_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
            $table->index(['subscriber_type', 'subscriber_id', 'slug']);
            $table->index('status');
            $table->index('current_period_end');
            $table->index('grace_ends_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(config('subscriptions.tables.subscriptions', 'subscriptions'));
    }
};
