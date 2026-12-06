<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * `php artisan db:seed` mengisi data contoh (dummy).
     * Untuk pemakaian sungguhan, jangan jalankan seeder; buat admin dengan `php artisan bimbel:admin`.
     */
    public function run(): void
    {
        $this->call(DemoSeeder::class);
    }
}
