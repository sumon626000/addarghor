<?php
use Illuminate\Support\Facades\Artisan;
use App\Models\AdminAccount;
Artisan::command('adda:create-owner',function(){if(AdminAccount::query()->exists()){ $this->error('An administrator already exists.');return 1;} $email=$this->ask('Owner email');$name=$this->ask('Owner name');$password=$this->secret('Password (at least 16 characters)');if(!filter_var($email,FILTER_VALIDATE_EMAIL)||!is_string($name)||trim($name)===''||!is_string($password)||strlen($password)<16){$this->error('Invalid credentials');return 1;}AdminAccount::create(['email'=>$email,'name'=>$name,'password'=>$password,'role'=>'owner','enabled'=>true]);$this->info('Owner created.');return 0;});

Artisan::command('adda:demo-seed',function(){\App\Demo\DemoFixtures::seed();$this->info('Isolated synthetic fixtures seeded. No credentials or payment settlements created.');return 0;});

Artisan::command('adda:integrity-check',function(){ $counts=\App\Integrity\IntegrityReport::counts(); foreach($counts as $name=>$count) $this->line($name.': '.$count); return array_sum($counts)===0?0:1; });

Artisan::command('adda:health-heartbeat',function(){\Illuminate\Support\Facades\Cache::put('adda.health.cron',time(),86400);return 0;});
\Illuminate\Support\Facades\Schedule::command('adda:health-heartbeat')->everyMinute();
Artisan::command('adda:health-check',function(){ $this->line(json_encode(\App\Health\HealthSnapshot::collect(),JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR));return 0;});

Artisan::command('adda:payment-reconcile',function(){ $count=app(\App\Payments\PaymentRecovery::class)->runBatch(); \Illuminate\Support\Facades\Cache::put('adda.health.payment',time(),86400); $this->info('Recovery records processed: '.$count); return 0; });
\Illuminate\Support\Facades\Schedule::command('adda:payment-reconcile')->everyMinute()->withoutOverlapping(5);

Artisan::command('adda:expire-direct-messages', function () {
    $days = (int) config('adda.direct_chat_retention_days');
    if ($days > 0) {
        $cutoff = now()->subDays($days);
        \Illuminate\Support\Facades\DB::transaction(function () use ($cutoff) {
            \Illuminate\Support\Facades\DB::table('adda_direct_messages')->where('created_at', '<', $cutoff)->delete();
            \Illuminate\Support\Facades\DB::table('adda_chat_reactions')->where('scope', 'private')
                ->whereNotExists(fn ($query) => $query->selectRaw('1')->from('adda_direct_messages')
                    ->whereColumn('adda_direct_messages.id', 'adda_chat_reactions.message_id'))->delete();
        }, 3);
    }
    return 0;
});
\Illuminate\Support\Facades\Schedule::command('adda:expire-direct-messages')->daily()->withoutOverlapping();

Artisan::command('adda:demo-music', function () {
    \App\Demo\DemoMusic::seed();
    $this->info('Original demo track seeded.');
    return 0;
});

Artisan::command('adda:demo-board', function () {
    \App\Demo\DemoCommunityBoard::seed();
    $this->info('Community board demo posts seeded.');
    return 0;
});

Artisan::command('adda:dispatch-push', function () {
    $this->info('Notifications processed: '.app(\App\Notifications\PushDelivery::class)->dispatch());
    return 0;
});
\Illuminate\Support\Facades\Schedule::command('adda:dispatch-push')->everyMinute()->withoutOverlapping(3);
