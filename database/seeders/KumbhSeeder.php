<?php

namespace Database\Seeders;

use App\Models as M;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/** Haridwar temples and draft bathing dates for Ardh Kumbh 2027. Safe to re-run. */
class KumbhSeeder extends Seeder
{
    public function run(): void
    {
        $this->temples();
        $this->dates();
    }

    private function temples(): void
    {
        $deity = fn (string $name, string $hindi) => M\Deity::firstOrCreate(['slug' => Str::slug($name)], ['name' => $name, 'name_hi' => $hindi])->id;
        $devi = $deity('Devi', 'देवी');
        $shiva = $deity('Shiva', 'शिव');

        foreach ([
            'mansa-devi-haridwar' => ['Mansa Devi Temple', $devi, 'The hilltop shrine of Maa Mansa Devi on Bilwa Parvat, overlooking Haridwar.'],
            'chandi-devi-haridwar' => ['Chandi Devi Temple', $devi, 'The shrine of Maa Chandi on Neel Parvat, on the far bank of the Ganga.'],
            'maya-devi-haridwar' => ['Maya Devi Temple', $devi, 'An ancient Shakti shrine and the presiding deity of Haridwar.'],
            'daksheshwar-mahadev' => ['Daksheshwar Mahadev', $shiva, 'The Shiva temple of Kankhal, linked with the story of Daksha and Sati.'],
        ] as $slug => [$name, $deityId, $about]) {
            M\Temple::firstOrCreate(['slug' => $slug], ['name' => $name, 'city' => 'Haridwar', 'state' => 'Uttarakhand', 'deity_id' => $deityId, 'in_kumbh' => true, 'excerpt' => $about]);
        }
    }

    /**
     * Dates reported by a third party (uk08.in), not yet confirmed officially. They stay hidden until an
     * admin adds the official source and marks each one verified.
     */
    private function dates(): void
    {
        if (M\KumbhDate::exists()) {
            return;
        }
        foreach ([
            '2027-01-14' => 'Makar Sankranti Snan', '2027-02-06' => 'Mauni Amavasya Snan', '2027-02-11' => 'Basant Panchami Snan',
            '2027-02-20' => 'Magh Purnima Snan', '2027-03-06' => 'Maha Shivratri Amrit Snan', '2027-03-08' => 'Somvati Amavasya Amrit Snan',
            '2027-03-15' => 'Dev Doli Snan', '2027-04-07' => 'Nav Samvatsar Snan', '2027-04-14' => 'Mesha Sankranti (Baisakhi) Amrit Snan',
            '2027-04-15' => 'Ram Navami Snan', '2027-04-20' => 'Chaitra Purnima Snan',
        ] as $date => $title) {
            M\KumbhDate::create(['title' => $title, 'date' => $date, 'kind' => 'snan', 'is_verified' => false,
                'description' => 'Draft from a third-party listing. Confirm against the official Mela notification before verifying.']);
        }
    }
}
