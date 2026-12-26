<?php

namespace Database\Seeders;

use App\Models as M;
use App\Support\PageCache;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Starter temples and chadhava listings: php artisan db:seed --class=CatalogSeeder
 * Prices and inclusions are placeholders. Confirm each temple arrangement before taking live payments.
 */
class CatalogSeeder extends Seeder
{
    public function run(): void
    {
        $category = M\TempleCategory::firstOrCreate(['slug' => 'jyotirlinga'], ['name' => 'Jyotirlinga']);
        $shaktipeeth = M\TempleCategory::firstOrCreate(['slug' => 'devi-temple'], ['name' => 'Devi Temple']);
        $deity = fn (string $name, string $hindi) => M\Deity::firstOrCreate(['slug' => Str::slug($name)], ['name' => $name, 'name_hi' => $hindi])->id;
        $shiva = $deity('Shiva', 'शिव');
        $devi = $deity('Devi', 'देवी');
        $hanuman = $deity('Hanuman', 'हनुमान');
        $vishnu = $deity('Vishnu', 'विष्णु');

        // slug => [name, city, state, deity, category, in Kumbh, about, chadhava title, included items]
        $temples = [
            'kashi-vishwanath' => ['Kashi Vishwanath', 'Varanasi', 'Uttar Pradesh', $shiva, $category->id, false, 'One of the twelve Jyotirlingas, on the western bank of the Ganga in Kashi.', 'Kashi Vishwanath Chadhava', 'Jal Abhishek, Bel Patra, Dhatura'],
            'mahakaleshwar-temple' => ['Mahakaleshwar Temple', 'Ujjain', 'Madhya Pradesh', $shiva, $category->id, false, 'The south facing Jyotirlinga on the banks of the Kshipra, known for its Bhasma Aarti.', 'Mahakaleshwar Chadhava', 'Jal Abhishek, Bel Patra, Flowers'],
            'omkareshwar' => ['Omkareshwar Jyotirlinga', 'Omkareshwar', 'Madhya Pradesh', $shiva, $category->id, false, 'A Jyotirlinga on Mandhata island in the Narmada river.', 'Omkareshwar Chadhava', 'Narmada Jal Abhishek, Bel Patra, Dhatura'],
            'trimbakeshwar' => ['Trimbakeshwar', 'Nashik', 'Maharashtra', $shiva, $category->id, false, 'A Jyotirlinga near the source of the Godavari river.', 'Trimbakeshwar Chadhava', 'Jal Abhishek, Bel Patra, Flowers'],
            'grishneshwar' => ['Grishneshwar', 'Chhatrapati Sambhajinagar', 'Maharashtra', $shiva, $category->id, false, 'A Jyotirlinga close to the Ellora caves.', 'Grishneshwar Chadhava', 'Jal Abhishek, Bel Patra, Flowers'],
            'tulja-bhavani' => ['Tulja Bhavani Temple', 'Tuljapur', 'Maharashtra', $devi, $shaktipeeth->id, false, 'A much revered shrine of Maa Bhavani in Dharashiv district.', 'Maa Bhavani Chadhava', 'Kumkum, Chunari, Coconut, Flowers'],
            'alopi-devi' => ['Alopi Devi Mandir', 'Prayagraj', 'Uttar Pradesh', $devi, $shaktipeeth->id, true, 'A well known Devi shrine of Prayagraj where a wooden swing is worshipped.', 'Alopi Devi Chadhava', 'Chunari, Coconut, Flowers, Sweets'],
            'bade-hanuman-prayagraj' => ['Bade Hanuman Mandir', 'Prayagraj', 'Uttar Pradesh', $hanuman, null, true, 'The temple of the reclining Hanuman near the Sangam.', 'Bade Hanuman Chadhava', 'Sindoor, Chola, Laddu, Tulsi Mala'],
            'veni-madhav' => ['Veni Madhav Mandir', 'Prayagraj', 'Uttar Pradesh', $vishnu, null, true, 'Veni Madhav is honoured as the presiding deity of Prayag.', 'Veni Madhav Chadhava', 'Tulsi Dal, Flowers, Sweets'],
        ];
        $images = ['kashi-vishwanath' => 'varanasi-aarti', 'mahakaleshwar-temple' => 'mahakaleshwar', 'bade-hanuman-prayagraj' => 'sangam-boat',
            'omkareshwar' => 'omkareshwar', 'trimbakeshwar' => 'trimbakeshwar', 'grishneshwar' => 'grishneshwar', 'tulja-bhavani' => 'tulja-bhavani', 'alopi-devi' => 'alopi-devi'];

        // Extra photos for the slider. Temples without two of their own also show a local or devotional scene.
        $galleries = [
            'kashi-vishwanath' => ['kashi-historic', 'aarti'],
            'mahakaleshwar-temple' => ['mahakal-lok', 'mahakal-lok-rath'],
            'omkareshwar' => ['omkareshwar-2', 'omkareshwar-3'],
            'trimbakeshwar' => ['trimbakeshwar-2', 'trimbakeshwar-3'],
            'grishneshwar' => ['grishneshwar-2', 'temple-bell'],
            'tulja-bhavani' => ['tulja-bhavani-2', 'tulja-bhavani-3'],
            'alopi-devi' => ['alopi-devi-2', 'temple-bell'],
            'bade-hanuman-prayagraj' => ['sangam', 'temple-bell'],
            'veni-madhav' => ['sangam', 'aarti'],
        ];

        foreach ($temples as $slug => [$name, $city, $state, $deityId, $categoryId, $kumbh, $about, $title, $items]) {
            $image = isset($images[$slug]) ? "images/photos/{$images[$slug]}.webp" : null;
            $temple = M\Temple::firstOrCreate(['slug' => $slug], ['name' => $name, 'city' => $city, 'state' => $state, 'deity_id' => $deityId,
                'temple_category_id' => $categoryId, 'in_kumbh' => $kumbh, 'is_featured' => true, 'image' => $image, 'excerpt' => $about]);
            if (str_starts_with((string) $temple->excerpt, 'Sample entry')) {
                $temple->update(['excerpt' => $about]);
            }

            // Fill in photos on records that still have none; a photo chosen in admin is kept.
            if ($image && ! $temple->image) {
                $temple->update(['image' => $image]);
            }

            $service = M\Service::firstOrCreate(['slug' => Str::slug($title)], ['type' => 'chadhava', 'title' => $title, 'temple_id' => $temple->id,
                'excerpt' => "Offer chadhava at {$name}, {$city}, in your name and gotra with sankalp.",
                'description' => "<p>{$about}</p><p>Your name and gotra are taken in the sankalp and the offering is made on the day you choose.</p>",
                'image' => $image ?? 'images/photos/temple-bell.webp', 'requires_date' => true, 'advance_days' => 2, 'is_featured' => true]);
            if ($image && $service->image === 'images/photos/temple-bell.webp') {
                $service->update(['image' => $image]);
            }
            $gallery = array_map(fn ($photo) => "images/photos/{$photo}.webp", $galleries[$slug]);
            foreach ([$temple, $service] as $record) {
                if (! $record->gallery) {
                    $record->forceFill(['gallery' => $gallery])->save();
                }
            }
            if (! $service->wasRecentlyCreated) {
                continue;
            }
            foreach ([['Individual', 251, 1, 1], ['Couple', 501, 2, 2], ['Family', 1001, 4, 12]] as $i => [$package, $price, $min, $max]) {
                $service->packages()->create(['name' => $package, 'price' => $price, 'min_members' => $min, 'max_members' => $max, 'description' => $items, 'sort_order' => $i]);
            }
            foreach ([['Deep Daan', 'A diya lit in your name', 101], ['Gau Seva', 'Fodder for cows', 151], ['Annadan', 'Food for devotees and the needy', 251]] as $i => [$addon, $note, $price]) {
                $service->addons()->create(['name' => $addon, 'description' => $note, 'price' => $price, 'sort_order' => $i]);
            }
        }
        // The first sample listing is superseded by the Kashi Vishwanath chadhava.
        M\Service::where('slug', 'bel-patra-offering')->where('excerpt', 'like', 'Sample listing%')->update(['is_active' => false]);
        PageCache::flush();
    }
}
