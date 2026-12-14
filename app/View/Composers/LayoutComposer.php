<?php

namespace App\View\Composers;

use App\Models\ItemRevisao;
use App\Support\Navegacao;
use Illuminate\View\View;

class LayoutComposer
{
    public function compose(View $view): void
    {
        $usuario = auth()->user();
        if (! $usuario) {
            return;
        }

        $pendentes = $usuario->empresa_id && $usuario->can('itens.liberar')
            ? ItemRevisao::where('status', 'em_revisao')->count()
            : 0;

        $view->with(['navegacao' => Navegacao::para($usuario), 'pendentesLiberacao' => $pendentes]);
    }
}
