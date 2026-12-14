<?php

use App\Http\Controllers\Admin\ConviteController;
use App\Http\Controllers\Admin\EmpresaController;
use App\Http\Controllers\Admin\UsuarioController;
use App\Http\Controllers\ConviteAceiteController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/login');

// Aceite de convite (link com validade, uso unico).
Route::middleware(['guest', 'throttle:10,1'])->group(function () {
    Route::get('/convite/{token}', [ConviteAceiteController::class, 'mostrar'])->name('convite.mostrar');
    Route::post('/convite/{token}', [ConviteAceiteController::class, 'aceitar'])->name('convite.aceitar');
});

Route::middleware(['auth', 'conta-ativa'])->get('/seguranca/2fa', fn () => view('seguranca.dois-fatores'))
    ->name('seguranca.2fa');

Route::middleware(['auth', 'conta-ativa', '2fa'])->group(function () {
    Route::get('/painel', fn () => view('painel'))->name('painel');

    Route::middleware('admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('empresas', [EmpresaController::class, 'index'])->name('empresas.index');
        Route::get('empresas/nova', [EmpresaController::class, 'create'])->name('empresas.create');
        Route::post('empresas', [EmpresaController::class, 'store'])->name('empresas.store');
        Route::get('empresas/{empresa}', [EmpresaController::class, 'show'])->name('empresas.show');
        Route::patch('empresas/{empresa}/ativa', [EmpresaController::class, 'alternarAtiva'])->name('empresas.ativa');
        Route::post('empresas/{empresa}/convites', [ConviteController::class, 'store'])->name('convites.store');
        Route::delete('convites/{convite}', [ConviteController::class, 'destroy'])->name('convites.destroy');
        Route::patch('usuarios/{usuario}/ativo', [UsuarioController::class, 'alternarAtivo'])->name('usuarios.ativo');
    });
});
