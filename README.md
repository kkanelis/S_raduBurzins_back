# Radu Burziņš: Backend

Laravel 12 API, autentifikācija, datubāze, privāto failu piegāde un Reverb notikumi.

## Prasības

- PHP 8.2 vai jaunāks ar Laravel vajadzīgajiem paplašinājumiem, tostarp `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `curl`, `xml` un `ctype`.
- Composer 2.
- MySQL vai MariaDB un piekļuve datubāzes izveidei.
- Git, lai iegūtu projekta kodu.

Node.js šim API nav vajadzīgs; frontend atkarības un palaišana aprakstītas [frontend README](../raduBurzins_front/README.md).

## Instalēšana

1. Atver backend mapi:

   ```powershell
   cd raduBurzins_back
   ```

2. Izveido lokālo vides failu:

   ```powershell
   Copy-Item .env.example .env
   ```

   Bash vai macOS/Linux vidē izmanto `cp .env.example .env`.

3. Izveido datubāzi, piemēram, MySQL konsolē:

   ```sql
   CREATE DATABASE raduburzins CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```

4. Pārbaudi `.env` DB iestatījumus (`DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`) un `APP_URL`. Pēc noklusējuma API adrese ir `http://127.0.0.1:8000`.

5. Instalē atkarības un sagatavo lietotni:

   ```powershell
   composer install
   php artisan key:generate
   php artisan migrate
   php artisan storage:link
   ```

   `storage:link` nodrošina publisko failu, piemēram, profila avatāru, piegādi. Albumu un čata attēli glabājas privāti.

6. Pēc izvēles ielādē lokālos demonstrācijas datus:

   ```powershell
   php artisan db:seed
   ```

   `php artisan db:seed` demonstrācijas lietotāju, notikumu un pērļu datus
   automātiski palaiž tikai `local` un `testing` vidē. Production vidē šie
   seederi netiek izsaukti; `NamedaySeeder` un `SurnamedaySeeder` vienmēr ir
   droši palaižami.

   `ProfileDemoSeeder` izveido 20 demonstrācijas lietotājus ar atsevišķām e-pasta adresēm `demo01@raduburzins.lv` līdz `demo20@raduburzins.lv`. To paroles ir lokāla demo datu formātā `Demo01!` līdz `Demo20!`. Šis seederis paredzēts testēšanai un demonstrācijām; to neveikt publicēšanas vidē ar reāliem lietotājiem.

## Palaišana

Katru procesu palaid atsevišķā terminālī, atrodoties `raduBurzins_back` mapē.

Laravel API:

```powershell
php artisan serve --host=127.0.0.1 --port=8000
```

Reverb WebSocket serveris:

```powershell
php artisan reverb:start --host=127.0.0.1 --port=8080
```

Čata ziņojumu notikumi tiek sūtīti sinhroni, tāpēc Reverb darbībai atsevišķs queue worker nav vajadzīgs. Ja projektā vēlāk tiek izmantoti rindā sūtīti darbi, palaid arī `php artisan queue:work`.

## Vides mainīgie un Reverb

`.env.example` satur lokālu konfigurācijas paraugu. Aizstāj DB pieslēguma parametrus ar savējiem. `APP_KEY` ģenerē ar `php artisan key:generate`.

Reverb lokālajā konfigurācijā backend un frontend jāizmanto viena un tā pati `REVERB_APP_KEY`; `REVERB_APP_ID` un `REVERB_APP_SECRET` jābūt saskaņotiem backend pusē. `.env.example` vērtības ir paredzētas tikai lokālai izstrādei, ne produkcijai.

