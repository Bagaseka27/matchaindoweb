<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\MenuController;
use App\Http\Controllers\Api\MidtransController;
use App\Http\Controllers\Api\StokController;
use App\Http\Controllers\Api\TransaksiController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Endpoint Publik (tanpa token)
|--------------------------------------------------------------------------
*/
Route::post('/login', [AuthController::class, 'login']);

// Midtrans Webhook — harus public, Midtrans server POST ke sini
Route::post('/midtrans/callback', [MidtransController::class, 'callback']);

/*
|--------------------------------------------------------------------------
| Endpoint Terproteksi
| Wajib kirim header: Authorization: Bearer <token>
|--------------------------------------------------------------------------
*/
Route::middleware('auth:sanctum')->group(function () {

    // Auth & profil
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/user-profile', fn (Request $request) => response()->json([
        'status' => true,
        'data' => $request->user(),
    ]));

    // Menu (read-only untuk barista)
    Route::get('/menus', [MenuController::class, 'index']);
    Route::get('/menus/{menu}', [MenuController::class, 'show']);

    // Stok
    Route::get('/stok', [StokController::class, 'index']);
    Route::put('/stok/{bahan}', [StokController::class, 'update'])->whereNumber('bahan');
    Route::get('/stok/cup', [StokController::class, 'cup']);

    // POS
    Route::get('/transaksi/dashboard', [TransaksiController::class, 'dashboard']);
    Route::get('/transaksi/riwayat', [TransaksiController::class, 'history']);
    Route::post('/transaksi/checkout', [TransaksiController::class, 'checkout']);

    // Cek status pembayaran Midtrans (untuk polling dari mobile)
    Route::get('/transaksi/payment-status/{orderId}', [MidtransController::class, 'status']);
});
