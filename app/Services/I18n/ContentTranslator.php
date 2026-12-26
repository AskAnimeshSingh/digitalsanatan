<?php

namespace App\Services\I18n;

use App\Models as M;
use App\Models\Translation;
use App\Support\PageCache;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Keeps admin entered content available in both languages. Only the fields listed here are ever
 * sent for translation, so names, numbers and messages from visitors never leave the server.
 */
class ContentTranslator
{
    public const FIELDS = [
        M\Announcement::class => ['title', 'body'],
        M\Article::class => ['title', 'excerpt'],
        M\Banner::class => ['title', 'subtitle', 'button_label'],
        M\CommunityPost::class => ['title', 'caption', 'body'],
        M\Darshan::class => ['title', 'description'],
        M\Deity::class => ['name'],
        M\DonationCampaign::class => ['title', 'excerpt', 'description'],
        M\Event::class => ['title', 'location', 'excerpt', 'description'],
        M\Faq::class => ['question', 'answer'],
        M\GalleryItem::class => ['title', 'album'],
        M\HomeSection::class => ['heading', 'subheading', 'body', 'button_label'],
        M\KumbhDate::class => ['title', 'description'],
        M\KumbhUpdate::class => ['title', 'body'],
        M\MenuItem::class => ['label'],
        M\Page::class => ['title', 'body'],
        M\Service::class => ['title', 'excerpt', 'description', 'benefits', 'rituals', 'duration'],
        M\ServiceAddon::class => ['name', 'description'],
        M\ServiceCategory::class => ['name'],
        M\ServicePackage::class => ['name', 'description'],
        M\Temple::class => ['name', 'city', 'state', 'address', 'excerpt', 'history', 'significance', 'timings'],
        M\TempleCategory::class => ['name'],
        M\Testimonial::class => ['city', 'message'],
        M\YatraPackage::class => ['title', 'excerpt', 'description', 'itinerary', 'accommodation', 'transport', 'duration', 'destination'],
    ];

    private const SETTINGS = '~^(kumbh\.(?!hero_image)|footer\.|seo\.(title|description)$|darshan\.live_title$|system\.maintenance_message$|contact\.address$)~';

    public function __construct(private Dictionary $dictionary) {}

    /** Notes down the new text of a saved record. Returns how many lines still need translating. */
    public function register(Model $model): int
    {
        if ($model instanceof M\Setting) {
            return ! $model->is_secret && preg_match(self::SETTINGS, $model->key) ? $this->add((string) $model->value) : 0;
        }
        // Visitor uploads are translated only once an admin has published them.
        if ($model instanceof M\CommunityPost && $model->status !== 'approved') {
            return 0;
        }

        $added = 0;
        foreach (self::FIELDS[$model::class] ?? [] as $field) {
            $value = $model->getAttribute($field);
            $added += $this->add(is_string($value) ? $value : '');
        }

        return $added;
    }

    private function add(string $value): int
    {
        // Rich text is split the same way the page shows it: one line per block of text.
        $plain = html_entity_decode(strip_tags(preg_replace('~<[^>]+>~', "\n", $value)), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $added = 0;
        foreach (preg_split('~\R~u', $plain) as $line) {
            $line = Dictionary::normalise($line);
            if (! preg_match('~\p{L}{2}~u', $line) || str_starts_with($line, 'http')) {
                continue;
            }
            $target = preg_match('~\p{Devanagari}~u', $line) ? 'en' : 'hi';
            if (isset($this->dictionary->all($target)[$line])) {
                continue;
            }
            $row = Translation::firstOrCreate(['locale' => $target, 'hash' => sha1($line)], ['source' => $line]);
            $added += $row->wasRecentlyCreated ? 1 : 0;
        }

        return $added;
    }

    public function configured(): bool
    {
        return filled(setting('translation.google_key'));
    }

    /** Fills in waiting lines with machine translation. Lines typed by an admin are never replaced. */
    public function translatePending(int $limit = 500): int
    {
        if (! $this->configured()) {
            return 0;
        }
        $done = 0;
        $pending = Translation::where('is_done', false)->orderBy('id')->limit($limit)->get();
        foreach ($pending->groupBy('locale') as $locale => $rows) {
            foreach ($rows->chunk(50) as $chunk) {
                try {
                    $result = Http::timeout(30)->withHeaders(['X-goog-api-key' => setting('translation.google_key')])
                        ->post('https://translation.googleapis.com/language/translate/v2', [
                            'q' => $chunk->pluck('source')->values()->all(), 'target' => $locale, 'format' => 'text',
                        ])->throw()->json('data.translations', []);
                } catch (Throwable $e) {
                    report($e);

                    return $done; // retried by the schedule
                }
                foreach ($chunk->values() as $i => $row) {
                    if (filled($result[$i]['translatedText'] ?? null)) {
                        $row->update(['value' => $result[$i]['translatedText'], 'is_done' => true]);
                        $done++;
                    }
                }
            }
        }
        if ($done) {
            $this->dictionary->forget();
            PageCache::flush();
        }

        return $done;
    }
}
