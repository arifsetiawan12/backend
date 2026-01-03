<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\KasController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// =========================
// QUICK HEALTH CHECK
// =========================
Route::get('ping', function () {
    return response()->json(['status' => 'ok']);
});

// =========================
// AUTH TANPA TOKEN
// =========================
Route::post('register', [AuthController::class, 'register']);
Route::post('login', [AuthController::class, 'login']);

// =========================
// AUTH DENGAN TOKEN
// =========================
Route::middleware('auth:sanctum')->group(function () {

    // data user login
    Route::get('/user', function (Request $request) {
        return $request->user();
    });

    // logout
    Route::post('logout', [AuthController::class, 'logout']);

    // data pengguna
    Route::get('data-pengguna', [AuthController::class, 'dataPengguna']);

    // ✅ GET SALDO USER
    Route::get('get-saldo', [AuthController::class, 'getSaldoUser']);

    // update user
    Route::put('update-user', [AuthController::class, 'updateUser']);

    // update photo
    Route::post('update-photo', [AuthController::class, 'updateUserPhoto']);

    
    // modern endpoints (hyphenated)
    Route::get('/kas-masuk/data', [KasController::class, 'getDataKasMasuk']);
    Route::post('/kas-masuk/insert', [KasController::class, 'insertDataKasMasuk']);
    Route::put('/kas-masuk/{notrans}', [KasController::class, 'updateDataKasMasuk']);
    Route::patch('/kas-masuk/{notrans}', [KasController::class, 'updateDataKasMasuk']);
    Route::delete('/kas-masuk/{notrans}', [KasController::class, 'deleteDataKasMasuk']);

    Route::get('/kas-keluar/data', [KasController::class, 'getDataKasKeluar']);
    Route::post('/kas-keluar/insert', [KasController::class, 'insertDataKasKeluar']);
    Route::put('/kas-keluar/{notrans}', [KasController::class, 'updateDataKasKeluar']);
    Route::patch('/kas-keluar/{notrans}', [KasController::class, 'updateDataKasKeluar']);
    Route::delete('/kas-keluar/{notrans}', [KasController::class, 'deleteDataKasKeluar']);

    // legacy compatibility endpoints (no hyphen)
    Route::get('kasmasuk/data', [KasController::class, 'getDataKasMasuk']);
    Route::post('kasmasuk', [KasController::class, 'insertDataKasMasuk']);
    Route::post('kasmasuk/create', [KasController::class, 'insertDataKasMasuk']);
    Route::put('kasmasuk/{notrans}/edit', [KasController::class, 'updateDataKasMasuk']);
    Route::delete('kasmasuk/{notrans}/delete', [KasController::class, 'deleteDataKasMasuk']);

    Route::get('kaskeluar/data', [KasController::class, 'getDataKasKeluar']);
    Route::post('kaskeluar', [KasController::class, 'insertDataKasKeluar']);
    Route::post('kaskeluar/create', [KasController::class, 'insertDataKasKeluar']);
    Route::put('kaskeluar/{notrans}/edit', [KasController::class, 'updateDataKasKeluar']);
    Route::delete('kaskeluar/{notrans}/delete', [KasController::class, 'deleteDataKasKeluar']);

    });




