<?php

namespace App\Admin;

/** key => [label, type, help] */
class SettingsSchema
{
    public static function all(): array
    {
        return [
            'general' => ['label' => 'General', 'fields' => [
                'site.name' => ['Foundation name', 'text'], 'site.name_hi' => ['Name in Hindi', 'text'], 'site.tagline' => ['Tagline', 'text'],
                'brand.logo' => ['Logo', 'image'], 'brand.favicon' => ['Favicon', 'image'],
                'contact.email' => ['Email', 'email'], 'contact.phone' => ['Phone', 'text'], 'contact.whatsapp' => ['WhatsApp number', 'text'],
                'contact.address' => ['Address', 'textarea'], 'contact.map_url' => ['Google Maps link', 'url'],
                'social.facebook' => ['Facebook', 'url'], 'social.instagram' => ['Instagram', 'url'], 'social.youtube' => ['YouTube', 'url'], 'social.x' => ['X (Twitter)', 'url'],
                'app.android_url' => ['Play Store URL', 'url'], 'app.ios_url' => ['App Store URL', 'url'],
                'footer.about' => ['Footer about text', 'textarea'],
                'footer.heading_1' => ['Footer column 1 heading', 'text', 'Links are managed under Menus & Footer'],
                'footer.heading_2' => ['Footer column 2 heading', 'text'], 'footer.heading_3' => ['Footer column 3 heading', 'text'],
            ]],
            'appearance' => ['label' => 'Appearance', 'fields' => [
                'theme.primary' => ['Primary (Bhagwa)', 'color'], 'theme.maroon' => ['Maroon', 'color'], 'theme.gold' => ['Gold', 'color'], 'theme.ivory' => ['Background', 'color'],
                'sound.enabled' => ['Temple bell sound on the website', 'checkbox', 'Rings when the site is opened or reloaded, after a successful booking, payment or form, for new notifications, and on a tap'],
                'sound.bell' => ['Bell sound file', 'audio', 'MP3, WAV or OGG up to 2 MB. Leave empty to use the built-in bell.'],
            ]],
            'payments' => ['label' => 'Razorpay', 'fields' => [
                'razorpay.mode' => ['Mode', 'select:test=Test,live=Live'],
                'razorpay.test_key_id' => ['Test key ID', 'text'], 'razorpay.test_key_secret' => ['Test key secret', 'secret'],
                'razorpay.live_key_id' => ['Live key ID', 'text'], 'razorpay.live_key_secret' => ['Live key secret', 'secret'],
                'razorpay.webhook_secret' => ['Webhook secret', 'secret', 'Webhook URL: '.url('webhooks/razorpay').' | Events: payment.captured, payment.failed, order.paid, refund.created, refund.processed, refund.failed'],
            ]],
            'services' => ['label' => 'Protocol & Darshan', 'fields' => [
                'protocol.charge_enabled' => ['Collect a charge for Kumbh protocol assistance', 'checkbox', 'When off, the website shows no amount and no payment step'],
                'protocol.fee' => ['Protocol charge per person (₹)', 'number'],
                'darshan.live_url' => ['Daily Darshan: YouTube live video link', 'youtube', 'Paste a video or live link such as https://www.youtube.com/live/XXXXXXXXXXX. Leave empty when nothing is live.'],
                'darshan.live_title' => ['Live darshan title', 'text'],
            ]],
            'translation' => ['label' => 'Languages', 'fields' => [
                'translation.google_key' => ['Google Cloud Translation API key', 'secret', 'New content typed in admin is translated automatically between English and Hindi. Without a key, type the translations under Website > Translations.'],
            ]],
            'tax' => ['label' => 'Receipts & Tax', 'fields' => [
                'receipt.prefix' => ['Receipt number prefix', 'text'], 'receipt.footer' => ['Receipt footer text', 'textarea'],
                'receipt.registration' => ['Registration details printed on receipts', 'textarea', 'Trust / society / Section 8 registration and PAN, if any'],
                'gst.enabled' => ['Charge GST on puja and chadhava bookings', 'checkbox', 'Only if GST registered. Ask your CA whether your seva is exempt as a religious ceremony.'],
                'gst.rate' => ['GST rate (%)', 'number'],
                'gst.number' => ['GSTIN', 'text', 'GST is not charged while this is empty'],
                'tax.80g_enabled' => ['Foundation holds a valid approval under section 133 (earlier 80G)', 'checkbox', 'Keep off until the approval is actually granted'],
                'tax.80g_text' => ['80G details to print on donation receipts', 'textarea'],
            ]],
            'mail' => ['label' => 'Email (SMTP)', 'fields' => [
                'mail.host' => ['SMTP host', 'text'], 'mail.port' => ['Port', 'number'], 'mail.encryption' => ['Encryption', 'select:tls=TLS (587),ssl=SSL (465)'],
                'mail.username' => ['Username', 'text'], 'mail.password' => ['Password', 'secret'],
                'mail.from_address' => ['From address', 'email'], 'mail.from_name' => ['From name', 'text'], 'mail.admin_address' => ['Send admin alerts to', 'email'],
            ]],
            'messaging' => ['label' => 'SMS & WhatsApp', 'fields' => [
                'sms.auth_key' => ['MSG91 auth key', 'secret'], 'sms.otp_template_id' => ['OTP DLT / flow template ID', 'text'],
                'whatsapp.phone_id' => ['WhatsApp Cloud API phone number ID', 'text'], 'whatsapp.token' => ['WhatsApp access token', 'secret'], 'whatsapp.language' => ['Template language code', 'text'],
                'whatsapp.otp_template' => ['WhatsApp login OTP template name', 'text', 'An approved "Authentication" template with a copy-code button'],
                'fcm.project_id' => ['FCM project ID (mobile app phase)', 'text'], 'fcm.service_account' => ['FCM service account JSON (mobile app phase)', 'secret'],
            ]],
            'seo' => ['label' => 'SEO & Analytics', 'fields' => [
                'seo.title' => ['Default title', 'text'], 'seo.description' => ['Default description', 'textarea'], 'seo.og_image' => ['Default share image', 'image'],
                'seo.robots_extra' => ['Extra robots.txt lines', 'textarea'], 'seo.noindex_site' => ['Hide whole site from search engines', 'checkbox'],
                'analytics.ga_id' => ['Google Analytics 4 ID (G-XXXX)', 'text', 'Loaded only after the visitor accepts the cookie notice'],
                'seo.google_verification' => ['Google site verification code', 'text'],
            ]],
            'system' => ['label' => 'System & Security', 'fields' => [
                'system.maintenance' => ['Maintenance mode (public website)', 'checkbox'], 'system.maintenance_message' => ['Maintenance message', 'textarea'],
                'security.admin_2fa' => ['Require email OTP for every admin login', 'checkbox', 'Turn on only after the SMTP test succeeds'],
                'security.admin_ips' => ['Allowed admin IPs (comma separated, blank = any)', 'textarea', 'Your IP now: '.request()->ip()],
                'kumbh.hero_title' => ['Kumbh hero title', 'text'], 'kumbh.hero_subtitle' => ['Kumbh hero subtitle', 'textarea'], 'kumbh.hero_image' => ['Kumbh hero image', 'image'],
                'kumbh.intro' => ['Kumbh introduction', 'textarea'], 'kumbh.significance' => ['Religious significance', 'textarea'],
                'kumbh.sangam' => ['Haridwar & Har Ki Pauri', 'textarea'], 'kumbh.travel' => ['Travel information', 'textarea'],
                'kumbh.accommodation' => ['Accommodation information', 'textarea'], 'kumbh.safety' => ['Safety advisory', 'textarea'],
                'kumbh.protocol' => ['Visitor protocol and guidelines', 'textarea'],
                'kumbh.protocol_services' => ['Protocol assistance: what we help with', 'textarea', 'One item per line'],
                'kumbh.protocol_excludes' => ['Protocol assistance: what we do not provide', 'textarea', 'One item per line'],
            ]],
        ];
    }
}
