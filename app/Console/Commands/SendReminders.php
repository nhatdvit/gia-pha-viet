<?php

namespace App\Console\Commands;

use App\Notifications\AppNotice;
use App\Services\EventCalendarService;
use App\Services\Notifier;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;

class SendReminders extends Command
{
    protected $signature = 'reminders:send';

    protected $description = 'Nhắc giỗ và sự kiện sắp diễn ra (trước 3 ngày và đúng ngày) qua chuông thông báo';

    public function handle(EventCalendarService $calendar, Notifier $notifier): int
    {
        $today = CarbonImmutable::today();
        $sent = 0;

        foreach ([3 => 'sau 3 ngày', 0 => 'hôm nay'] as $lead => $when) {
            $date = $today->addDays($lead);
            foreach ($calendar->occurrences($date, $date) as $o) {
                $subject = $o['event'] ? $o['event']->uuid : $o['member']->uuid;
                $sent += $notifier->broadcast(new AppNotice(
                    kind: $o['kind'] === 'memorial' ? 'memorial' : 'event',
                    title: ($o['kind'] === 'memorial' ? 'Giỗ ' : '').$o['title'].' – '.$when,
                    body: trim($date->format('d/m/Y').($o['lunar'] ? ' ('.$o['lunar'].')' : '').($o['time'] ? ' · '.$o['time'] : '')),
                    url: $o['event'] ? route('events.show', $o['event'], false) : route('members.show', $o['member'], false),
                    icon: $o['icon'],
                    key: "remind:{$o['kind']}:{$subject}:{$date->format('Y-m-d')}:{$lead}",
                ));
            }
        }

        $this->info("Đã gửi {$sent} thông báo nhắc.");

        return self::SUCCESS;
    }
}
