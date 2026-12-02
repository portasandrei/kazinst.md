<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;

/** "Set your password" email for a new (or existing) admin user, sent from Admin → Users. */
class AdminInvite extends ResetPassword
{
    public function toMail($notifiable): MailMessage
    {
        $site = setting('site_name', 'Kazinst');
        $url = route('password.invite', ['token' => $this->token, 'email' => $notifiable->getEmailForPasswordReset()]);
        $days = intdiv((int) config('auth.passwords.invites.expire'), 60 * 24);

        return (new MailMessage)
            ->subject(__('Set your password · :site', ['site' => $site]))
            ->greeting(__('Hello, :name', ['name' => explode(' ', (string) $notifiable->name)[0]]))
            ->line(__('An account was created for you in the :site admin panel (:role).', ['site' => $site, 'role' => $notifiable->role->label()]))
            ->line(__('Your sign-in email: :email', ['email' => $notifiable->email]))
            ->action(__('Set my password'), $url)
            ->line(trans_choice('The link expires in :count day.|The link expires in :count days.', $days))
            ->line(__('After that, ask an administrator for a new link, or use "Forgot password?" on the sign-in page.'))
            ->salutation(__('Regards,')."\n".$site);
    }
}
