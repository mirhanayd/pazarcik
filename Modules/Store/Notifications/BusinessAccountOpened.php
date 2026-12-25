<?php

declare(strict_types=1);

namespace Modules\Store\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Modules\User\App\Models\User;

class BusinessAccountOpened extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly string $business)
    {
        $this->afterCommit();
    }

    public function via(): array
    {
        return ['mail'];
    }

    public function toMail(User $owner): MailMessage
    {
        return (new MailMessage)
            ->subject(__('store::messages.mail_account_subject'))
            ->line(__('store::messages.mail_account_intro', ['business' => $this->business, 'site' => config('app.name')]))
            ->action(__('store::messages.mail_account_action'), $owner->passwordSetupUrl())
            ->line(__('store::messages.mail_account_expiry', ['count' => config('auth.passwords.users.expire')]));
    }
}
