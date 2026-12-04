<?php

namespace Database\Seeders;

use App\Models\Tag;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class TagSeeder extends Seeder
{
    public function run(): void
    {
        $tags = [
            ['name' => 'billing', 'color' => 'emerald'],
            ['name' => 'hardware', 'color' => 'blue'],
            ['name' => 'network', 'color' => 'indigo'],
            ['name' => 'account-access', 'color' => 'amber'],
            ['name' => 'refund', 'color' => 'emerald'],
            ['name' => 'escalation', 'color' => 'red'],
            ['name' => 'vip', 'color' => 'violet'],
            ['name' => 'onboarding', 'color' => 'sky'],
        ];

        foreach ($tags as $tag) {
            Tag::query()->updateOrCreate(
                ['slug' => Str::slug($tag['name'])],
                ['name' => $tag['name'], 'color' => $tag['color']],
            );
        }
    }
}
