<?php

namespace Database\Seeders;

use App\Models as M;
use Illuminate\Database\Seeder;

/** Sample records for local testing only: php artisan db:seed --class=DemoSeeder */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->environment('production')) {
            $this->command?->error('Demo data is not allowed in production.');

            return;
        }
        $shiva = M\Deity::firstOrCreate(['slug' => 'shiva'], ['name' => 'Shiva', 'name_hi' => 'शिव']);
        $hanuman = M\Deity::firstOrCreate(['slug' => 'hanuman'], ['name' => 'Hanuman', 'name_hi' => 'हनुमान']);
        $category = M\TempleCategory::firstOrCreate(['slug' => 'jyotirlinga'], ['name' => 'Jyotirlinga']);

        $temple = fn (string $slug, array $data) => M\Temple::firstOrCreate(['slug' => $slug], $data + ['is_featured' => true]);
        $kashi = $temple('kashi-vishwanath', ['name' => 'Kashi Vishwanath', 'image' => 'images/photos/varanasi-aarti.webp', 'city' => 'Varanasi', 'state' => 'Uttar Pradesh', 'deity_id' => $shiva->id, 'temple_category_id' => $category->id, 'excerpt' => 'Sample entry: one of the most revered Shiva temples, on the bank of the Ganga.']);
        $temple('mahakaleshwar-temple', ['name' => 'Mahakaleshwar Temple', 'image' => 'images/photos/mahakaleshwar.webp', 'city' => 'Ujjain', 'state' => 'Madhya Pradesh', 'deity_id' => $shiva->id, 'temple_category_id' => $category->id, 'excerpt' => 'Sample entry: the Jyotirlinga of Ujjain, known for Bhasma Aarti.']);
        $bade = $temple('bade-hanuman-prayagraj', ['name' => 'Bade Hanuman Mandir', 'image' => 'images/photos/sangam-boat.webp', 'city' => 'Prayagraj', 'state' => 'Uttar Pradesh', 'deity_id' => $hanuman->id, 'in_kumbh' => true, 'excerpt' => 'Sample entry: the reclining Hanuman temple near the Sangam.']);

        $service = function (string $type, string $slug, string $title, ?int $templeId, array $packages, array $extra = []) {
            $s = M\Service::firstOrCreate(['slug' => $slug], $extra + ['image' => $type === 'kumbh' ? 'images/photos/sangam-boat.webp' : 'images/photos/temple-bell.webp', 'type' => $type, 'title' => $title, 'temple_id' => $templeId, 'excerpt' => 'Sample listing. Edit or delete it from the admin panel.', 'is_featured' => true]);
            if ($s->wasRecentlyCreated) {
                foreach ($packages as $i => [$name, $price, $members]) {
                    $s->packages()->create(['name' => $name, 'price' => $price, 'max_members' => $members, 'sort_order' => $i]);
                }
            }
        };
        $service('puja', 'rudrabhishek', 'Rudrabhishek Puja', $kashi->id, [['Individual', 1100, 1], ['Family', 2100, 4]], ['duration' => '45 minutes']);
        $service('chadhava', 'bel-patra-offering', 'Bel Patra Offering', $kashi->id, [['11 Bel Patra', 151, 1], ['108 Bel Patra', 501, 1]], ['allows_quantity' => true, 'requires_date' => false]);
        $service('kumbh', 'sangam-sankalp-seva', 'Sangam Sankalp Seva', $bade->id, [['Sankalp', 501, 1], ['Family Sankalp', 1101, 5]]);

        M\DonationCampaign::firstOrCreate(['slug' => 'annadan-seva'], ['title' => 'Annadan Seva', 'image' => 'images/photos/varanasi-aarti.webp', 'category' => 'annadan', 'excerpt' => 'Sample campaign: meals for pilgrims and the needy.', 'suggested_amounts' => [251, 501, 1100, 2100], 'is_featured' => true]);
    }
}
