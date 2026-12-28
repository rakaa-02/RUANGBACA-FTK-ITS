<?php

namespace App\Providers;

use App\Models\Akun;
use Carbon\Carbon;
use Illuminate\Support\Facades\View;
use Illuminate\Pagination\Paginator;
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
        Paginator::defaultView('pagination.biru');

        // saran departemen/fakultas untuk tab "Daftar" pada modal
        View::composer('partials.modal-masuk', fn ($view) => $view->with(
            'daftarFakultas', Akun::query()->distinct()->orderBy('Fakultas')->pluck('Fakultas')
        ));
    }
}
