<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class ProfileDemoSeeder extends Seeder
{
    public function run(): void
    {
        $profiles = [
            ['Jānis Pēteris', 'Grundmanis', '2000-11-28', 'Pusnakts', 'draftsman', 'Rīga', 'Koka amatniecība un ģimenes vēsture'],
            ['Līga', 'Bērziņa', '1994-02-17', 'Daba', 'liga.liepa', 'Ogre', 'Dārzs, foto un pārgājieni'],
            ['Kristīne', 'Ozola', '1988-06-24', 'Elegants', 'krisoz', 'Jūrmala', 'Māksla un ceļojumi'],
            ['Pēteris', 'Kalniņš', '1991-09-29', 'Ziedi', 'petermus', 'Valmiera', 'Mūzika un riteņbraukšana'],
            ['Anna', 'Liepa', '1997-04-12', 'Okeāns', 'annaliepa', 'Liepāja', 'Peldēšana un grāmatas'],
            ['Māris', 'Bērziņš', '1985-03-08', 'Radu Burziņš', 'marisrb', 'Cēsis', 'Medības un makšķerēšana'],
            ['Ieva', 'Saulīte', '1999-08-19', 'Pusnakts', 'ieva.s', 'Sigulda', 'Teātris un dejas'],
            ['Andris', 'Celms', '1982-12-03', 'Daba', 'andris.c', 'Ventspils', 'Burāšana un kokapstrāde'],
            ['Inese', 'Vītola', '1990-10-22', 'Elegants', 'inesev', 'Aizpute', 'Šūšana un suņu audzēšana'],
            ['Roberts', 'Jēkabsons', '1996-01-10', 'Ziedi', 'robijs', 'Jelgava', 'Sporta zāle un futbols'],
            ['Sandra', 'Līce', '1987-07-05', 'Okeāns', 'sandra.l', 'Talsi', 'Jogging un virtuve'],
            ['Emīls', 'Dūmiņš', '2002-05-14', 'Radu Burziņš', 'emilsd', 'Bauska', 'Datori un elektronika'],
            ['Laura', 'Krūmiņa', '1993-11-21', 'Pusnakts', 'laurak', 'Daugavpils', 'Filmas un ceļojumi'],
            ['Kārlis', 'Sproģis', '1989-04-26', 'Daba', 'karliss', 'Madona', 'Mežs, foto un kalni'],
            ['Elīna', 'Roze', '1998-09-16', 'Elegants', 'elina.r', 'Auce', 'Dejas un koncerti'],
            ['Dāvis', 'Lazdiņš', '2001-12-28', 'Ziedi', 'davisl', 'Salaspils', 'Velosports un modelisms'],
            ['Marta', 'Auniņa', '1986-06-07', 'Okeāns', 'martaa', 'Ventspils', 'Dizains un jūra'],
            ['Juris', 'Priedītis', '1992-02-02', 'Radu Burziņš', 'jurisp', 'Jūrmala', 'Gatavošana un stāsti'],
            ['Zane', 'Eglīte', '1995-12-18', 'Daba', 'zanee', 'Limbaži', 'Mūzika un dārzkopība'],
            ['Toms', 'Silovs', '1984-08-11', 'Elegants', 'tomsi', 'Rēzekne', 'Vēsture un tūrisms'],
        ];

        $themeValues = [
            'Pusnakts' => ['midnight', '#2d232e', '#9e8fb2'],
            'Daba' => ['nature', '#dfe8dc', '#55755b'],
            'Elegants' => ['elegant', '#f1f0ea', '#534b52'],
            'Ziedi' => ['floral', '#f3e8e8', '#b87586'],
            'Okeāns' => ['ocean', '#dfecef', '#39798a'],
            'Radu Burziņš' => ['radu', '#2d232e', '#e0ddcf'],
        ];

        foreach ($profiles as $index => $profile) {
            [$firstNames, $lastName, $birthDate, $themeLabel, $nickname, $location, $hobbies] = $profile;
            [$theme, $background, $accent] = $themeValues[$themeLabel];
            $nameParts = explode(' ', $firstNames);
            $firstName = implode(' ', $nameParts);
            $email = 'demo' . str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT) . '@raduburzins.lv';

            User::updateOrCreate(
                ['email' => $email],
                [
                    'first_name' => $firstName,
                    'last_name' => $lastName,
                    'nickname' => $nickname,
                    'date_of_birth' => $birthDate,
                    'email_verified_at' => now(),
                    'password' => Hash::make('Demo' . str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT) . '!'),
                    'is_admin' => false,
                    'is_approved' => true,
                    'terms' => true,
                    'rules' => true,
                    'profile_description' => $this->descriptionFor($firstName, $lastName),
                    'location' => $location,
                    'location_visible' => true,
                    'hobbies' => $hobbies,
                    'extra_info' => $this->extraInfoFor($index),
                    'quote' => $this->quoteFor($index),
                    'profile_design' => [
                        'theme' => $theme,
                        'background' => $background,
                        'accent' => $accent,
                        'decorations' => ['minimal', 'stars', 'ornaments', 'none'][$index % 4],
                    ],
                ]
            );
        }
    }

    private function descriptionFor(string $firstName, string $lastName): string
    {
        return '';
    }

    private function extraInfoFor(int $index): string
    {
        $items = [
            'Ērtāk sazināties vakaros.',
            'Labprāt piedalās ģimenes pasākumos.',
            'Mīl atmiņas un ģimenes fotogrāfijas.',
            'Vienmēr gatavs palīdzēt.',
            'Daudz laika pavada dabā.',
        ];
        return $items[$index % count($items)];
    }

    private function quoteFor(int $index): string
    {
        $quotes = [
            'Ģimene ir vieta, kur vienmēr esi gaidīts.',
            'Mazie brīži veido lielākās atmiņas.',
            'Mīlestība sākas ar uzmanību.',
            'Kopā ir siltāk.',
            'Katru dienu vērts atcerēties kaut ko labu.',
        ];
        return $quotes[$index % count($quotes)];
    }
}
