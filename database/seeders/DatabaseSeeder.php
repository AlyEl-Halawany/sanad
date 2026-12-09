<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            DeskSeeder::class,
            KnowledgeBaseSeeder::class,
            ConversationSeeder::class,
            DraftSeeder::class,
        ]);
    }
}
