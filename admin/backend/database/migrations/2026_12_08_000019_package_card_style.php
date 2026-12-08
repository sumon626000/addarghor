<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('adda_package_versions', function (Blueprint $table): void {
            $table->string('card_style', 16)->default('classic');
        });
    }

    public function down(): void
    {
        Schema::table('adda_package_versions', fn (Blueprint $table) => $table->dropColumn('card_style'));
    }
};
