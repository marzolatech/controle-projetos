<?php

namespace App\Http\Controllers;

use App\Models\Auditoria;
use App\Models\Projeto;
use App\Models\User;
use Illuminate\View\View;

/** Linha do tempo do projeto, montada a partir da trilha de auditoria (que ninguem edita). */
class AtividadeController extends Controller
{
    /** @var array<string, string> */
    public const ROTULOS = [
        'projeto_criado' => 'Projeto criado',
        'projeto_editado' => 'Campo do projeto editado',
        'projeto_foto_alterada' => 'Foto do projeto alterada',
        'projeto_foto_removida' => 'Foto do projeto removida',
        'portao_decidido' => 'Fase decidida',
        'voto_de_fase' => 'Voto na aprovação de fase',
        'projeto_item_vinculado' => 'Item vinculado',
        'projeto_entregavel_alterado' => 'Entregável alterado',
        'projeto_vinculado' => 'Subprojeto vinculado',
        'tarefa_criada' => 'Tarefa criada',
        'tarefa_editada' => 'Tarefa editada',
        'tarefa_movida' => 'Tarefa movida no quadro',
        'tarefa_removida' => 'Tarefa removida',
        'tarefa_dependencia_criada' => 'Dependência criada',
        'tarefa_dependencia_removida' => 'Dependência removida',
        'linha_de_base_salva' => 'Linha de base salva',
        'aprovador_adicionado' => 'Aprovador adicionado ao fluxo',
        'aprovador_removido' => 'Aprovador removido do fluxo',
        'comentario_criado' => 'Comentário publicado',
        'comentario_removido' => 'Comentário removido',
        'horas_apontadas' => 'Horas apontadas',
        'horas_removidas' => 'Apontamento removido',
    ];

    public function index(Projeto $projeto): View
    {
        $eventos = Auditoria::where('empresa_id', $projeto->empresa_id)
            ->where('alvo_tipo', 'Projeto')->where('alvo_id', $projeto->id)
            ->orderByDesc('id')->paginate(30);

        $nomes = User::whereIn('id', $eventos->pluck('user_id')->filter()->unique())->pluck('name', 'id');

        return view('projetos.atividade', ['projeto' => $projeto, 'eventos' => $eventos, 'nomes' => $nomes, 'rotulos' => self::ROTULOS]);
    }

    /** Resumo curto e seguro dos dados do evento (sem parecer completo nem identificadores internos). */
    public static function detalhe(Auditoria $evento): string
    {
        $d = $evento->dados ?? [];
        $partes = [];
        foreach (['tarefa' => 'Tarefa', 'campo' => 'Campo', 'item' => 'Item', 'subprojeto' => 'Subprojeto', 'aprovador' => 'Aprovador'] as $chave => $rotulo) {
            if (isset($d[$chave]) && is_scalar($d[$chave])) {
                $partes[] = $rotulo.': '.$d[$chave];
            }
        }
        if (isset($d['de'], $d['para'])) {
            $partes[] = 'de '.$d['de'].' para '.$d['para'];
        }
        if (isset($d['decisao']) && is_string($d['decisao'])) {
            $partes[] = $d['decisao'];
        }

        return implode(' · ', $partes);
    }
}
