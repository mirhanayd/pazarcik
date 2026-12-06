<?php

declare(strict_types=1);

namespace Modules\Kktc\Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use Modules\Category\Models\Category;

class KktcCategorySeeder extends Seeder
{
    public function run(): void
    {
        $tree = require module_path('Kktc', 'Data/categories.php');
        $keepIds = [];

        foreach ($tree as $index => $data) {
            $parent = Category::query()->updateOrCreate(
                ['slug' => $data['slug']],
                [
                    'name' => $data['name'],
                    'icon' => $data['icon'],
                    'parent_id' => null,
                    'level' => 0,
                    'sort_order' => $index,
                    'is_active' => true,
                ],
            );
            $keepIds[] = (int) $parent->getKey();

            foreach ($data['children'] as $childIndex => $childName) {
                $child = Category::query()->updateOrCreate(
                    ['slug' => $data['slug'].'-'.Str::slug($childName)],
                    [
                        'name' => $childName,
                        'parent_id' => $parent->getKey(),
                        'level' => 1,
                        'sort_order' => $childIndex,
                        'is_active' => true,
                    ],
                );
                $keepIds[] = (int) $child->getKey();
            }
        }

        Category::query()->whereNotIn('id', $keepIds)->update(['is_active' => false]);
    }
}
