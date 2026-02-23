<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CitySeeder extends Seeder
{
    public function run(): void
    {
        DB::table('cities')->insert([
            ['name_ku' => 'هەولێر', 'name_ar' => 'أربيل', 'name_en' => 'Erbil', 'lat' => 36.1912000, 'lng' => 44.0094000, 'is_active' => true],
            ['name_ku' => 'سلێمانی', 'name_ar' => 'السليمانية', 'name_en' => 'Sulaymaniyah', 'lat' => 35.5570000, 'lng' => 45.4351000, 'is_active' => true],
            ['name_ku' => 'دهۆك', 'name_ar' => 'دهوك', 'name_en' => 'Duhok', 'lat' => 36.8672000, 'lng' => 43.0045000, 'is_active' => true],
            ['name_ku' => 'هەڵەبجە', 'name_ar' => 'حلبجة', 'name_en' => 'Halabja', 'lat' => 35.1787000, 'lng' => 45.9864000, 'is_active' => true],
            ['name_ku' => 'زاخۆ', 'name_ar' => 'زاخو', 'name_en' => 'Zakho', 'lat' => 37.1436000, 'lng' => 42.6872000, 'is_active' => true],
            ['name_ku' => 'سۆران', 'name_ar' => 'سوران', 'name_en' => 'Soran', 'lat' => 36.6528000, 'lng' => 44.5431000, 'is_active' => true],
            ['name_ku' => 'كۆیە', 'name_ar' => 'كويسنجق', 'name_en' => 'Koya', 'lat' => 36.0833000, 'lng' => 44.6333000, 'is_active' => true],
            ['name_ku' => 'رانیە', 'name_ar' => 'رانية', 'name_en' => 'Ranya', 'lat' => 36.2567000, 'lng' => 44.8833000, 'is_active' => true],
        ]);
    }
}
