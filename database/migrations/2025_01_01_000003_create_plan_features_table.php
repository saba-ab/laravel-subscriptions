<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create(config('subscriptions.tables.plan_features', 'plan_features'), function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->foreignId('plan_id')->constrained(config('subscriptions.tables.plans', 'plans'))->cascadeOnDelete();
            $table->foreignId('feature_id')->constrained(config('subscriptions.tables.features', 'features'))->cascadeOnDelete();
            $table->unsignedBigInteger('included_quantity')->default(0);
            $table->boolean('is_unlimited')->default(false);
            $table->boolean('is_postpaid')->default(false);
            $table->string('reset_cycle')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
            $table->unique(['plan_id', 'feature_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(config('subscriptions.tables.plan_features', 'plan_features'));
    }
};
