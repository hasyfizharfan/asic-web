<?php

namespace App\Notifications;

use App\Models\ContactPerson;
use App\Services\EmailVerifier;
use App\Services\PublicContent;
use App\Support\MailGuard;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\HtmlString;

/**
 * Email konfirmasi pendaftaran akun peserta. Bila akun belum terverifikasi, berisi kode 6 angka
 * (App\Services\EmailVerifier) dan tombol verifikasi cadangan (tautan 48 jam); bila sudah, tombol masuk portal.
 * Dikirim langsung (notifyNow) agar peserta tidak menunggu antrean.
 */
class WelcomeParticipant extends Notification
{
    use Queueable;

    public const LINK_HOURS = 48;

    public function __construct(public readonly ?string $code = null) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return MailGuard::allows($notifiable->email ?? null) ? ['mail'] : [];
    }

    public static function verificationUrl(object $notifiable): string
    {
        return URL::temporarySignedRoute('verification.verify', now()->addHours(self::LINK_HOURS), [
            'id' => $notifiable->getKey(), 'hash' => sha1(strtolower((string) $notifiable->email)),
        ]);
    }

    public function toMail(object $notifiable): MailMessage
    {
        $event = config('asic.event_short_name', '4th ASIC 2027');
        $name = trim((string) ($notifiable->participant?->full_name ?? ''));
        $verify = $notifiable->email_verified_at === null;

        $mail = (new MailMessage)
            ->subject(__($verify ? 'asic-notifications.welcome.subject_verify' : 'asic-notifications.welcome.subject', ['event' => $event]))
            ->greeting($name !== '' ? __('asic-notifications.mail.greeting', ['name' => $name]) : __('asic-notifications.mail.greeting_plain'))
            ->line(__($verify ? 'asic-notifications.welcome.created_verify' : 'asic-notifications.welcome.created', ['event' => $event, 'email' => $notifiable->email]));

        if ($verify && $this->code !== null) {
            $mail->line(new HtmlString('<span style="display:block;background:#E2ECE5;color:#0A4527;padding:18px 12px;text-align:center;font-size:34px;font-weight:bold;letter-spacing:10px;">'.e($this->code).'</span>'))
                ->line(__('asic-notifications.welcome.code_expiry', ['minutes' => EmailVerifier::CODE_MINUTES]));
        }
        if ($verify) {
            $mail->action(__('asic-notifications.welcome.verify_button'), self::verificationUrl($notifiable))
                ->line(__('asic-notifications.welcome.verify_expiry', ['hours' => self::LINK_HOURS]))
                ->line(__($notifiable->participant?->pending_registration ? 'asic-notifications.welcome.next_seminar' : 'asic-notifications.welcome.next'));
        } else {
            $mail->line(__('asic-notifications.welcome.next'))
                ->action(__('asic-notifications.welcome.button'), route('auth.participant.login'));
        }

        $people = app(PublicContent::class)->contacts(app(PublicContent::class)->activeEvent())->filter(fn (ContactPerson $c) => filled($c->whatsapp));
        if ($people->isNotEmpty()) {
            $mail->line(new HtmlString(e(__('asic-notifications.welcome.contact')).'<br>'.$people->map(fn (ContactPerson $c) => '<a href="'.e($c->whatsappUrl()).'">'.e($c->nama).'</a> ('.e($c->whatsapp).')')->implode('<br>')));
        }

        return $mail->line(__('asic-notifications.welcome.not_you'))
            ->salutation(__('asic-notifications.mail.salutation', ['event' => $event]));
    }
}
