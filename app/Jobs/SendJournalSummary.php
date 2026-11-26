<?php

namespace App\Jobs;

use App\Mail\JournalSummary;
use App\Models\User;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;

class SendJournalSummary implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $timeout = 60;

    public function __construct(public int $userId) {}

    public function handle(): void
    {
        $user = User::find($this->userId);

        if (! $user) {
            return;
        }

        Mail::to($user->email)->send(new JournalSummary(
            $user->name,
            $user->posts()->count(),
        ));
    }
}
