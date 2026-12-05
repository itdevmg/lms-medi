<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Hanya rute umum yang tidak dimiliki oleh modul mana pun.
| Seluruh rute domain didaftarkan oleh modulnya masing-masing di app/Modules.
|
*/

Route::get('/', function () {
    return redirect()->route('login');
});
