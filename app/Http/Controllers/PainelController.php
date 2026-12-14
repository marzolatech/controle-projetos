<?php

namespace App\Http\Controllers;

use App\Models\Empresa;
use App\Models\Item;
use App\Models\ItemRevisao;
use App\Models\Projeto;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PainelController extends Controller
{
    public function __invoke(Request $request): View
    {
        $usuario = $request->user();
        $cartoes = [];
        $recentes = collect();
        $pendentes = collect();

        if ($usuario->is_admin) {
            $cartoes[] = ['rotulo' => 'Empresas', 'valor' => Empresa::count(), 'link' => route('admin.empresas.index')];
        }

        if ($usuario->empresa_id) {
            if ($usuario->can('projetos.ver')) {
                $cartoes[] = ['rotulo' => 'Projetos', 'valor' => Projeto::count(), 'link' => route('projetos.index')];
                $recentes = Projeto::orderByDesc('id')->limit(5)->get();
            }
            if ($usuario->can('itens.ver')) {
                $cartoes[] = ['rotulo' => 'Itens', 'valor' => Item::count(), 'link' => route('itens.index')];
                $cartoes[] = ['rotulo' => 'Revisões liberadas', 'valor' => ItemRevisao::where('status', 'liberada')->count(), 'link' => route('itens.index')];
                $cartoes[] = ['rotulo' => 'Rascunhos em aberto', 'valor' => ItemRevisao::where('status', 'rascunho')->count(), 'link' => route('itens.index')];
                if ($usuario->can('itens.liberar')) {
                    $pendentes = ItemRevisao::with('item')->where('status', 'em_revisao')->orderBy('enviado_em')->limit(10)->get();
                }
            }
        }

        return view('painel', compact('cartoes', 'recentes', 'pendentes'));
    }
}
