<?php

use App\Jobs\SendJournalSummary;
use App\Models\User;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use Symfony\Component\Console\Command\Command;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('journal:summary {--user= : Send only to this user ID}', function () {
    $selectedUser = $this->option('user');
    $selectedUserId = null;

    if ($selectedUser !== null) {
        $selectedUserId = filter_var($selectedUser, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        if ($selectedUserId === false || ! User::whereKey($selectedUserId)->exists()) {
            $this->error('Provide an existing positive user ID.');

            return Command::FAILURE;
        }
    }

    $dispatched = 0;
    User::query()
        ->when($selectedUserId, fn ($query) => $query->whereKey($selectedUserId))
        ->chunkById(100, function ($users) use (&$dispatched) {
            foreach ($users as $user) {
                SendJournalSummary::dispatch($user->id)->afterCommit();
                $dispatched++;
            }
        });

    $this->info("Queued {$dispatched} journal summary job(s).");

    return Command::SUCCESS;
})->purpose('Queue local-learning journal summaries; mail transport determines delivery');

Schedule::command('journal:summary')->weeklyOn(1, '08:00')->withoutOverlapping();
