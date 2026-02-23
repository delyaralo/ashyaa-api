<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['icon' => '📱', 'name_ku' => 'ئامێری ئەلەکترۆنی', 'name_ar' => 'إلكترونيات', 'name_en' => 'Electronics', 'slug' => 'electronics', 'sort_order' => 1],
            ['icon' => '🛋', 'name_ku' => 'ناوماڵ', 'name_ar' => 'أثاث', 'name_en' => 'Furniture', 'slug' => 'furniture', 'sort_order' => 2],
            ['icon' => '🚗', 'name_ku' => 'ئۆتۆمبێل', 'name_ar' => 'سيارات', 'name_en' => 'Vehicles', 'slug' => 'vehicles', 'sort_order' => 3],
            ['icon' => '👕', 'name_ku' => 'جل و بەرگ', 'name_ar' => 'ملابس', 'name_en' => 'Clothing', 'slug' => 'clothing', 'sort_order' => 4],
            ['icon' => '🏠', 'name_ku' => 'ئامێری ماڵەوە', 'name_ar' => 'أجهزة منزلية', 'name_en' => 'Home Appliances', 'slug' => 'home_appliances', 'sort_order' => 5],
            ['icon' => '⚽', 'name_ku' => 'وەرزش', 'name_ar' => 'رياضة', 'name_en' => 'Sports', 'slug' => 'sports', 'sort_order' => 6],
            ['icon' => '👶', 'name_ku' => 'منداڵان و ساوا', 'name_ar' => 'أطفال', 'name_en' => 'Baby & Kids', 'slug' => 'baby_kids', 'sort_order' => 7],
            ['icon' => '📚', 'name_ku' => 'کتێب', 'name_ar' => 'كتب', 'name_en' => 'Books', 'slug' => 'books', 'sort_order' => 8],
            ['icon' => '💍', 'name_ku' => 'زێڕو زێوەر', 'name_ar' => 'مجوهرات', 'name_en' => 'Jewelry', 'slug' => 'jewelry', 'sort_order' => 9],
            ['icon' => '📦', 'name_ku' => 'هیتر', 'name_ar' => 'أخرى', 'name_en' => 'Other', 'slug' => 'other', 'sort_order' => 10],
        ];

        foreach ($categories as $category) {
            DB::table('categories')->insert(array_merge($category, [
                'parent_id' => null,
                'is_active' => true,
            ]));
        }
    }
}
