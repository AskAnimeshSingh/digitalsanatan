<?php

namespace Database\Seeders;

use App\Models as M;
use App\Models\Banner;
use App\Support\Settings;
use Illuminate\Database\Seeder;

class ContentSeeder extends Seeder
{
    /** Attribution required by the licences of the bundled photos. */
    private function imageCredits(): void
    {
        $rows = json_decode(file_get_contents(database_path('seeders/photo-credits.json')), true);
        $list = collect($rows)->map(fn ($r) => '<li><a href="'.e($r['url']).'" rel="noopener" target="_blank">'.e($r['label']).'</a>, by '.e($r['author']).' ('.e($r['license']).')</li>')->implode('');
        $body = '<p>Photographs from Wikimedia Commons, cropped and resized. Cropped versions remain under the same licence.</p><ul>'.$list.'</ul>';
        $page = M\Page::firstOrCreate(['slug' => 'image-credits'], ['title' => 'Image Credits', 'status' => 'published', 'body' => $body]);
        if ($page->updated_at->equalTo($page->created_at) && $page->body !== $body) {
            $page->timestamps = false;
            $page->update(['body' => $body]);
        }
        if (! M\MenuItem::where('url', '/image-credits')->exists()) {
            M\MenuItem::create(['location' => 'footer_3', 'label' => 'Image Credits', 'url' => '/image-credits', 'sort_order' => 90]);
        }
    }

    /** Starter artwork, added once so banners deleted in admin stay deleted. */
    private function banners(): void
    {
        $settings = app(Settings::class);
        foreach (['protocol.charge_enabled' => '1', 'protocol.fee' => '2100'] as $key => $value) {
            if ($settings->get($key) === null) {
                $settings->set($key, $value);
            }
        }
        if ($settings->get('sound.enabled') === null) {
            $settings->set('sound.enabled', '1');
        }
        if ($settings->get('seed.banners') !== null) {
            return;
        }
        foreach ([
            // ['mandir', 'Puja, Chadhava and Seva in your name', 'Offer your sankalp at sacred temples and receive updates of your seva.', 'Book a Puja', '/pujas'],
            ['aarti', 'Ardh Kumbh 2027, Haridwar', 'Protocol assistance, registration and visitor guidance for the pilgrimage on the banks of the Ganga.', 'Explore the portal', '/ardh-kumbh-2027'],
            ['aarti', 'Annadan, Gau Seva and Temple Seva', 'Support dharmic service with your contribution.', 'Donate', '/donate'],
        ] as $order => [$art, $title, $subtitle, $label, $url]) {
            Banner::create(['title' => $title, 'subtitle' => $subtitle, 'image' => "images/photos/{$art}.webp", 'mobile_image' => "images/photos/{$art}-mobile.webp",
                'button_label' => $label, 'button_url' => $url, 'sort_order' => $order, 'is_active' => true]);
        }
        if (blank($settings->get('kumbh.hero_image'))) {
            $settings->set('kumbh.hero_image', 'images/photos/aarti.webp');
        }
        $settings->set('seed.banners', '1');
    }

    public function run(): void
    {
        $this->settings();
        $this->templates();
        $this->menus();
        $this->sections();
        $this->pages();
        $this->faqs();
        $this->banners();
        $this->imageCredits();
    }