Frontend pieslēdzas WebSocket serverim tieši, bet API pieprasījumus lokālajā izstrādē Vite pārsūta uz Laravel. Skatīt [frontend konfigurāciju](../raduBurzins_front/README.md#vides-mainigie-un-api-proxy).

## cPanel izvietošana

Repozitorija `.cpanel.yml` izvieto Laravel kodu `/home2/raduburz/laravel`, saglabājot servera `.env`, `vendor` un `storage` mapes, un pēc tam palaiž `composer install`. Pirms pirmās izvietošanas izveido produkcijas `.env` ar pareizu `APP_KEY`, datubāzes pieslēgumu un produkcijas URL; `.env` netiek kopēts no Git.

cPanel API apakšdomēna `api.raduburzins.lv` document root iestati uz `/home2/raduburz/laravel/public`, nevis uz pašu Laravel projekta sakni. Pēc pirmās izvietošanas pārbaudi `storage` un `bootstrap/cache` rakstīšanas atļaujas, izveido `storage:link`, ja vajadzīga publisko failu piegāde, un datubāzes migrācijas palaid atsevišķi ar `php artisan migrate --force`. Deploy automātiski nepalaiž migrācijas un neiedarbina ilgstoši darbojošos Reverb procesu.

### SMTP e-pasta apstiprināšana

Lietotāja reģistrācija nosūta Laravel e-pasta apstiprinājuma ziņojumu no `mail@raduburzins.lv`. cPanel `Email Accounts` sadaļā atver `Connect Devices` un izmanto tur norādīto SMTP serveri, portu un šifrēšanu; servera adrese var atšķirties no `mail.raduburzins.lv`. Produkcijas backend `.env` iestati:

```dotenv
APP_URL=https://api.raduburzins.lv
FRONTEND_URL=https://raduburzins.lv
MAIL_MAILER=smtp
MAIL_HOST=<SMTP serveris no cPanel Connect Devices>
MAIL_PORT=465
MAIL_SCHEME=smtps
MAIL_USERNAME=mail@raduburzins.lv
MAIL_PASSWORD=<šīs e-pasta pastkastes parole>
MAIL_FROM_ADDRESS=mail@raduburzins.lv
MAIL_FROM_NAME="Radu Burziņš"
FEEDBACK_TO_EMAIL=mail@raduburzins.lv
```

Ja cPanel norāda portu `587` un STARTTLS, iestati `MAIL_PORT=587` un `MAIL_SCHEME=smtp`. `.env` failā ievadi īsto pastkastes paroli; nekad neievieto to repozitorijā vai frontend konfigurācijā. Pēc izmaiņām palaid `php artisan config:clear` (vai atjauno konfigurācijas kešu ar `php artisan config:cache`). Pārbaudi reģistrāciju ar reālu e-pasta adresi un apstiprinājuma saiti. Nepārbaudīts e-pasts nevar pieslēgties; pēc apstiprināšanas kontam joprojām vajadzīgs administratora apstiprinājums.

Sākumlapas atsauksmju un ideju forma ziņas sūta uz `FEEDBACK_TO_EMAIL`; ja mainīgais nav iestatīts, izmanto `mail@raduburzins.lv`. Forma pieejama apstiprinātiem lietotājiem, un ziņai var tieši atbildēt uz tās autora e-pastu.

### Web Push paziņojumi

Push paziņojumiem backend `.env` iestati `VAPID_PUBLIC_KEY` un `VAPID_PRIVATE_KEY`, izmantojot `php artisan webpush:vapid` ģenerētās atslēgas. Atslēgas saglabā nemainītas un privāto atslēgu nekad neievieto Git vai frontend konfigurācijā. `VAPID_SUBJECT` vari iestatīt uz `https://raduburzins.lv` (vai derīgu `mailto:` adresi); konfigurācijas noklusējums ir `https://raduburzins.lv`. Tas ir īpaši nepieciešams Safari/iOS.

Frontend būvēšanas laikā `VITE_VAPID_PUBLIC_KEY` jābūt tieši tai pašai publiskajai atslēgai, kas backend `VAPID_PUBLIC_KEY`. Frontend production API adrese pēc noklusējuma ir `https://api.raduburzins.lv`; API CORS atļauj `https://raduburzins.lv` un `https://www.raduburzins.lv`.

Pēc koda izvietošanas palaid `php artisan migrate --force`, lai izveidotu push abonementu tabulu, un `php artisan config:clear` (vai atjauno config cache). Administrators var sūtīt paziņojumus Filament sadaļā **Ģimene → Push paziņojumi**. Ziņojumu izsūtīšana notiek sinhroni; atsevišķs queue worker push sūtīšanai nav vajadzīgs. Push pakalpojuma `201 Created` nozīmē, ka pieprasījums pieņemts, nevis garantētu paziņojuma attēlošanu lietotāja ierīcē.

## Pārbaudes un noderīgas komandas

```powershell
php artisan test
php artisan route:list
php artisan config:clear
```

`php artisan migrate:fresh --seed` izdzēš visas tabulas un datus; lieto tikai lokālā vai testa datubāzē.
