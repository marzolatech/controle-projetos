<?php

use App\Http\Controllers\Admin\ConviteController;
use App\Http\Controllers\Admin\EmpresaController;
use App\Http\Controllers\Admin\UsuarioController;
use App\Http\Controllers\ConviteAceiteController;
use App\Http\Controllers\Empresa\CargoController;
use App\Http\Controllers\Empresa\EquipeController;
use App\Http\Controllers\Empresa\SegmentoController;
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

    // Equipe, cargos e permissoes da propria empresa (negar por padrao: cada rota exige a permissao).
    Route::prefix('equipe')->name('equipe.')->group(function () {
        Route::get('/', [EquipeController::class, 'index'])->middleware('can:usuarios.ver')->name('index');
        Route::post('convites', [EquipeController::class, 'convidar'])->middleware('can:usuarios.convidar')->name('convidar');
        Route::delete('convites/{convite}', [EquipeController::class, 'revogarConvite'])->middleware('can:usuarios.convidar')->name('convites.destroy');

        Route::middleware('can:usuarios.gerenciar')->group(function () {
            Route::get('usuarios/{usuario}/editar', [EquipeController::class, 'editar'])->middleware('password.confirm')->name('usuarios.editar');
            Route::put('usuarios/{usuario}', [EquipeController::class, 'atualizar'])->middleware('password.confirm')->name('usuarios.atualizar');
            Route::patch('usuarios/{usuario}/ativo', [EquipeController::class, 'alternarAtivo'])->name('usuarios.ativo');

            Route::get('cargos/novo', [CargoController::class, 'create'])->middleware('password.confirm')->name('cargos.create');
            Route::post('cargos', [CargoController::class, 'store'])->middleware('password.confirm')->name('cargos.store');
            Route::get('cargos/{cargo}/editar', [CargoController::class, 'edit'])->middleware('password.confirm')->name('cargos.edit');
            Route::put('cargos/{cargo}', [CargoController::class, 'update'])->middleware('password.confirm')->name('cargos.update');
            Route::delete('cargos/{cargo}', [CargoController::class, 'destroy'])->middleware('password.confirm')->name('cargos.destroy');
        });

        Route::get('cargos', [CargoController::class, 'index'])->middleware('can:usuarios.ver')->name('cargos.index');
    });

    Route::prefix('configuracoes')->name('configuracoes.')->group(function () {
        Route::get('segmentos', [SegmentoController::class, 'index'])->middleware('can:configuracoes.ver')->name('segmentos.index');
        Route::put('segmentos/{segmento}', [SegmentoController::class, 'update'])->middleware(['can:configuracoes.alterar', 'password.confirm'])->name('segmentos.update');
    });
});