    /**
     * Ardh Kumbh 2027 Haridwar defaults, also applied to existing installs by a migration.
     *
     * @return array<string, string>
     */
    public static function kumbhSettings(): array
    {
        return [
            'seo.title' => 'Sanatan Mandir Foundation | Ardh Kumbh 2027 Haridwar, Seva and Temple Darshan',
            'seo.description' => 'Plan your Ardh Kumbh 2027 Haridwar pilgrimage with protocol assistance, donate for seva and take daily darshan with Sanatan Mandir Foundation.',
            'kumbh.hero_title' => 'Ardh Kumbh 2027, Haridwar',
            'kumbh.hero_subtitle' => 'Protocol assistance, Ganga snan guidance, seva and registration for your pilgrimage to Har Ki Pauri.',
            'kumbh.intro' => 'Ardh Kumbh is the great gathering of devotees held six years after a Kumbh Mela. In 2027 saints, akharas and pilgrims come to Haridwar to bathe in Maa Ganga and take part in religious observances.',
            'kumbh.significance' => 'A holy dip in the Ganga during the Kumbh period is held in Sanatan tradition to purify the mind and grant spiritual merit. Brahma Kund at Har Ki Pauri is especially revered.',
            'kumbh.sangam' => 'Haridwar, in Uttarakhand, is where Maa Ganga leaves the hills for the plains. Har Ki Pauri is its best known bathing ghat, famous for the evening Ganga Aarti.',
            'kumbh.travel' => 'Haridwar Junction is well connected by rail and road. The nearest airport is Jolly Grant, Dehradun. Please check official advisories before travel, as routes and entry points are regulated on major bathing days.',
            'kumbh.accommodation' => 'Devotees may stay in hotels, dharamshalas, ashrams or officially managed tent areas. The foundation shares information and helps with enquiries; official accommodation is booked only through authorised providers.',
            'kumbh.safety' => 'Follow instructions of the Mela administration and police, bathe only at designated ghats and hold the safety chains, keep elderly members and children close, carry identity details and medicines, and avoid rumours.',
            'kumbh.protocol' => "Respect the order of the akharas during Amrit Snan.\nBathe only at designated ghats and keep the river clean: no soap, plastic or waste.\nDress modestly and maintain silence near saints' camps during worship.\nRegister your group and keep an agreed meeting point.",
            'kumbh.protocol_services' => "A named coordinator for your group before you travel\nArrival and meeting point guidance at Haridwar\nHelp planning your snan day, ghat route and timings\nGuidance for senior citizens and wheelchair users\nInformation on stay, transport and temple darshan\nUpdates on official advisories during your visit",
            'kumbh.protocol_excludes' => "Government permits or passes\nVIP or priority bathing access\nOfficial accommodation allotment\nEntry to restricted or akhara-only areas",
        ];
    }

    private function settings(): void
    {
        foreach ([
            'site.name' => 'Sanatan Mandir Foundation', 'site.name_hi' => 'सनातन मंदिर फाउंडेशन', 'site.tagline' => 'धर्मो रक्षति रक्षितः',
            'receipt.prefix' => 'SMF', 'receipt.footer' => 'This is a computer generated receipt and does not require a signature.',
            'tax.80g_enabled' => '0', 'razorpay.mode' => 'test',
            ...self::kumbhSettings(),
        ] as $key => $value) {
            M\Setting::firstOrCreate(['key' => $key], ['value' => $value]);
        }
        cache()->forget('settings');
    }

