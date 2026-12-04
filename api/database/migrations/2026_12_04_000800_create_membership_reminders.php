<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('membership_reminders', function (Blueprint $table): void {
            $table->foreignId('entitlement_id')->constrained('membership_entitlements')->cascadeOnDelete();
            $table->unsignedSmallInteger('days_remaining');
            $table->timestamp('queued_at');
            $table->primary(['entitlement_id', 'days_remaining']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('membership_reminders');
    }
};
