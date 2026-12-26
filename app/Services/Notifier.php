<?php

namespace App\Services;

use App\Jobs\SendMessage;
use App\Models\NotificationTemplate;
use App\Models\User;
use App\Notifications\UserAlert;

/** Renders an admin editable template and dispatches it on every enabled channel. */
class Notifier
{
    public function send(string $key, array $data, ?string $email = null, ?string $mobile = null, ?User $user = null, ?string $url = null, ?int $receiptId = null): void
    {
        $template = NotificationTemplate::where('key', $key)->first();
        if (! $template) {
            return;
        }

        $data += ['site' => site_name()];
        $render = fn (?string $text) => preg_replace_callback('/\{(\w+)\}/', fn ($m) => (string) ($data[$m[1]] ?? ''), (string) $text);
        $subject = $render($template->subject ?: $template->name);

        $user?->notify(new UserAlert($subject, $render($template->sms_body ?: $template->email_body), $url));

        // Devotee preferences. Payment, receipt and refund emails are always sent.
        $optional = ['welcome', 'booking_status', 'puja_scheduled', 'service_completed', 'video_uploaded', 'prasad_dispatched', 'event_reminder'];
        if ($user && in_array($key, $optional, true) && ! ($user->notification_prefs['email'] ?? true)) {
            $email = null;
        }
        if ($user && ! ($user->notification_prefs['sms'] ?? true)) {
            $mobile = null;
        }

        if ($template->email_enabled && $email) {
            SendMessage::dispatch('email', $email, $key, $subject, $render($template->email_body), $url, $receiptId)->afterCommit();
        }
        if ($template->sms_enabled && $mobile) {
            SendMessage::dispatch('sms', $mobile, $key, $subject, $render($template->sms_body), $url)->afterCommit();
        }
        if ($template->whatsapp_enabled && $mobile && $template->whatsapp_template) {
            SendMessage::dispatch('whatsapp', $mobile, $key, $subject, $render($template->sms_body), $url)->afterCommit();
        }
    }
}
