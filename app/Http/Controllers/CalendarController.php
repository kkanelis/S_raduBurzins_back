<?php

namespace App\Http\Controllers;

use App\Models\Nameday;
use App\Models\SpecialDay;
use App\Models\Surnameday;
use App\Models\User;
use App\Support\FamilyDaysMatcher;
use App\Support\SharedUserIdList;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CalendarController extends Controller
{
    public function month(Request $request, FamilyDaysMatcher $matcher): JsonResponse
    {
        $validated = $request->validate([
            'year' => ['required', 'integer', 'between:1900,2200'],
            'month' => ['required', 'integer', 'between:1,12'],
        ]);

        $year = (int) $validated['year'];
        $month = (int) $validated['month'];
        $firstDate = Carbon::createFromDate($year, $month, 1)->startOfDay();
        $lastDate = $firstDate->copy()->endOfMonth();
        $currentUserId = (int) $request->user()->getKey();

        $users = User::query()
            ->where('is_approved', true)
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->get(['id', 'first_name', 'last_name', 'nickname', 'date_of_birth', 'avatar_path']);

        $nameDaysByMonthDay = Nameday::query()
            ->where('date', 'like', sprintf('%02d-%%', $month))
            ->get(['date', 'names'])
            ->keyBy('date');

        $surnameDaysByMonthDay = Surnameday::query()
            ->where('date', 'like', sprintf('%02d-%%', $month))
            ->get(['date', 'surnames'])
            ->keyBy('date');

        $events = SpecialDay::query()
            ->where(function (Builder $query) use ($currentUserId) {
                $query->where('is_public', true)
                    ->orWhere('user_id', $currentUserId)
                    ->orWhereJsonContains('shared_with_user_ids', $currentUserId);
            })
            ->where(function (Builder $query) use ($firstDate, $lastDate, $month) {
                $query->whereBetween('date', [$firstDate->toDateString(), $lastDate->toDateString()])
                    ->orWhere(function (Builder $recurring) use ($month) {
                        $recurring->where('repeats', true)
                            ->whereMonth('date', $month);
                    });
            })
            ->orderBy('event_time')
            ->orderBy('title')
            ->get();

        $eventsByDate = [];
        foreach ($events as $event) {
            $eventDay = $event->date->day;
            if (! checkdate($month, $eventDay, $year)) {
                continue;
            }

            $occurrenceDate = $event->repeats
                ? Carbon::createFromDate($year, $month, $eventDay)->toDateString()
                : $event->date->toDateString();

            $isOwner = (int) $event->user_id === $currentUserId;
            $isSharedWithMe = in_array(
                $currentUserId,
                SharedUserIdList::normalize($event->shared_with_user_ids),
                true,
            );

            $eventsByDate[$occurrenceDate][] = [
                'id' => $event->getKey(),
                'title' => $event->title,
                'description' => $event->description,
                'date' => $occurrenceDate,
                'repeats' => $event->repeats,
                'event_time' => $event->event_time,
                'location' => $event->location,
                'is_for_me' => $isOwner || $isSharedWithMe,
            ];
        }

        $usersByGivenName = [];
        $usersBySurnameStem = [];
        $birthdaysByMonthDay = [];

        foreach ($users as $user) {
            foreach ($matcher->personNames($user->first_name) as $personName) {
                $usersByGivenName[$matcher->normalizedName($personName)][] = [
                    'user' => $user,
                    'person_name' => $personName,
                ];
            }

            foreach ($matcher->personNames($user->last_name) as $personSurname) {
                $stem = $matcher->surnameStem($personSurname);
                if ($stem !== null) {
                    $usersBySurnameStem[$stem][$user->getKey()] = $user;
                }
            }

            if ($user->date_of_birth && $user->date_of_birth->year <= $year) {
                $birthdaysByMonthDay[$user->date_of_birth->format('m-d')][] = $user;
            }
        }

        $days = [];
        for ($date = $firstDate->copy(); $date->lte($lastDate); $date->addDay()) {
            $dateKey = $date->toDateString();
            $monthDay = $date->format('m-d');
            $nameRecord = $nameDaysByMonthDay->get($monthDay);
            $surnameRecord = $surnameDaysByMonthDay->get($monthDay);
            $familyNameDays = [];
            $familySurnameDays = [];

            foreach ($nameRecord?->names ?? [] as $calendarName) {
                $matches = $usersByGivenName[$matcher->normalizedName($calendarName)] ?? [];
                if ($matches === []) {
                    continue;
                }

                $members = [];
                foreach ($matches as $match) {
                    $user = $match['user'];
                    $members[$user->getKey()] = $this->memberData(
                        $user,
                        $currentUserId,
                        $match['person_name'],
                    );
                }

                $familyNameDays[$matcher->normalizedName($calendarName)] = [
                    'name' => $calendarName,
                    'members' => array_values($members),
                ];
            }

            foreach ($surnameRecord?->surnames ?? [] as $calendarSurname) {
                $stem = $matcher->surnameStem($calendarSurname);
                $members = $stem === null ? [] : ($usersBySurnameStem[$stem] ?? []);
                if ($members === []) {
                    continue;
                }

                $familySurnameDays[$stem] ??= [
                    'surname' => $calendarSurname,
                    'members' => [],
                ];
                foreach ($members as $user) {
                    $familySurnameDays[$stem]['members'][$user->getKey()] = $this->memberData(
                        $user,
                        $currentUserId,
                    );
                }
            }

            $birthdays = array_map(
                fn (User $user): array => [
                    ...$this->memberData($user, $currentUserId),
                    'age_turning' => $year - $user->date_of_birth->year,
                ],
                $birthdaysByMonthDay[$monthDay] ?? [],
            );

            $days[$dateKey] = [
                'date' => $dateKey,
                'name_days' => $nameRecord?->names ?? [],
                'surname_days' => $surnameRecord?->surnames ?? [],
                'family_name_days' => array_values($familyNameDays),
                'family_surname_days' => array_map(
                    fn (array $group): array => [
                        ...$group,
                        'members' => array_values($group['members']),
                    ],
                    array_values($familySurnameDays),
                ),
                'birthdays' => $birthdays,
                'events' => $eventsByDate[$dateKey] ?? [],
            ];
        }

        return response()->json([
            'year' => $year,
            'month' => $month,
            'days' => $days,
        ]);
    }

    private function memberData(User $user, int $currentUserId, ?string $matchedName = null): array
    {
        return [
            'id' => $user->getKey(),
            'first_name' => $user->first_name,
            'last_name' => $user->last_name,
            'nickname' => $user->nickname,
            'avatar_path' => $user->avatar_path,
            'matched_name' => $matchedName,
            'is_me' => (int) $user->getKey() === $currentUserId,
        ];
    }
}
