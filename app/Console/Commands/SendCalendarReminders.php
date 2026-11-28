<?php

namespace App\Console\Commands;

use App\Models\Nameday;
use App\Models\Surnameday;
use App\Models\User;
use App\Notifications\FamilyUpdate;
use App\Support\FamilyDaysMatcher;
use Carbon\Carbon;
use Illuminate\Console\Command;
use NotificationChannels\WebPush\WebPushChannel;

class SendCalendarReminders extends Command
{
    protected $signature = 'calendar:send-reminders';

    protected $description = 'Send push reminders for family days happening tomorrow.';

    public function handle(FamilyDaysMatcher $matcher): int
    {
        $tomorrow = Carbon::tomorrow();
        $monthDay = $tomorrow->format('m-d');
        $nameDayNames = Nameday::query()->where('date', $monthDay)->first(['names'])?->names ?? [];
        $surnameDayNames = Surnameday::query()->where('date', $monthDay)->first(['surnames'])?->surnames ?? [];
        $notificationChannel = app(WebPushChannel::class);
        $sent = 0;
        $failed = 0;

        User::query()
            ->where('is_approved', true)
            ->where('calendar_reminders_enabled', true)
            ->whereHas('pushSubscriptions')
            ->with('pushSubscriptions')
            ->orderBy('id')
            ->chunkById(100, function ($users) use (
                $matcher,
                $tomorrow,
                $nameDayNames,
                $surnameDayNames,
                $notificationChannel,
                &$sent,
                &$failed,
            ): void {
                foreach ($users as $user) {
                    $celebrations = [];
                    $matchedNames = $matcher->matchedGivenNames($user->first_name, $nameDayNames);
                    if ($matchedNames !== []) {
                        $celebrations[] = 'vārda diena (' . implode(', ', array_column($matchedNames, 'name')) . ')';
                    }

                    $matchedSurnames = [];
                    foreach ($matcher->personNames($user->last_name) as $personSurname) {
                        foreach ($surnameDayNames as $calendarSurname) {
                            if ($matcher->surnameMatchesName($personSurname, $calendarSurname)) {
                                $matchedSurnames[$matcher->normalizedName($calendarSurname)] = $calendarSurname;
                            }
                        }
                    }
                    if ($matchedSurnames !== []) {
                        $celebrations[] = 'uzvārda diena (' . implode(', ', array_values($matchedSurnames)) . ')';
                    }

                    if ($user->date_of_birth?->format('m-d') === $tomorrow->format('m-d')) {
                        $celebrations[] = 'dzimšanas diena';
                    }

                    if ($celebrations === []) {
                        continue;
                    }

                    $notification = new FamilyUpdate(
                        'Rīt ģimenē svētki!',
                        'Rīt tev ir ' . implode(' un ', $celebrations) . '.',
                        '/calendar',
                    );

                    foreach ($notificationChannel->send($user, $notification) as $report) {
                        $report->isSuccess() ? $sent++ : $failed++;
                    }
                }
            });

        $this->info("Push service accepted {$sent} reminder(s); {$failed} failed.");

        return $failed > 0 && $sent === 0 ? self::FAILURE : self::SUCCESS;
    }
}
