<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Nameday;
use App\Models\Surnameday;
use App\Support\FamilyDaysMatcher;

class UserStatusController extends Controller
{
    public function index()
    {
        $users = User::where('is_approved', 1)
            ->select('id', 'first_name', 'last_name', 'date_of_birth')
            ->get();

        return response()->json([
            'users' => $users->map(fn (User $user) => [
                'id' => $user->id,
                'first_name' => $user->first_name,
                'last_name' => $user->last_name,
                'birthday' => $this->isBirthday($user),
            ]),
        ]);
    }

    public function getUsers(FamilyDaysMatcher $matcher)
    {
        $namedays = Nameday::query()->get(['date', 'names']);
        $surnamedays = Surnameday::query()->get(['date', 'surnames']);

        return User::query()
            ->where('is_approved', true)
            ->orderBy('last_name')
            ->get([
                'id', 'first_name', 'last_name', 'nickname', 'date_of_birth',
                'avatar_path', 'cover_path', 'profile_description', 'location',
                'location_visible', 'hobbies', 'extra_info', 'quote', 'profile_design',
                'updated_at',
            ])
            ->map(function (User $user) use ($matcher, $namedays, $surnamedays) {
                $array = $user->toArray();
                $placeholder = 'mūsu ģimenes loceklis ar sirsnību';
                if (is_string($array['profile_description'] ?? null)
                    && str_contains(mb_strtolower($array['profile_description'], 'UTF-8'), $placeholder)) {
                    $array['profile_description'] = null;
                }
                $array['birthday'] = $this->isBirthday($user);
                $array['namedays'] = $matcher->namedaysForNames($user->first_name, $namedays);
                $array['surnamedays'] = $matcher->surnamedaysForNames($user->last_name, $surnamedays);
                if (! $user->location_visible) {
                    unset($array['location']);
                }
                return $array;
            });
    }

    private function isBirthday(User $user): bool
    {
        if (! $user->date_of_birth) {
            return false;
        }
        return $user->date_of_birth->format('m-d') === now()->format('m-d');
    }
}