    private function templates(): void
    {
        $hello = "Jai Shri Ram {name},\n\n";
        $sign = "\n\nWith blessings,\n{site}";
        foreach ([
            'welcome' => ['Welcome email', 'Welcome to {site}', 'Your account has been created.'],
            'booking_confirmed' => ['Puja / Seva booking confirmation', 'Booking {reference} confirmed', 'Your booking for {service} {date} is confirmed. Amount received: {amount}. Reference: {reference}.'],
            'chadhava_confirmed' => ['Chadhava confirmation', 'Chadhava {reference} confirmed', 'Your offering {service} is confirmed. Amount received: {amount}. Reference: {reference}.'],
            'payment_success' => ['Payment success', 'Payment received: {reference}', 'We received {amount} for {service}. Reference: {reference}.'],
            'payment_failed' => ['Payment failure', 'Payment not completed: {reference}', 'Your payment of {amount} for {reference} was not completed. No booking is confirmed until payment succeeds.'],
            'donation_received' => ['Donation acknowledgement', 'Thank you for your donation', 'We gratefully acknowledge your donation of {amount} towards {service}. Reference: {reference}.'],
            'receipt' => ['Receipt delivery', 'Your receipt', 'Your receipt is attached.'],
            'booking_status' => ['Booking status update', 'Update on {reference}', 'The status of your booking {reference} ({service}) is now: {status}.'],
            'puja_scheduled' => ['Puja scheduling', 'Your seva is scheduled', '{service} ({reference}) has been scheduled {date}.'],
            'service_completed' => ['Puja completion', 'Seva completed', '{service} ({reference}) has been completed with your sankalp.'],
            'video_uploaded' => ['Video availability', 'Your seva video is available', 'The video / photos for {reference} are now available in your account.'],
            'prasad_dispatched' => ['Prasad dispatch', 'Prasad dispatched', 'Prasad for {reference} has been dispatched. Courier: {courier} {tracking}'],
            'kumbh_registered' => ['Ardh Kumbh registration', 'Ardh Kumbh 2027 registration {reference}', 'Your Ardh Kumbh 2027 registration is received. Registration ID: {reference}.'],
            'event_registered' => ['Event registration', 'Registered: {service}', 'You are registered for {service} on {date}. Registration ID: {reference}.'],
            'event_reminder' => ['Event reminder', 'Reminder: {service}', '{service} is on {date}. Registration ID: {reference}.'],
            'refund_update' => ['Refund update', 'Refund {status} for {reference}', 'A refund of {amount} for {reference} has been {status}.'],
            'enquiry_received' => ['Enquiry received', 'We received your message', 'Thank you for contacting us. Your reference is {reference}.'],
            'enquiry_reply' => ['Enquiry / registration reply', 'Regarding {reference}', '{message}'],
            'admin_alert' => ['Admin alert', 'New activity on {site}', '{message}'],
            'otp' => ['OTP', 'Your OTP', 'Used for login codes.'],
        ] as $key => [$name, $subject, $body]) {
            M\NotificationTemplate::firstOrCreate(['key' => $key], [
                'name' => $name, 'subject' => $subject,
                'email_body' => $key === 'admin_alert' ? $body : $hello.$body.($key === 'welcome' ? '' : "\n\n{link}").$sign,
                'sms_body' => mb_substr($body, 0, 500),
                'email_enabled' => $key !== 'otp',
            ]);
        }
    }

    private function menus(): void
    {
        if (M\MenuItem::exists()) {
            return;
        }
        $menu = [
            'header' => [['Temples', '/temples'], /* ['Puja', '/pujas'], ['Chadhava', '/chadhava'], */ ['Donate', '/donate'], ['Daily Darshan', '/daily-darshan'], ['Events', '/events'], ['Videos', '/videos'], ['ARDH KUMBH 2027', '/ardh-kumbh-2027']],
            'footer_1' => [['About Us', '/about-us'], ['Our Mission', '/our-mission'], ['Our Vision', '/our-vision'], ['Foundation Activities', '/foundation-activities'], ['Gallery', '/gallery'], ['Videos', '/videos'], ['Blogs', '/blogs'], ['Testimonials', '/testimonials']],
            'footer_2' => [['Contact Us', '/contact'], ['Become a Donor', '/become-a-donor'], ['Become a Volunteer', '/volunteer'], ['Priest Registration', '/priest-registration'], ['Request a Callback', '/request-callback'], ['FAQs', '/faqs']],
            'footer_3' => [['Privacy Policy', '/privacy-policy'], ['Terms and Conditions', '/terms-and-conditions'], ['Refund and Cancellation', '/refund-and-cancellation-policy'], ['Donation Policy', '/donation-policy'], ['Disclaimer', '/disclaimer'], ['Shipping and Delivery', '/shipping-and-delivery-policy']],
        ];
        foreach ($menu as $location => $items) {
            foreach ($items as $i => [$label, $url]) {
                M\MenuItem::create(['location' => $location, 'label' => $label, 'url' => $url, 'sort_order' => ($i + 1) * 10, 'highlight' => $url === '/ardh-kumbh-2027']);
            }
        }
    }

