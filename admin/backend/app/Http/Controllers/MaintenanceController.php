<?php

namespace App\Http\Controllers;

use App\Admin\SensitiveAction;
use App\Health\RuntimeMaintenance;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

final class MaintenanceController
{
    public function save(Request $request)
    {
        $data = $request->validate([
            'maintenance' => 'required|boolean',
            'password' => 'required|string|max:1024',
            'reason' => 'required|string|max:500',
        ]);
        SensitiveAction::verify($request->user(), $data['password']);
        DB::transaction(function () use ($request, $data): void {
            $table = DB::table('adda_runtime_state');
            $table->insertOrIgnore(['id' => 1, 'maintenance' => false]);
            $old = $table->where('id', 1)->lockForUpdate()->first();
            $table->where('id', 1)->update(['maintenance' => (bool) $data['maintenance']]);
            DB::table('admin_action_log')->insert([
                'admin_id' => $request->user()->id, 'member_id' => 0, 'action' => 'runtime.maintenance',
                'reason' => $data['reason'], 'before' => json_encode(['maintenance' => (bool) $old->maintenance], JSON_THROW_ON_ERROR),
                'after' => json_encode(['maintenance' => (bool) $data['maintenance']], JSON_THROW_ON_ERROR), 'created_at' => now(),
            ]);
        }, 3);
        Cache::forget(RuntimeMaintenance::KEY);
        return back()->with('status', app()->isLocale('bn') ? 'রক্ষণাবেক্ষণ সেটিং আপডেট হয়েছে।' : 'Maintenance setting updated.');
    }
}
