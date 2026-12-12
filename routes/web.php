<?php

use App\Http\Controllers\ConsultaController;
use App\Http\Controllers\SessaoController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function (): void {
    Route::get('/entrar', [SessaoController::class, 'create'])->name('login');
    Route::post('/entrar', [SessaoController::class, 'store'])
        ->middleware('throttle:8,1,entrar')
        ->name('sessao.entrar');
});

Route::middleware('auth')->group(function (): void {
    Route::view('/', 'inicio')->middleware('cache.headers:no_store')->name('inicio');
    Route::view('/compras', 'inicio')->middleware('cache.headers:no_store');
    Route::view('/compras/{id}', 'inicio')->whereNumber('id')->middleware('cache.headers:no_store');
    Route::view('/clientes', 'inicio')->middleware('cache.headers:no_store');
    Route::view('/produtos', 'inicio')->middleware('cache.headers:no_store');
    Route::view('/relatorios', 'inicio')->middleware('cache.headers:no_store');
    Route::get('/relatorios/pdf', [ConsultaController::class, 'exportarRelatorio']);
    Route::post('/sair', [SessaoController::class, 'destroy'])->name('sessao.sair');

    Route::prefix('consultas')->group(function (): void {
        Route::get('/compras', [ConsultaController::class, 'index']);
        Route::get('/compras/{compra}', [ConsultaController::class, 'show'])->whereNumber('compra');
        Route::get('/clientes', [ConsultaController::class, 'buscarClientes']);
        Route::get('/clientes/{cliente}', [ConsultaController::class, 'mostrarCliente'])->whereNumber('cliente');
        Route::get('/produtos', [ConsultaController::class, 'buscarProdutos']);
        Route::get('/indicadores', [ConsultaController::class, 'indicadores']);
    });
});
