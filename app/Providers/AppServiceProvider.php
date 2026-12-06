<?php

namespace App\Providers;

use App\Models\Pengaturan;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Carbon::setLocale('id');

        // $bimbel tersedia di semua view: nama, logo, alamat, dll. dari menu Pengaturan.
        View::composer('*', function ($view) {
            if (! array_key_exists('bimbel', $view->getData())) {
                $view->with('bimbel', Pengaturan::aktif());
            }
        });
    }
}
