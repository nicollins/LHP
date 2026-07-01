<?php

namespace App\Console\Commands;

use App\Services\EventReminderService;
use Illuminate\Console\Command;

class SendEventReminders extends Command
{
    protected $signature = 'events:send-reminders';

    protected $description = 'Send due 3-day and 24-hour event reminders to attendees';

    public function handle(EventReminderService $service): int
    {
        $results = $service->dispatchDue();

        foreach ($results as $window => $count) {
            $this->info("{$window} reminders sent: {$count}");
        }

        return self::SUCCESS;
    }
}
