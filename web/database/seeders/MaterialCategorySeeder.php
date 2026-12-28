<?php

namespace Database\Seeders;

use App\Models\MaterialCategory;
use Illuminate\Database\Seeder;

class MaterialCategorySeeder extends Seeder
{
    /**
     * @var list<array{name: string, slug: string, description: string, children: list<array{name: string, slug: string, description: string}>}>
     */
    public const CATALOG = [
        [
            'name' => 'Textiles',
            'slug' => 'textiles',
            'description' => 'Yarn, fabric, fibre, and cutting waste from textile production.',
            'children' => [
                ['name' => 'Cotton', 'slug' => 'cotton', 'description' => 'Cotton fibre, yarn, fabric, and cutting waste.'],
                ['name' => 'Polyester', 'slug' => 'polyester', 'description' => 'Polyester yarn, fabric, and fibre surplus.'],
                ['name' => 'Denim', 'slug' => 'denim', 'description' => 'Denim fabric, remnants, and cutting waste.'],
                ['name' => 'Yarn and thread', 'slug' => 'yarn-and-thread', 'description' => 'Surplus yarn cones, sewing thread, and related lots.'],
            ],
        ],
        [
            'name' => 'Plastics',
            'slug' => 'plastics',
            'description' => 'Post-industrial plastic scrap, flakes, and regrind.',
            'children' => [
                ['name' => 'PET', 'slug' => 'pet', 'description' => 'PET bottles, flakes, and preform scrap.'],
                ['name' => 'HDPE', 'slug' => 'hdpe', 'description' => 'HDPE drums, crates, flakes, and regrind.'],
                ['name' => 'Polypropylene', 'slug' => 'polypropylene', 'description' => 'PP bags, crates, and production scrap.'],
            ],
        ],
        [
            'name' => 'Metals',
            'slug' => 'metals',
            'description' => 'Ferrous and non-ferrous metal surplus and scrap.',
            'children' => [
                ['name' => 'Steel', 'slug' => 'steel', 'description' => 'Steel offcuts, sheet, and production scrap.'],
                ['name' => 'Aluminium', 'slug' => 'aluminium', 'description' => 'Aluminium sheet, extrusion, and scrap.'],
                ['name' => 'Copper', 'slug' => 'copper', 'description' => 'Copper wire, sheet, and clean scrap.'],
            ],
        ],
        [
            'name' => 'Paper and packaging',
            'slug' => 'paper-and-packaging',
            'description' => 'Cardboard, paper, cores, and packaging surplus.',
            'children' => [
                ['name' => 'Cardboard', 'slug' => 'cardboard', 'description' => 'Corrugated boxes, sheets, and cores.'],
                ['name' => 'Paper', 'slug' => 'paper', 'description' => 'Office, kraft, and industrial paper surplus.'],
            ],
        ],
        [
            'name' => 'Wood',
            'slug' => 'wood',
            'description' => 'Pallets, timber offcuts, and wood packaging.',
            'children' => [
                ['name' => 'Pallets', 'slug' => 'pallets', 'description' => 'Used and surplus wooden pallets.'],
                ['name' => 'Timber offcuts', 'slug' => 'timber-offcuts', 'description' => 'Timber remnants and production offcuts.'],
            ],
        ],
        [
            'name' => 'Leather',
            'slug' => 'leather',
            'description' => 'Leather hides, splits, and cutting waste.',
            'children' => [
                ['name' => 'Leather offcuts', 'slug' => 'leather-offcuts', 'description' => 'Leather remnants and production offcuts.'],
            ],
        ],
        [
            'name' => 'Rubber',
            'slug' => 'rubber',
            'description' => 'Natural and synthetic rubber surplus and scrap.',
            'children' => [
                ['name' => 'Rubber scrap', 'slug' => 'rubber-scrap', 'description' => 'Rubber offcuts, crumb, and production scrap.'],
            ],
        ],
    ];

    public function run(): void
    {
        foreach (self::CATALOG as $parentData) {
            $parent = MaterialCategory::query()->updateOrCreate(
                ['slug' => $parentData['slug']],
                [
                    'name' => $parentData['name'],
                    'parent_id' => null,
                    'description' => $parentData['description'],
                ],
            );

            foreach ($parentData['children'] as $childData) {
                MaterialCategory::query()->updateOrCreate(
                    ['slug' => $childData['slug']],
                    [
                        'name' => $childData['name'],
                        'parent_id' => $parent->id,
                        'description' => $childData['description'],
                    ],
                );
            }
        }
    }
}
