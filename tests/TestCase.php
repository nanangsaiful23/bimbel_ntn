<?php

namespace Tests;

use App\Models\Pengaturan;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        // Pengaturan disimpan di variabel statis; tanpa ini perubahan dari tes sebelumnya ikut terbawa.
        Pengaturan::lupakanCache();
        parent::setUp();
    }
}
