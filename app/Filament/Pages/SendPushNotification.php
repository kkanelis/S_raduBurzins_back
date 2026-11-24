<?php

namespace App\Filament\Pages;

use App\Models\User;
use App\Notifications\FamilyUpdate;
use App\Rules\ValidInternalNotificationPath;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Database\Eloquent\Collection;
use NotificationChannels\WebPush\WebPushChannel;

class SendPushNotification extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-bell-alert';

    protected static ?string $navigationLabel = 'Push paziņojumi';

    protected static ?string $navigationGroup = 'Ģimene';

    protected static ?int $navigationSort = 5;

    protected static ?string $title = 'Sūtīt push paziņojumu';

    protected static string $view = 'filament.pages.send-push-notification';

    public ?array $data = [];

    public function mount(): void
    {
        $this->form->fill([
            'recipient' => 'all',
            'title' => '',
            'body' => '',
            'url' => '/',
        ]);
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Select::make('recipient')
                    ->label('Saņēmēji')
                    ->options(fn (): array => [
                        'all' => 'Visi lietotāji ar ieslēgtiem paziņojumiem',
                        ...$this->subscribedUsers()
                            ->mapWithKeys(fn (User $user): array => [
                                (string) $user->getKey() => $user->full_name
                                    . ($user->nickname ? " ({$user->nickname})" : ''),
                            ])
                            ->all(),
                    ])
                    ->required()
                    ->native(false),
                TextInput::make('title')
                    ->label('Virsraksts')
                    ->required()
                    ->maxLength(120),
                Textarea::make('body')
                    ->label('Ziņojums')
                    ->required()
                    ->maxLength(500)
                    ->rows(4),
                TextInput::make('url')
                    ->label('Atvēršanas ceļš')
                    ->helperText('Vietnes iekšējais ceļš, piemēram, /calendar.')
                    ->required()
                    ->maxLength(2048)
                    ->rule(new ValidInternalNotificationPath),
            ])
            ->statePath('data');
    }

    public function send(): void
    {
        $data = $this->form->getState();

        $users = $data['recipient'] === 'all'
            ? $this->subscribedUsers()
            : $this->subscribedUsers()
                ->where('id', (int) $data['recipient'])
                ->values();

        if ($users->isEmpty()) {
            Notification::make()
                ->title('Nav neviena aktīva abonementa')
                ->body('Izvēlētajam saņēmējam nav reģistrēta ierīce push paziņojumiem.')
                ->warning()
                ->send();

            return;
        }

        $notification = new FamilyUpdate(
            $data['title'],
            $data['body'],
            $data['url'],
        );

        $sent = 0;
        $failed = 0;

        foreach ($users as $user) {
            $reports = app(WebPushChannel::class)->send($user, $notification);

            foreach ($reports as $report) {
                $report->isSuccess() ? $sent++ : $failed++;
            }
        }

        if ($sent === 0) {
            Notification::make()
                ->title('Paziņojumu neizdevās nosūtīt')
                ->body('Push pakalpojums nevienam abonementam neapstiprināja piegādi.')
                ->danger()
                ->send();

            return;
        }

        $message = "Push pakalpojums pieņēma {$sent} paziņojumu(-us).";
        if ($failed > 0) {
            $message .= " Neizdevās nosūtīt {$failed}.";
        }

        Notification::make()
            ->title('Paziņojums nosūtīts')
            ->body($message)
            ->success()
            ->send();

        $this->form->fill([
            'recipient' => $data['recipient'],
            'title' => '',
            'body' => '',
            'url' => '/',
        ]);
    }

    /**
     * @return Collection<int, User>
     */
    private function subscribedUsers(): Collection
    {
        return User::query()
            ->where('is_approved', true)
            ->whereNotNull('email_verified_at')
            ->whereHas('pushSubscriptions')
            ->orderBy('first_name')
            ->orderBy('last_name')
            ->get();
    }
}
