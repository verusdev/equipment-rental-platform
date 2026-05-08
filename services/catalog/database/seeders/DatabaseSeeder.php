<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Equipment;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $powerTools = Category::create(['name' => 'Power Tools', 'slug' => 'power-tools']);
        $handTools = Category::create(['name' => 'Hand Tools', 'slug' => 'hand-tools']);

        Equipment::create([
            'category_id' => $powerTools->id,
            'name' => 'Cordless Drill',
            'slug' => 'cordless-drill',
            'description' => '18V cordless drill with battery',
            'price_per_hour' => 15.00,
            'status' => 'available',
            'specs' => ['voltage' => '18V', 'weight' => '1.5kg'],
        ]);

        Equipment::create([
            'category_id' => $handTools->id,
            'name' => 'Claw Hammer',
            'slug' => 'claw-hammer',
            'description' => 'Standard claw hammer',
            'price_per_hour' => 3.00,
            'status' => 'available',
            'specs' => ['weight' => '0.5kg'],
        ]);
    }
}
