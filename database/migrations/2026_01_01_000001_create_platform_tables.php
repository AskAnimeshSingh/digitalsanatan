<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // ----- Accounts -----
        Schema::table('users', function (Blueprint $t) {
            $t->string('mobile', 20)->nullable()->unique()->after('email');
            $t->boolean('is_staff')->default(false)->index();
            $t->boolean('is_active')->default(true)->index();
            $t->boolean('two_factor')->default(false);
            $t->string('avatar')->nullable();
            $t->string('gotra')->nullable();
            $t->string('city')->nullable();
            $t->string('state')->nullable();
            $t->json('notification_prefs')->nullable();
            $t->timestamp('last_login_at')->nullable();
            $t->string('last_login_ip', 45)->nullable();
            $t->softDeletes();
        });

        Schema::create('user_addresses', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('label')->default('Home');
            $t->string('name');
            $t->string('mobile', 20);
            $t->string('line1');
            $t->string('line2')->nullable();
            $t->string('city');
            $t->string('state');
            $t->string('pincode', 12);
            $t->string('country')->default('India');
            $t->timestamps();
        });

        Schema::create('family_members', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('name');
            $t->string('relation')->nullable();
            $t->string('gotra')->nullable();
            $t->string('rashi')->nullable();
            $t->string('nakshatra')->nullable();
            $t->date('dob')->nullable();
            $t->timestamps();
        });

        Schema::create('otp_codes', function (Blueprint $t) {
            $t->id();
            $t->string('identifier')->index();
            $t->string('code_hash');
            $t->unsignedTinyInteger('attempts')->default(0);
            $t->timestamp('expires_at');
            $t->timestamps();
        });

        // ----- System -----
        Schema::create('settings', function (Blueprint $t) {
            $t->string('key')->primary();
            $t->longText('value')->nullable();
            $t->boolean('is_secret')->default(false);
            $t->timestamps();
        });

        Schema::create('activity_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('action', 40);
            $t->nullableMorphs('subject');
            $t->string('description')->nullable();
            $t->json('changes')->nullable();
            $t->string('ip', 45)->nullable();
            $t->timestamps();
            $t->index('created_at');
        });

        // ----- CMS -----
        Schema::create('pages', function (Blueprint $t) {
            $t->id();
            $t->string('title');
            $t->string('slug')->unique();
            $t->string('excerpt', 500)->nullable();
            $t->longText('body')->nullable();
            $t->json('blocks')->nullable();
            $t->string('image')->nullable();
            $t->string('status', 20)->default('draft')->index();
            $t->timestamp('publish_at')->nullable();
            $t->timestamps();
            $t->softDeletes();
        });

        Schema::create('home_sections', function (Blueprint $t) {
            $t->id();
            $t->string('type', 40);
            $t->string('heading')->nullable();
            $t->string('subheading', 500)->nullable();
            $t->longText('body')->nullable();
            $t->string('image')->nullable();
            $t->string('button_label')->nullable();
            $t->string('button_url')->nullable();
            $t->unsignedSmallInteger('item_limit')->default(8);
            $t->integer('sort_order')->default(0);
            $t->boolean('is_active')->default(true);
            $t->string('visibility', 10)->default('all'); // all | guest | auth
            $t->timestamps();
        });

        Schema::create('banners', function (Blueprint $t) {
            $t->id();
            $t->string('title');
            $t->string('subtitle', 500)->nullable();
            $t->string('image')->nullable();
            $t->string('mobile_image')->nullable();
            $t->string('button_label')->nullable();
            $t->string('button_url')->nullable();
            $t->timestamp('starts_at')->nullable();
            $t->timestamp('ends_at')->nullable();
            $t->integer('sort_order')->default(0);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('menu_items', function (Blueprint $t) {
            $t->id();
            $t->string('location', 30)->index(); // header | footer_1 | footer_2 | footer_3
            $t->foreignId('parent_id')->nullable()->constrained('menu_items')->cascadeOnDelete();
            $t->string('label');
            $t->string('url');
            $t->boolean('highlight')->default(false);
            $t->integer('sort_order')->default(0);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('testimonials', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('city')->nullable();
            $t->text('message');
            $t->unsignedTinyInteger('rating')->default(5);
            $t->string('photo')->nullable();
            $t->boolean('is_active')->default(true);
            $t->integer('sort_order')->default(0);
            $t->timestamps();
        });

        Schema::create('faqs', function (Blueprint $t) {
            $t->id();
            $t->string('topic', 40)->default('general')->index();
            $t->string('question', 500);
            $t->text('answer');
            $t->boolean('is_active')->default(true);
            $t->integer('sort_order')->default(0);
            $t->timestamps();
        });

        Schema::create('gallery_items', function (Blueprint $t) {
            $t->id();
            $t->string('type', 10)->default('photo'); // photo | video
            $t->string('title');
            $t->string('image')->nullable();
            $t->string('video_url')->nullable();
            $t->string('album')->nullable()->index();
            $t->boolean('is_active')->default(true);
            $t->integer('sort_order')->default(0);
            $t->timestamps();
        });

        // ----- Temples -----
        Schema::create('temple_categories', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('slug')->unique();
            $t->timestamps();
        });

        Schema::create('deities', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('name_hi')->nullable();
            $t->string('slug')->unique();
            $t->string('image')->nullable();
            $t->timestamps();
        });

        Schema::create('temples', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('slug')->unique();
            $t->foreignId('temple_category_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('deity_id')->nullable()->constrained()->nullOnDelete();
            $t->string('city')->index();
            $t->string('state')->index();
            $t->string('address', 500)->nullable();
            $t->decimal('latitude', 10, 7)->nullable();
            $t->decimal('longitude', 10, 7)->nullable();
            $t->string('excerpt', 500)->nullable();
            $t->longText('history')->nullable();
            $t->longText('significance')->nullable();
            $t->text('timings')->nullable();
            $t->string('phone')->nullable();
            $t->string('email')->nullable();
            $t->string('image')->nullable();
            $t->json('gallery')->nullable();
            $t->string('video_url')->nullable();
            $t->boolean('is_featured')->default(false)->index();
            $t->boolean('in_kumbh')->default(false)->index();
            $t->boolean('is_active')->default(true)->index();
            $t->timestamps();
            $t->softDeletes();
        });

        // ----- Services: puja, chadhava, kumbh seva -----
        Schema::create('service_categories', function (Blueprint $t) {
            $t->id();
            $t->string('type', 20)->index(); // puja | chadhava | kumbh
            $t->string('name');
            $t->string('slug')->unique();
            $t->integer('sort_order')->default(0);
            $t->timestamps();
        });

        Schema::create('priests', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('temple_id')->nullable()->constrained()->nullOnDelete();
            $t->string('name');
            $t->string('mobile', 20)->nullable();
            $t->string('specialization')->nullable();
            $t->boolean('is_active')->default(true);
            $t->timestamps();
            $t->softDeletes();
        });

        Schema::create('services', function (Blueprint $t) {
            $t->id();
            $t->string('type', 20)->index();
            $t->string('title');
            $t->string('slug')->unique();
            $t->foreignId('temple_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('service_category_id')->nullable()->constrained()->nullOnDelete();
            $t->string('excerpt', 500)->nullable();
            $t->longText('description')->nullable();
            $t->longText('benefits')->nullable();
            $t->longText('rituals')->nullable();
            $t->string('image')->nullable();
            $t->json('gallery')->nullable();
            $t->string('duration')->nullable();
            $t->boolean('requires_date')->default(true);
            $t->boolean('requires_slot')->default(false);
            $t->boolean('allows_quantity')->default(false);
            $t->boolean('has_prasad')->default(false);
            $t->date('available_from')->nullable();
            $t->date('available_until')->nullable();
            $t->unsignedInteger('daily_limit')->nullable();
            $t->unsignedSmallInteger('advance_days')->default(1);
            $t->boolean('is_featured')->default(false)->index();
            $t->boolean('is_active')->default(true)->index();
            $t->timestamps();
            $t->softDeletes();
        });

        Schema::create('service_packages', function (Blueprint $t) {
            $t->id();
            $t->foreignId('service_id')->constrained()->cascadeOnDelete();
            $t->string('name');
            $t->string('description', 1000)->nullable();
            $t->decimal('price', 12, 2);
            $t->unsignedSmallInteger('max_members')->default(1);
            $t->integer('sort_order')->default(0);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
            $t->softDeletes();
        });

        Schema::create('service_slots', function (Blueprint $t) {
            $t->id();
            $t->foreignId('service_id')->constrained()->cascadeOnDelete();
            $t->date('date')->nullable(); // null = every day
            $t->string('start_time', 5);
            $t->string('end_time', 5)->nullable();
            $t->unsignedInteger('capacity')->default(10);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        // ----- Bookings -----
        Schema::create('bookings', function (Blueprint $t) {
            $t->id();
            $t->string('reference', 30)->unique();
            $t->string('type', 20)->index();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('service_id')->constrained()->restrictOnDelete();
            $t->foreignId('service_package_id')->constrained()->restrictOnDelete();
            $t->foreignId('service_slot_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('temple_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('priest_id')->nullable()->constrained()->nullOnDelete();
            $t->date('booking_date')->nullable()->index();
            $t->string('service_title');
            $t->string('package_name');
            $t->decimal('unit_price', 12, 2);
            $t->unsignedSmallInteger('quantity')->default(1);
            $t->decimal('amount', 12, 2);
            $t->string('name');
            $t->string('mobile', 20)->index();
            $t->string('email')->nullable();
            $t->string('gotra')->nullable();
            $t->string('rashi')->nullable();
            $t->string('nakshatra')->nullable();
            $t->date('dob')->nullable();
            $t->text('address')->nullable();
            $t->json('family_members')->nullable();
            $t->text('sankalp')->nullable();
            $t->text('instructions')->nullable();
            $t->string('status', 30)->default('pending_payment')->index();
            $t->string('courier')->nullable();
            $t->string('tracking_number')->nullable();
            $t->text('admin_notes')->nullable();
            $t->timestamps();
            $t->softDeletes();
            $t->index(['service_id', 'booking_date']);
        });

        Schema::create('booking_status_histories', function (Blueprint $t) {
            $t->id();
            $t->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $t->string('status', 30);
            $t->string('note', 500)->nullable();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->timestamps();
        });

        Schema::create('booking_media', function (Blueprint $t) {
            $t->id();
            $t->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $t->string('type', 10); // photo | video | link
            $t->string('path', 500);
            $t->timestamps();
        });

        // ----- Donations -----
        Schema::create('donation_campaigns', function (Blueprint $t) {
            $t->id();
            $t->string('title');
            $t->string('slug')->unique();
            $t->string('category', 40)->index();
            $t->string('excerpt', 500)->nullable();
            $t->longText('description')->nullable();
            $t->string('image')->nullable();
            $t->decimal('target_amount', 14, 2)->nullable();
            $t->json('suggested_amounts')->nullable();
            $t->decimal('min_amount', 10, 2)->default(1);
            $t->date('starts_on')->nullable();
            $t->date('ends_on')->nullable();
            $t->boolean('is_featured')->default(false);
            $t->boolean('is_active')->default(true)->index();
            $t->timestamps();
            $t->softDeletes();
        });

        Schema::create('donations', function (Blueprint $t) {
            $t->id();
            $t->string('reference', 30)->unique();
            $t->foreignId('donation_campaign_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->decimal('amount', 12, 2);
            $t->string('name');
            $t->string('mobile', 20)->index();
            $t->string('email')->nullable();
            $t->text('pan')->nullable(); // encrypted
            $t->string('address', 500)->nullable();
            $t->boolean('is_anonymous')->default(false);
            $t->string('message', 500)->nullable();
            $t->string('status', 20)->default('pending')->index();
            $t->timestamp('paid_at')->nullable()->index();
            $t->timestamps();
            $t->softDeletes();
        });

        // ----- Events -----
        Schema::create('events', function (Blueprint $t) {
            $t->id();
            $t->string('title');
            $t->string('slug')->unique();
            $t->string('type', 20)->default('event')->index(); // event | festival
            $t->foreignId('temple_id')->nullable()->constrained()->nullOnDelete();
            $t->string('excerpt', 500)->nullable();
            $t->longText('description')->nullable();
            $t->string('image')->nullable();
            $t->dateTime('starts_at')->index();
            $t->dateTime('ends_at')->nullable();
            $t->string('location')->nullable();
            $t->boolean('is_online')->default(false);
            $t->string('stream_url')->nullable();
            $t->boolean('registration_open')->default(false);
            $t->unsignedInteger('capacity')->nullable();
            $t->decimal('fee', 10, 2)->default(0);
            $t->boolean('in_kumbh')->default(false)->index();
            $t->boolean('is_active')->default(true)->index();
            $t->timestamps();
            $t->softDeletes();
        });

        Schema::create('event_registrations', function (Blueprint $t) {
            $t->id();
            $t->string('reference', 30)->unique();
            $t->foreignId('event_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('name');
            $t->string('mobile', 20);
            $t->string('email')->nullable();
            $t->unsignedSmallInteger('persons')->default(1);
            $t->decimal('amount', 12, 2)->default(0);
            $t->string('status', 20)->default('confirmed')->index();
            $t->timestamps();
        });

        // ----- Devotional content -----
        Schema::create('darshans', function (Blueprint $t) {
            $t->id();
            $t->date('date')->index();
            $t->string('title');
            $t->foreignId('deity_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('temple_id')->nullable()->constrained()->nullOnDelete();
            $t->string('image')->nullable();
            $t->string('video_url')->nullable();
            $t->text('message')->nullable();
            $t->text('aarti')->nullable();
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('articles', function (Blueprint $t) {
            $t->id();
            $t->string('title');
            $t->string('title_hi')->nullable();
            $t->string('slug')->unique();
            $t->string('category', 40)->index();
            $t->string('excerpt', 500)->nullable();
            $t->longText('body')->nullable();
            $t->longText('body_hi')->nullable();
            $t->string('image')->nullable();
            $t->string('audio')->nullable();
            $t->string('video_url')->nullable();
            $t->boolean('is_featured')->default(false);
            $t->boolean('is_active')->default(true)->index();
            $t->timestamps();
            $t->softDeletes();
        });

        Schema::create('yatra_packages', function (Blueprint $t) {
            $t->id();
            $t->string('title');
            $t->string('slug')->unique();
            $t->string('destination');
            $t->string('duration')->nullable();
            $t->string('excerpt', 500)->nullable();
            $t->longText('description')->nullable();
            $t->longText('itinerary')->nullable();
            $t->longText('accommodation')->nullable();
            $t->longText('transport')->nullable();
            $t->decimal('starting_price', 12, 2)->nullable();
            $t->string('image')->nullable();
            $t->boolean('is_active')->default(true);
            $t->timestamps();
            $t->softDeletes();
        });

        Schema::create('favorites', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->morphs('favoritable');
            $t->timestamps();
            $t->unique(['user_id', 'favoritable_type', 'favoritable_id'], 'favorites_unique');
        });

        // ----- Ardh Kumbh -----
        Schema::create('kumbh_dates', function (Blueprint $t) {
            $t->id();
            $t->string('title');
            $t->date('date')->index();
            $t->string('kind', 20)->default('snan'); // snan | festival | ceremony
            $t->text('description')->nullable();
            $t->string('source_url', 500)->nullable();
            $t->boolean('is_verified')->default(false)->index();
            $t->timestamps();
        });

        Schema::create('kumbh_updates', function (Blueprint $t) {
            $t->id();
            $t->string('type', 20)->default('update')->index();
            $t->string('title');
            $t->longText('body')->nullable();
            $t->string('source_url', 500)->nullable();
            $t->timestamp('published_at')->nullable()->index();
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('kumbh_registrations', function (Blueprint $t) {
            $t->id();
            $t->string('reference', 30)->unique();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('name');
            $t->string('mobile', 20)->index();
            $t->string('email')->nullable();
            $t->string('city');
            $t->string('state')->index();
            $t->string('country')->default('India');
            $t->unsignedSmallInteger('visitors')->default(1);
            $t->date('visit_date')->nullable()->index();
            $t->boolean('needs_accommodation')->default(false);
            $t->boolean('needs_travel')->default(false);
            $t->boolean('needs_protocol')->default(false);
            $t->string('special_assistance', 500)->nullable();
            $t->text('notes')->nullable();
            $t->string('status', 20)->default('new')->index();
            $t->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $t->text('internal_notes')->nullable();
            $t->timestamps();
            $t->softDeletes();
        });

        // ----- Enquiries & communication -----
        Schema::create('enquiries', function (Blueprint $t) {
            $t->id();
            $t->string('reference', 30)->unique();
            $t->string('type', 20)->index(); // contact | callback | yatra | volunteer | priest | donor | support
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('name');
            $t->string('mobile', 20);
            $t->string('email')->nullable();
            $t->string('subject')->nullable();
            $t->text('message')->nullable();
            $t->json('meta')->nullable();
            $t->string('status', 20)->default('new')->index();
            $t->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $t->text('internal_notes')->nullable();
            $t->timestamps();
            $t->softDeletes();
        });

        Schema::create('newsletter_subscribers', function (Blueprint $t) {
            $t->id();
            $t->string('email')->unique();
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        // ----- Payments -----
        Schema::create('payments', function (Blueprint $t) {
            $t->id();
            $t->ulid('public_id')->unique();
            $t->morphs('payable');
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('category', 20)->index(); // donation | puja | chadhava | kumbh | event
            $t->decimal('amount', 12, 2);
            $t->string('currency', 3)->default('INR');
            $t->string('status', 20)->default('created')->index(); // created | paid | failed | refunded | partially_refunded
            $t->string('mode', 10)->default('test');
            $t->string('razorpay_order_id')->nullable()->unique();
            $t->string('razorpay_payment_id')->nullable()->unique();
            $t->string('method', 30)->nullable();
            $t->decimal('fee', 10, 2)->nullable();
            $t->decimal('tax', 10, 2)->nullable();
            $t->string('error')->nullable();
            $t->string('settlement_id')->nullable()->index();
            $t->timestamp('reconciled_at')->nullable();
            $t->timestamp('paid_at')->nullable()->index();
            $t->timestamps();
        });

        Schema::create('payment_webhooks', function (Blueprint $t) {
            $t->id();
            $t->string('event_id')->unique();
            $t->string('event', 60)->index();
            $t->json('payload');
            $t->timestamp('processed_at')->nullable();
            $t->string('error', 500)->nullable();
            $t->timestamps();
        });

        Schema::create('refunds', function (Blueprint $t) {
            $t->id();
            $t->foreignId('payment_id')->constrained()->restrictOnDelete();
            $t->string('razorpay_refund_id')->nullable()->unique();
            $t->decimal('amount', 12, 2);
            $t->string('status', 20)->default('initiated')->index();
            $t->string('reason', 500)->nullable();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->timestamps();
        });

        Schema::create('receipts', function (Blueprint $t) {
            $t->id();
            $t->string('number', 40)->unique();
            $t->foreignId('payment_id')->unique()->constrained()->restrictOnDelete();
            $t->json('data');
            $t->string('status', 20)->default('issued');
            $t->string('cancel_reason', 500)->nullable();
            $t->timestamp('emailed_at')->nullable();
            $t->timestamps();
        });

        Schema::create('sequences', function (Blueprint $t) {
            $t->string('name', 40)->primary();
            $t->unsignedBigInteger('value')->default(0);
        });

        // ----- Notifications -----
        Schema::create('announcements', function (Blueprint $t) {
            $t->id();
            $t->string('type', 20)->default('general');
            $t->string('title');
            $t->text('body')->nullable();
            $t->string('image')->nullable();
            $t->string('button_label')->nullable();
            $t->string('url', 500)->nullable();
            $t->string('audience', 20)->default('all'); // all | users | donors | devotees
            $t->unsignedTinyInteger('priority')->default(1);
            $t->boolean('is_pinned')->default(false);
            $t->boolean('show_in_topbar')->default(false);
            $t->boolean('is_published')->default(false)->index();
            $t->timestamp('publish_at')->nullable();
            $t->timestamp('expires_at')->nullable();
            $t->timestamps();
        });

        Schema::create('announcement_reads', function (Blueprint $t) {
            $t->foreignId('announcement_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->primary(['announcement_id', 'user_id']);
        });

        Schema::create('notifications', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->string('type');
            $t->morphs('notifiable');
            $t->text('data');
            $t->timestamp('read_at')->nullable();
            $t->timestamps();
        });

        Schema::create('notification_templates', function (Blueprint $t) {
            $t->id();
            $t->string('key', 60)->unique();
            $t->string('name');
            $t->string('subject')->nullable();
            $t->text('email_body')->nullable();
            $t->string('sms_body', 500)->nullable();
            $t->string('sms_template_id')->nullable();
            $t->string('whatsapp_template')->nullable();
            $t->boolean('email_enabled')->default(true);
            $t->boolean('sms_enabled')->default(false);
            $t->boolean('whatsapp_enabled')->default(false);
            $t->timestamps();
        });

        Schema::create('delivery_logs', function (Blueprint $t) {
            $t->id();
            $t->string('channel', 15)->index();
            $t->string('recipient');
            $t->string('template', 60)->nullable();
            $t->string('status', 15)->index();
            $t->string('error', 500)->nullable();
            $t->timestamps();
        });

        // ----- SEO & analytics -----
        Schema::create('seo_metadata', function (Blueprint $t) {
            $t->id();
            $t->nullableMorphs('seoable');
            $t->string('path')->nullable()->unique();
            $t->string('title')->nullable();
            $t->string('description', 500)->nullable();
            $t->string('keywords', 500)->nullable();
            $t->string('canonical', 500)->nullable();
            $t->string('robots', 40)->nullable();
            $t->string('og_title')->nullable();
            $t->string('og_description', 500)->nullable();
            $t->string('og_image')->nullable();
            $t->text('schema_json')->nullable();
            $t->timestamps();
        });

        Schema::create('redirects', function (Blueprint $t) {
            $t->id();
            $t->string('from_path')->unique();
            $t->string('to_url', 500);
            $t->unsignedSmallInteger('code')->default(301);
            $t->unsignedInteger('hits')->default(0);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        // Aggregated only: no IP addresses or identities are stored.
        Schema::create('page_stats', function (Blueprint $t) {
            $t->id();
            $t->date('date');
            $t->string('path', 190);
            $t->string('device', 10);
            $t->string('source', 60);
            $t->unsignedInteger('views')->default(0);
            $t->unsignedInteger('visitors')->default(0);
            $t->unique(['date', 'path', 'device', 'source']);
        });
    }

    public function down(): void
    {
        Schema::disableForeignKeyConstraints();

        foreach ([
            'page_stats', 'redirects', 'seo_metadata', 'delivery_logs', 'notification_templates', 'notifications',
            'announcement_reads', 'announcements', 'sequences', 'receipts', 'refunds', 'payment_webhooks', 'payments',
            'newsletter_subscribers', 'enquiries', 'kumbh_registrations', 'kumbh_updates', 'kumbh_dates', 'favorites',
            'yatra_packages', 'articles', 'darshans', 'event_registrations', 'events', 'donations', 'donation_campaigns',
            'booking_media', 'booking_status_histories', 'bookings', 'service_slots', 'service_packages', 'services',
            'priests', 'service_categories', 'temples', 'deities', 'temple_categories', 'gallery_items', 'faqs',
            'testimonials', 'menu_items', 'banners', 'home_sections', 'pages', 'activity_logs', 'settings',
            'otp_codes', 'family_members', 'user_addresses',
        ] as $table) {
            Schema::dropIfExists($table);
        }

        Schema::enableForeignKeyConstraints();
    }
};