    private function sections(): void
    {
        if (M\HomeSection::exists()) {
            return;
        }
        $rows = [
            ['hero', null, null], ['notices', 'Announcements', null], ['kumbh', 'Ardh Kumbh 2027, Haridwar', 'Prepare for the holy gathering on the banks of the Ganga'],
            // Puja and Chadhava are hidden for now.
            // ['pujas', 'Popular Puja', 'Sankalp in your name, performed by priests'], ['chadhava', 'Popular Chadhava', 'Offer your devotion at sacred temples'],
            ['temples', 'Featured Temples', null], ['campaigns', 'Donation Campaigns', 'Every contribution supports seva'],
            ['darshan', 'Daily Darshan', null], ['reels', 'Videos', 'Watch and share your moments'], ['events', 'Upcoming Festivals and Events', null],
            ['content', 'Ganga Aarti', 'Join the evening aarti of Maa Ganga', 'Offer a Ganga Aarti seva in your family name.', 'Explore Seva', '/ardh-kumbh-2027'],
            ['content', 'Annadan Seva', 'Feeding the hungry is the highest service', 'Sponsor meals for saints, pilgrims and the needy.', 'Donate for Annadan', '/donate'],
            ['content', 'Gau Seva', 'Care for Gau Mata', 'Support fodder, shelter and medical care for cows.', 'Support Gau Seva', '/donate'],
            ['content', 'Temple Development', 'Restore and maintain our mandirs', 'Contribute to temple restoration and facilities for devotees.', 'View Projects', '/donate'],
            ['articles', 'Devotional Articles', null], ['testimonials', 'Devotee Experiences', null], ['faqs', 'Frequently Asked Questions', null],
            ['app', 'Darshan on your phone', 'The mobile app is on the way'], ['newsletter', 'Stay connected', 'Festival dates and seva updates by email'],
        ];
        foreach ($rows as $i => $r) {
            M\HomeSection::create(['type' => $r[0], 'heading' => $r[1], 'subheading' => $r[2], 'body' => isset($r[3]) ? '<p>'.$r[3].'</p>' : null,
                'button_label' => $r[4] ?? null, 'button_url' => $r[5] ?? null, 'sort_order' => ($i + 1) * 10, 'item_limit' => 8]);
        }
    }

    private function pages(): void
    {
        $pages = [
            'about-us' => ['About Us', '<p>Sanatan Mandir Foundation is devoted to the service of Sanatan Dharma: temple seva, puja and chadhava on behalf of devotees, annadan, gau seva and pilgrimage assistance.</p>'],
            'our-mission' => ['Our Mission', '<p>To help every devotee stay connected with temples and tradition with honesty and transparency.</p>'],
            'our-vision' => ['Our Vision', '<p>A living network of well cared mandirs and a society rooted in dharma and seva.</p>'],
            'foundation-activities' => ['Foundation Activities', '<p>Temple seva, religious events, annadan, gau seva, education and medical assistance, and Ardh Kumbh 2027 pilgrimage support.</p>'],
            'privacy-policy' => ['Privacy Policy', '<h2>What we collect</h2><p>Name, contact details and the details you give for a sankalp, booking, donation or enquiry. Card data is handled by Razorpay and never stored by us.</p><h2>How we use it</h2><p>To perform your booking, issue receipts, send updates you expect and meet legal obligations. We do not sell personal data.</p><h2>Cookies</h2><p>Essential cookies keep you signed in and protect forms. Analytics cookies are used only with your consent.</p><h2>Retention and deletion</h2><p>Financial records are kept for the period required by law. To request access, correction or deletion of your account, contact us.</p>'],
            'terms-and-conditions' => ['Terms and Conditions', $this->terms()],
            'refund-and-cancellation-policy' => ['Refund and Cancellation Policy', $this->refunds()],
            'donation-policy' => ['Donation Policy', $this->donations()],
            'disclaimer' => ['Disclaimer', '<p>Religious benefits described are matters of faith and tradition and no outcome is guaranteed. The foundation is not a government body and does not issue Kumbh permits or passes.</p>'],
            'shipping-and-delivery-policy' => ['Shipping and Delivery Policy', '<p>Where prasad delivery applies, it is dispatched after the seva is completed, to the address given at booking. Delivery timelines depend on the courier and location.</p>'],
        ];
        foreach ($pages as $slug => [$title, $body]) {
            $page = M\Page::firstOrCreate(['slug' => $slug], ['title' => $title, 'body' => $body, 'status' => 'published']);
            // Refresh starter text that nobody has edited in admin.
            if ($page->updated_at->equalTo($page->created_at) && $page->body !== $body) {
                $page->timestamps = false;
                $page->update(['body' => $body]);
            }
        }
    }

