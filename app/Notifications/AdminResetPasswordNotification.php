<?php

namespace App\Notifications;

use Filament\Facades\Filament;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;

class AdminResetPasswordNotification extends ResetPassword
{
    protected function resetUrl($notifiable): string
    {
        $panel = Filament::getPanel('admin');

        if (method_exists($panel, 'getResetPasswordUrl')) {
            return $panel->getResetPasswordUrl($notifiable, [
                'token' => $this->token,
                'email' => $notifiable->getEmailForPasswordReset(),
            ]);
        }

        return route('filament.admin.auth.password-reset.reset', [
            'token' => $this->token,
            'email' => $notifiable->getEmailForPasswordReset(),
        ]);
    }

    public function toMail($notifiable): MailMessage
    {
        $url = $this->resetUrl($notifiable);
        $expire = config('auth.passwords.admins.expire', 60);

        return (new MailMessage())
            ->subject('Reset Admin Password — ' . config('app.name'))
            ->greeting('Hello ' . ($notifiable->name ?? 'Admin') . ',')
            ->line('You are receiving this email because a password reset was requested for your admin account.')
            ->action('Reset Password', $url)
            ->line("This password reset link will expire in {$expire} minutes.")
            ->line('If you did not request a password reset, no further action is required.');
    }
}