<?php

namespace App\Providers;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        View::composer('layouts.app', function ($view) {
            $stokCabangKritis = collect();

            if (Auth::check()) {
                $stokCabangKritis = DB::table('stok_bahan')
                    ->join('bahan_baku', 'bahan_baku.id_bahan', '=', 'stok_bahan.id_bahan')
                    ->join('cabang', 'cabang.id_cabang', '=', 'stok_bahan.id_cabang')
                    ->whereColumn('stok_bahan.jumlah_stok', '<=', 'stok_bahan.stok_minimum')
                    ->orderBy('cabang.nama_cabang')
                    ->orderBy('bahan_baku.nama_bahan')
                    ->select(
                        'stok_bahan.id_cabang',
                        'cabang.nama_cabang',
                        'bahan_baku.nama_bahan',
                        'bahan_baku.satuan',
                        'stok_bahan.jumlah_stok',
                        'stok_bahan.stok_minimum'
                    )
                    ->get();
            }

            $view->with('stokCabangKritis', $stokCabangKritis);
        });
    }
}
