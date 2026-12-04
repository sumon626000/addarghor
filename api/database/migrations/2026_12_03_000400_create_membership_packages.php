<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('membership_packages', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 48)->unique();
            $table->string('kind', 24);
            $table->string('name_bn');
            $table->string('name_en');
            $table->text('description_bn');
            $table->text('description_en');
            $table->unsignedInteger('price_bdt');
            $table->unsignedSmallInteger('duration_months')->nullable();
            $table->unsignedSmallInteger('booking_total')->nullable();
            $table->unsignedSmallInteger('booking_per_month')->nullable();
            $table->boolean('includes_registration')->default(false);
            $table->boolean('published')->default(false)->index();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('membership_packages');
    }
};
