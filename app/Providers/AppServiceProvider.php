<?php

namespace App\Providers;

use App\Models\User;
use App\Observers\UserObserver;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        User::observe(UserObserver::class);

        VerifyEmail::toMailUsing(function (User $user, string $verificationUrl): MailMessage {
            $viewData = [
                'userName' => $user->first_name ?: 'draugs',
                'verificationUrl' => $verificationUrl,
                'expirationMinutes' => config('auth.verification.expire', 60),
            ];

            return (new MailMessage)
                ->subject('Apstiprini savu e-pasta adresi | Radu Burziņš')
                ->view('emails.verify-email', $viewData)
                ->text('emails.verify-email-text', $viewData);
        });

        ResetPassword::createUrlUsing(function (User $user, string $token): string {
            $query = http_build_query(['token' => $token, 'email' => $user->email]);
            return rtrim((string) config('app.frontend_url'), '/').'/reset-password?'.$query;
        });

        ResetPassword::toMailUsing(function (User $user, string $token): MailMessage {
            $resetUrl = rtrim((string) config('app.frontend_url'), '/').'/reset-password?'.http_build_query([
                'token' => $token,
                'email' => $user->email,
            ]);
            $viewData = [
                'userName' => $user->first_name ?: 'draugs',
                'resetUrl' => $resetUrl,
                'expirationMinutes' => config('auth.passwords.users.expire', 60),
            ];

            return (new MailMessage)
                ->subject('Atjauno savu paroli | Radu Burziņš')
                ->view('emails.reset-password', $viewData)
                ->text('emails.reset-password-text', $viewData);
        });
    }
}
