<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('adda_booking_tickets', function (Blueprint $table): void {
            $table->bigInteger('booking_id')->primary();
            $table->foreign('booking_id')->references('id')->on('adda_bookings')->cascadeOnDelete();
            $table->char('token_digest', 64)->unique();
            $table->text('encrypted_token');
            $table->bigInteger('booking_created_at');
            $table->bigInteger('expires_at');
            $table->timestamp('used_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('adda_booking_tickets');
    }
};
