<?php

namespace App\Notifications;

use App\Models\ContactPerson;
use App\Services\PasswordResetTokens;
use App\Services\PublicContent;
use App\Support\MailGuard;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\HtmlString;

/** Email tautan atur ulang kata sandi, dengan tampilan dan bahasa yang sama seperti email ASIC lainnya. */
class PasswordResetLink extends Notification
{
    use Queueable;

    public function __construct(public readonly string $token) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return MailGuard::allows($notifiable->email ?? null) ? ['mail'] : [];
    }

    public function url(object $notifiable): string
    {
        return route('password.reset', ['token' => $this->token, 'email' => $notifiable->email]);
    }

    public function toMail(object $notifiable): MailMessage
    {
        $event = config('asic.event_short_name', '4th ASIC 2027');
        $name = trim((string) ($notifiable->participant?->full_name ?? ''));
        $mail = (new MailMessage)
            ->subject(__('asic-notifications.password_reset.subject', ['event' => $event]))
            ->greeting($name !== '' ? __('asic-notifications.mail.greeting', ['name' => $name]) : __('asic-notifications.mail.greeting_plain'))
            ->line(__('asic-notifications.password_reset.intro', ['event' => $event, 'email' => $notifiable->email]))
            ->action(__('asic-notifications.password_reset.button'), $this->url($notifiable))
            ->line(__('asic-notifications.password_reset.expiry', ['minutes' => PasswordResetTokens::MINUTES]))
            ->line(__('asic-notifications.password_reset.not_you'));

        $content = app(PublicContent::class);
        $people = $content->contacts($content->activeEvent())->filter(fn (ContactPerson $c) => filled($c->whatsapp));
        if ($people->isNotEmpty()) {
            $mail->line(new HtmlString(e(__('asic-notifications.welcome.contact')).'<br>'.$people->map(fn (ContactPerson $c) => '<a href="'.e($c->whatsappUrl()).'">'.e($c->nama).'</a> ('.e($c->whatsapp).')')->implode('<br>')));
        }

        return $mail->salutation(__('asic-notifications.mail.salutation', ['event' => $event]));
    }
}
