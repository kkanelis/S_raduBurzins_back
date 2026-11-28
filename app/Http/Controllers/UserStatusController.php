<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Nameday;
use App\Models\Surnameday;

class UserStatusController extends Controller
{
    public function index()
    {
        $users = User::where('is_approved', 1)
            ->select('id', 'first_name', 'last_name', 'date_of_birth', 'is_admin')
            ->get();

        return response()->json([
            'users' => $users,
        ]);
    }

    public function getUsers()
    {
        return User::query()
            ->where('is_approved', true)
            ->orderBy('last_name')
            ->get([
                'id', 'first_name', 'last_name', 'nickname', 'date_of_birth',
                'avatar_path', 'cover_path', 'profile_description', 'location',
                'location_visible', 'hobbies', 'extra_info', 'quote', 'profile_design',
                'updated_at',
            ])
            ->map(function (User $user) {
                $array = $user->toArray();
                $placeholder = 'mūsu ģimenes loceklis ar sirsnību';
                if (is_string($array['profile_description'] ?? null)
                    && str_contains(mb_strtolower($array['profile_description'], 'UTF-8'), $placeholder)) {
                    $array['profile_description'] = null;
                }
                $array['birthday'] = $this->isBirthday($user);
                $array['namedays'] = $this->namedaysForNames($user->first_name);
                $array['surnamedays'] = $this->surnamedaysForNames($user->last_name);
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

    private function splitPersonNames(string $value): array
    {
        return array_values(array_filter(preg_split('/[\s\-]+/u', trim($value)) ?: []));
    }

    private function normalizedName(string $value): string
    {
        $value = mb_strtolower(trim($value), 'UTF-8');
        $map = ['ā'=>'a','č'=>'c','ē'=>'e','ģ'=>'g','ī'=>'i','ķ'=>'k','ļ'=>'l','ņ'=>'n','š'=>'s','ū'=>'u','ž'=>'z'];
        return strtr($value, $map);
    }

    private function namedaysForNames(string $firstName): array
    {
        $names = $this->splitPersonNames($firstName);
        $found = [];
        foreach (Nameday::all(['date', 'names']) as $nameday) {
            foreach ($nameday->names as $knownName) {
                foreach ($names as $personName) {
                    if ($this->normalizedName($personName) === $this->normalizedName($knownName)) {
                        $found[] = ['name' => $personName, 'date' => $nameday->date];
                    }
                }
            }
        }
        if ($found === []) {
            foreach ($names as $personName) {
                $found[] = ['name' => $personName, 'date' => '05-22'];
            }
        }
        return $found;
    }

    private function surnamedaysForNames(string $lastName): array
    {
        $names = $this->splitPersonNames($lastName);
        $found = [];
        foreach (Surnameday::all(['date', 'surnames']) as $surnameday) {
            foreach ($surnameday->surnames as $knownName) {
                foreach ($names as $personName) {
                    if ($this->surnamedayMatchesName($personName, $knownName)) {
                        $found[] = ['name' => $personName, 'date' => $surnameday->date];
                    }
                }
            }
        }
        if ($found === []) {
            foreach ($names as $personName) {
                $found[] = ['name' => $personName, 'date' => '08-03'];
            }
        }
        return $found;
    }

    private function surnamedayMatchesName(string $personName, string $knownName): bool
    {
        $person = $this->surnamedayStem($personName);
        $known = $this->surnamedayStem($knownName);

        if (! $person || ! $known) {
            return false;
        }

        return $person === $known;
    }

    private function surnamedayStem(string $name): ?string
    {
        $normalized = $this->normalizedName($name);
        $suffixes = ['is', 'us', 'as', 'es', 'os', 'a', 'e', 'i', 's', 'š'];

        foreach ($suffixes as $suffix) {
            if (str_ends_with($normalized, $suffix)) {
                $stem = substr($normalized, 0, -strlen($suffix));
                if (strlen($stem) >= 3) {
                    return $stem;
                }
            }
        }

        return null;
    }
}
