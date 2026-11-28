<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;

/** Password reset email for the admin panel. */
class AdminResetPassword extends ResetPassword
{
    public function toMail($notifiable): MailMessage
    {
        $url = route('password.reset', ['token' => $this->token, 'email' => $notifiable->getEmailForPasswordReset()]);
        $minutes = config('auth.passwords.'.config('auth.defaults.passwords').'.expire');

        return (new MailMessage)
            ->subject(__('Reset your password · :site', ['site' => setting('site_name', 'Kazinst')]))
            ->greeting(__('Hello, :name', ['name' => explode(' ', (string) $notifiable->name)[0]]))
            ->line(__('You asked to reset the password for the :site admin panel.', ['site' => setting('site_name', 'Kazinst')]))
            ->action(__('Choose a new password'), $url)
            ->line(__('The link expires in :count minutes.', ['count' => $minutes]))
            ->line(__('If you did not ask for this, ignore this email; your password stays the same.'))
            ->salutation(__('Regards,')."\n".setting('site_name', 'Kazinst'));
    }
}
