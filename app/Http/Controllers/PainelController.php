<?php

namespace App\Http\Controllers;

use App\Models\Auditoria;
use App\Models\Empresa;
use App\Models\Item;
use App\Models\ItemRevisao;
use App\Models\Projeto;
use App\Models\User;
use App\Support\RotulosAuditoria;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PainelController extends Controller
{
    private const SEMANAS = 8;

    public function __invoke(Request $request): View
    {
        $usuario = $request->user();
        $kpis = [];
        $dados = ['recentes' => collect(), 'pendentes' => collect(), 'porTipo' => [], 'atividades' => []];

        if ($usuario->is_admin) {
            $kpis[] = ['titulo' => 'Empresas', 'valor' => Empresa::count(), 'detalhe' => Empresa::where('ativa', true)->count().' ativas', 'link' => route('admin.empresas.index')];
            $kpis[] = ['titulo' => 'Usuários ativos', 'valor' => User::whereNotNull('empresa_id')->where('ativo', true)->count(), 'detalhe' => 'limite de '.Empresa::LIMITE_USUARIOS.' por empresa', 'link' => route('admin.empresas.index')];
        }

        if ($usuario->empresa_id) {
            if ($usuario->can('projetos.ver')) {
                $porFase = array_fill(0, Projeto::FASE_MAXIMA + 1, 0);
                foreach (Projeto::selectRaw('fase_atual, count(*) as total')->groupBy('fase_atual')->get() as $linha) {
                    $porFase[(int) $linha->fase_atual] = (int) $linha->total;
                }
                $total = array_sum($porFase);
                $kpis[] = [
                    'titulo' => 'Projetos', 'valor' => $total, 'link' => route('projetos.index'),
                    'detalhe' => ($total - $porFase[Projeto::FASE_MAXIMA]).' em desenvolvimento',
                    'grafico' => ['tipo' => 'barras', 'valores' => $porFase],
                ];
                $dados['recentes'] = Projeto::orderByDesc('id')->limit(6)->get();
            }

            if ($usuario->can('itens.ver')) {
                $totalItens = Item::count();
                $comLiberada = ItemRevisao::where('status', 'liberada')->distinct()->count('item_id');
                $semanas = $this->liberacoesPorSemana();
                $liberadas = ItemRevisao::where('status', 'liberada')->count();
                $abertas = ItemRevisao::whereIn('status', ['rascunho', 'em_revisao'])->count();

                $kpis[] = [
                    'titulo' => 'Itens', 'valor' => $totalItens, 'link' => route('itens.index'),
                    'detalhe' => $comLiberada.' com revisão liberada',
                    'grafico' => ['tipo' => 'medidor', 'percentual' => $totalItens ? round($comLiberada / $totalItens * 100) : 0],
                ];
                $kpis[] = [
                    'titulo' => 'Revisões liberadas', 'valor' => $liberadas, 'link' => route('itens.index'),
                    'detalhe' => 'últimas '.self::SEMANAS.' semanas',
                    'grafico' => ['tipo' => 'linha', 'valores' => $semanas],
                ];
                $kpis[] = [
                    'titulo' => 'Revisões em aberto', 'valor' => $abertas, 'link' => route('itens.index'),
                    'detalhe' => $abertas ? 'rascunhos e em análise' : 'tudo liberado',
                    'etiqueta' => $abertas ? ['texto' => 'Pendente', 'ok' => false] : ['texto' => 'Em dia', 'ok' => true],
                ];

                foreach (Item::selectRaw('tipo, count(*) as total')->groupBy('tipo')->orderByDesc('total')->get() as $linha) {
                    $dados['porTipo'][] = ['rotulo' => config('engenharia.tipos_item')[$linha->tipo] ?? $linha->tipo, 'total' => (int) $linha->total];
                }

                if ($usuario->can('itens.liberar')) {
                    $dados['pendentes'] = ItemRevisao::with('item')->where('status', 'em_revisao')->orderBy('enviado_em')->limit(8)->get();
                }
            }

            if ($usuario->can('auditoria.ver')) {
                $registros = Auditoria::where('empresa_id', $usuario->empresa_id)->where('acao', '!=', 'login_falhou')->orderByDesc('id')->limit(8)->get();
                $nomes = User::whereIn('id', $registros->pluck('user_id')->filter())->pluck('name', 'id');
                $dados['atividades'] = $registros->map(fn ($r) => [
                    'texto' => RotulosAuditoria::de($r->acao),
                    'quem' => $nomes[$r->user_id] ?? 'Sistema',
                    'quando' => $r->criado_em->timezone('America/Sao_Paulo')->format('d/m H:i'),
                ])->all();
            }
        }

        return view('painel', ['kpis' => $kpis] + $dados);
    }

    /** @return list<int> liberacoes por semana, da mais antiga para a mais recente */
    private function liberacoesPorSemana(): array
    {
        $semanas = array_fill(0, self::SEMANAS, 0);
        $inicio = now()->startOfDay()->subDays(self::SEMANAS * 7 - 1);

        foreach (ItemRevisao::whereNotNull('liberado_em')->where('liberado_em', '>=', $inicio)->pluck('liberado_em') as $quando) {
            $indice = (int) floor($inicio->diffInDays($quando->copy()->startOfDay()) / 7);
            $semanas[min(self::SEMANAS - 1, max(0, $indice))]++;
        }

        return $semanas;
    }
}