    private function faqs(): void
    {
        if (M\Faq::exists()) {
            return;
        }
        foreach ([
            ['puja', 'How do I book a puja?', 'Choose a puja, select a package and date, enter the devotee and sankalp details and pay online. You will receive a confirmation and receipt.'],
            ['puja', 'Will I get proof that the puja was performed?', 'Where applicable, photos or a video are added to your booking and you are notified.'],
            ['payment', 'Is online payment secure?', 'Payments are processed by Razorpay. We do not store card numbers or CVV.'],
            ['donation', 'Will I get a receipt for my donation?', 'Yes. A donation acknowledgement is generated for every successful donation and can be downloaded.'],
            ['kumbh', 'Where is Ardh Kumbh 2027?', 'At Haridwar, Uttarakhand, on the banks of the Ganga. Bathing dates are published here once verified against official notifications.'],
            ['kumbh', 'Does the foundation issue VIP passes or bathing permits?', 'No. We do not sell government permits or bathing access. We offer seva, information and assistance.'],
        ] as $i => [$topic, $q, $a]) {
            M\Faq::create(['topic' => $topic, 'question' => $q, 'answer' => $a, 'sort_order' => ($i + 1) * 10]);
        }
    }

    private function terms(): string
    {
        return '<h2>Using this website</h2><p>Give accurate details and use the services lawfully. A booking is confirmed only after the payment is verified.</p>'
            .'<h2>Puja, chadhava and seva bookings</h2><p>The offering is performed in your name on the chosen day. Timings and rituals can change because of temple rules, crowd control, holidays or circumstances beyond our control. We will tell you if the day has to change. Religious benefits are a matter of faith and no result is guaranteed.</p>'
            .'<h2>Prices and taxes</h2><p>The amount shown in the order summary before payment is the amount you pay. GST, where it applies, is shown separately in the order summary and on the receipt.</p>'
            .'<h2>Donations</h2><p>Donations are voluntary. Please read the Donation Policy, including the tax information.</p>'
            .'<h2>Ardh Kumbh assistance</h2><p>Registration and protocol assistance are services of the Foundation. They are not a government permit, pass, bathing permission or official accommodation.</p>'
            .'<h2>Law and disputes</h2><p>These terms are governed by the laws of India. Write to us through the Contact page first; we will try to resolve any complaint.</p>';
    }

    private function refunds(): string
    {
        return '<h2>Puja, chadhava and seva</h2><ul><li>You may ask to cancel up to 2 days before the offering date. An approved cancellation is refunded in full, including any GST collected.</li><li>Once preparation has started (less than 2 days before the offering) or the seva is completed, it is not refundable.</li><li>If we cannot perform the seva, we will offer another date or a full refund.</li></ul>'
            .'<h2>Donations</h2><p>Donations are not refundable, except a duplicate or wrong-amount payment reported within 7 days.</p>'
            .'<h2>Failed and duplicate payments</h2><p>A payment that failed does not confirm any booking. If money was deducted, it is returned by your bank or refunded by us. Duplicate payments are refunded in full.</p>'
            .'<h2>How refunds are paid</h2><p>Refunds go back to the original payment method, usually within 5 to 7 working days of approval, depending on your bank. Ask through the Contact page with your reference number.</p>';
    }

    private function donations(): string
    {
        return '<p>Donations are voluntary and used for the stated seva or campaign. An acknowledgement is issued for every successful donation.</p>'
            .'<h2>Income tax</h2><p>The Income-tax Act, 2025, in force from 1 April 2026, gives a deduction for donations under section 133 (earlier section 80G of the 1961 Act) only where the receiving institution holds a valid approval. Your donation does not qualify unless the Foundation\'s approval details are printed on your receipt. Payments for puja, chadhava and other seva are payments for a service, not donations.</p>'
            .'<p>Where an approval applies:</p><ul><li>only donations of money count, not goods;</li><li>a cash donation above ₹2,000 does not qualify;</li><li>the deduction is generally not available under the new tax regime;</li><li>your PAN is required for the donor certificate.</li></ul>'
            .'<p>Please confirm your eligibility with your tax adviser.</p>';
    }
}
