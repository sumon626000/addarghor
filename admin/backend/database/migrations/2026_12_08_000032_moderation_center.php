<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('adda_moderation_reports', function (Blueprint $table): void {
            $table->id();
            $table->bigInteger('reporter_id');
            $table->foreign('reporter_id')->references('id')->on('adda_users');
            $table->bigInteger('subject_id')->nullable();
            $table->string('scope', 16);
            $table->unsignedBigInteger('context_id')->default(0);
            $table->unsignedBigInteger('target_id');
            $table->string('evidence', 8)->default('text');
            $table->string('reason', 500);
            $table->string('state', 16)->default('submitted');
            $table->foreignId('assigned_id')->nullable()->constrained('admin_accounts')->nullOnDelete();
            $table->timestamps();
            $table->unique(['reporter_id', 'scope', 'context_id', 'target_id', 'evidence'], 'adda_moderation_report_identity');
            $table->index(['assigned_id', 'state', 'id']);
        });
        Schema::create('adda_chat_sanctions', function (Blueprint $table): void {
            $table->string('scope', 16);
            $table->unsignedBigInteger('context_id');
            $table->bigInteger('user_id');
            $table->foreign('user_id')->references('id')->on('adda_users');
            $table->unsignedBigInteger('muted_until');
            $table->primary(['scope', 'context_id', 'user_id']);
        });
        foreach (['adda_chat_messages', 'adda_direct_messages'] as $name) {
            Schema::table($name, function (Blueprint $table): void {
                $table->unsignedBigInteger('hidden_at')->nullable();
            });
        }

        $legacy = DB::table('adda_board_reports as r')->join('adda_board_posts as p', 'p.id', '=', 'r.post_id')
            ->select('r.user_id', 'p.user_id')->selectRaw("'community', 0, r.post_id, 'text', r.reason, ".
                "CASE WHEN r.reviewed_at IS NULL THEN 'submitted' WHEN p.state = 'hidden' THEN 'resolved' ELSE 'dismissed' END, ".
                "r.created_at, COALESCE(r.reviewed_at, r.created_at)");
        DB::table('adda_moderation_reports')->insertOrIgnoreUsing([
            'reporter_id', 'subject_id', 'scope', 'context_id', 'target_id', 'evidence',
            'reason', 'state', 'created_at', 'updated_at',
        ], $legacy);
    }

    public function down(): void
    {
        foreach (['adda_chat_messages', 'adda_direct_messages'] as $name) {
            Schema::table($name, fn (Blueprint $table) => $table->dropColumn('hidden_at'));
        }
        Schema::dropIfExists('adda_chat_sanctions');
        Schema::dropIfExists('adda_moderation_reports');
    }
};
