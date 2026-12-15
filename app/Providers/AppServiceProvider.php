<?php

namespace App\Providers;

use App\Models\User;
use App\Support\Permissoes;
use App\View\Composers\LayoutComposer;
use Illuminate\Support\Facades\Gate;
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
        // Uma permissao = um Gate. Uso: can:itens.ver nas rotas, @can e authorize() no codigo.
        foreach (Permissoes::codigos() as $codigo) {
            Gate::define($codigo, fn (User $usuario) => $usuario->temPermissao($codigo));
        }

        View::composer('layouts.app', LayoutComposer::class);
    }
}
