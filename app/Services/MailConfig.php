<?php

namespace App\Services;

use Illuminate\Support\Facades\Mail;

/** SMTP settings are managed in the admin panel and override .env when present. */
class MailConfig
{
    public static function apply(): void
    {
        if (! setting('mail.host')) {
            return;
        }
        config([
            'mail.default' => 'smtp',
            'mail.mailers.smtp.host' => setting('mail.host'),
            'mail.mailers.smtp.port' => (int) setting('mail.port', 587),
            'mail.mailers.smtp.username' => setting('mail.username'),
            'mail.mailers.smtp.password' => setting('mail.password'),
            'mail.mailers.smtp.scheme' => setting('mail.encryption') === 'ssl' ? 'smtps' : 'smtp',
            'mail.mailers.smtp.timeout' => 15,
            'mail.from.address' => setting('mail.from_address', setting('mail.username')),
            'mail.from.name' => setting('mail.from_name', site_name()),
        ]);
        Mail::purge('smtp');
    }
}
