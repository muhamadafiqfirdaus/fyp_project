<?php

namespace App\Console\Commands;

use App\Enums\EventStatus;
use App\Models\EventRegistration;
use App\Notifications\UpcomingEventReminder;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

class SendEventRemindersCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'events:send-reminders';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Send in-app reminders for upcoming published events';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $now = Carbon::now();
        $windowEnd = $now->copy()->addDay();

        $registrations = EventRegistration::query()
            ->whereNull('reminder_sent_at')
            ->whereHas('event', function ($query) use ($now, $windowEnd): void {
                $query
                    ->where('status', EventStatus::Published->value)
                    ->whereBetween('starts_at', [$now, $windowEnd]);
            })
            ->with(['user', 'event'])
            ->get();

        foreach ($registrations as $registration) {
            if ($registration->user === null || $registration->event === null) {
                continue;
            }

            $registration->user->notify(new UpcomingEventReminder($registration->event));
            $registration->reminder_sent_at = $now;
            $registration->save();
        }

        $this->info('Processed reminders: '.$registrations->count());

        return self::SUCCESS;
    }
}
