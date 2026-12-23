<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class AlgeriaTerritorySeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            // The order matters: the dairas need the wilayas, and the communes need both.
            foreach (['wilayas' => 'code', 'dairas' => 'id', 'communes' => 'id'] as $table => $key) {
                $rows = File::json(database_path("data/algeria-$table.json"));
                foreach (array_chunk($rows, 500) as $chunk) {
                    DB::table($table)->upsert($chunk, [$key]);
                }
            }
        });
    }
}
