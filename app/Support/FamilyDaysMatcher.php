<?php

namespace App\Support;

use App\Models\Nameday;
use App\Models\Surnameday;

class FamilyDaysMatcher
{
    public function personNames(?string $value): array
    {
        return array_values(array_filter(
            preg_split('/[\s\-]+/u', trim((string) $value)) ?: []
        ));
    }

    public function normalizedName(string $value): string
    {
        $value = mb_strtolower(trim($value), 'UTF-8');
        $map = ['ā'=>'a','č'=>'c','ē'=>'e','ģ'=>'g','ī'=>'i','ķ'=>'k','ļ'=>'l','ņ'=>'n','š'=>'s','ū'=>'u','ž'=>'z'];

        return strtr($value, $map);
    }

    public function namedaysForNames(string $fullName, iterable $namedays): array
    {
        $names = $this->personNames($fullName);
        $found = [];

        foreach ($namedays as $nameday) {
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

    public function matchedGivenNames(string $fullName, array $calendarNames): array
    {
        $matches = [];

        foreach ($calendarNames as $calendarName) {
            foreach ($this->personNames($fullName) as $personName) {
                if ($this->normalizedName($personName) === $this->normalizedName($calendarName)) {
                    $matches[$this->normalizedName($calendarName)] = [
                        'name' => $calendarName,
                        'person_name' => $personName,
                    ];
                    break;
                }
            }
        }

        return array_values($matches);
    }

    public function surnamedaysForNames(string $fullName, iterable $surnamedays): array
    {
        $names = $this->personNames($fullName);
        $found = [];

        foreach ($surnamedays as $surnameday) {
            foreach ($surnameday->surnames as $knownName) {
                foreach ($names as $personName) {
                    if ($this->surnameMatchesName($personName, $knownName)) {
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

    public function surnameStem(string $name): ?string
    {
        $normalized = $this->normalizedName($name);
        $suffixes = ['ji', 'is', 'us', 'as', 'es', 'os', 'a', 'e', 'i', 's', 'š'];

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

    public function surnameMatchesName(string $personName, string $knownName): bool
    {
        $person = $this->surnameStem($personName);
        $known = $this->surnameStem($knownName);

        return $person !== null && $known !== null && $person === $known;
    }
}
