<?php

namespace App\Http\Controllers;

use App\Models\Auditoria;
use App\Models\CampoProjeto;
use App\Models\Item;
use App\Models\Projeto;
use App\Models\ProjetoCampoValor;
use App\Models\ProjetoPortao;
use App\Models\User;
use App\Models\VisaoProjeto;
use App\Services\AprovacaoEtapas;
use App\Services\Imagens;
use App\Services\Sequencias;
use App\Services\VinculosProjeto;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;

class ProjetoController extends Controller
{
    public function index(Request $request): View
    {
        $visao = null;
        if ($request->filled('visao')) {
            $visao = VisaoProjeto::where('id', (int) $request->query('visao'))
                ->where(fn ($q) => $q->where('user_id', $request->user()->id)->orWhere('compartilhada', true))->first();
        }
        $campos = CampoProjeto::where('ativo', true)->orderBy('ordem')->get();
        $filtros = $visao ? $visao->filtros : self::filtrosDe($request->query(), $campos);

        $projetos = Projeto::with('responsavel')->orderBy('codigo')
            ->when($filtros['q'] ?? null, fn ($q, $t) => $q->where(fn ($w) => $w->where('nome', 'like', '%'.addcslashes($t, '%_\\').'%')->orWhere('codigo', 'like', '%'.addcslashes($t, '%_\\').'%')))
            ->when(isset($filtros['fase']), fn ($q) => $q->where('fase_atual', $filtros['fase']))
            ->when($filtros['responsavel'] ?? null, fn ($q, $r) => $q->where('responsavel_id', $r));
        foreach ($filtros['cp'] ?? [] as $campoId => $valor) {
            $campo = $campos->firstWhere('id', $campoId);
            if (! $campo) {
                continue;
            }
            $projetos->whereHas('valoresExtras', fn ($w) => $w->where('campo_id', $campoId)
                ->when($campo->tipo === 'texto', fn ($x) => $x->where('valor', 'like', '%'.addcslashes($valor, '%_\\').'%'), fn ($x) => $x->where('valor', $valor)));
        }

        return view('projetos.index', [
            'projetos' => $projetos->get(),
            'usuarios' => $this->usuarios($request),
            'campos' => $campos,
            'filtros' => $filtros,
            'filtrando' => (bool) array_filter($filtros, fn ($v) => $v !== null && $v !== [] && $v !== ''),
            'visaoAtual' => $visao,
            'visoes' => VisaoProjeto::where(fn ($q) => $q->where('user_id', $request->user()->id)->orWhere('compartilhada', true))->orderBy('nome')->get(),
        ]);
    }

    /**
     * Limpa os filtros vindos da URL ou do formulario: so valores conhecidos passam.
     *
     * @param  array<string, mixed>  $entrada
     * @return array{q: ?string, fase: ?int, responsavel: ?int, cp: array<int, string>}
     */
    public static function filtrosDe(array $entrada, $campos): array
    {
        $q = isset($entrada['q']) && is_string($entrada['q']) ? mb_substr(trim($entrada['q']), 0, 100) : null;
        $fase = isset($entrada['fase']) && is_scalar($entrada['fase']) && ctype_digit((string) $entrada['fase']) && (int) $entrada['fase'] <= Projeto::FASE_MAXIMA ? (int) $entrada['fase'] : null;
        $resp = isset($entrada['responsavel']) && is_scalar($entrada['responsavel']) && ctype_digit((string) $entrada['responsavel']) ? (int) $entrada['responsavel'] : null;

        $cp = [];
        foreach ((is_array($entrada['cp'] ?? null) ? $entrada['cp'] : []) as $id => $valor) {
            if (! is_scalar($valor) || trim((string) $valor) === '' || ! $campos->contains('id', (int) $id)) {
                continue;
            }
            $cp[(int) $id] = mb_substr(trim((string) $valor), 0, 100);
        }

        return ['q' => $q ?: null, 'fase' => $fase, 'responsavel' => $resp, 'cp' => $cp];
    }

    public function create(Request $request): View
    {
        return view('projetos.form', ['projeto' => new Projeto, 'usuarios' => $this->usuarios($request)]);
    }

    public function store(Request $request): RedirectResponse
    {
        $dados = $this->validar($request);

        $projeto = new Projeto(collect($dados)->only(['nome', 'descricao', 'inicio_previsto', 'fim_previsto'])->all());
        $projeto->empresa_id = $request->user()->empresa_id;
        $projeto->codigo = Sequencias::proximo($request->user()->empresa_id, 'projeto');
        $projeto->responsavel_id = $dados['responsavel_id'] ?? $request->user()->id;
        $projeto->criado_por = $request->user()->id;
        $projeto->fase_atual = 0;
        $projeto->save();

        Auditoria::registrar('projeto_criado', $projeto, ['codigo' => $projeto->codigo, 'nome' => $projeto->nome]);

        return redirect()->route('projetos.show', $projeto)->with('status', 'Projeto criado.');
    }

    public function show(Request $request, Projeto $projeto): View
    {
        return view('projetos.show', $this->dados($request, $projeto) + [
            'pendenciasDaFase' => VinculosProjeto::pendencias($projeto, $projeto->fase_atual + 1),
            'modo' => $projeto->empresa->modoDoSegmento('projeto_desenvolvimento'),
        ]);
    }

    public function estrutura(Request $request, Projeto $projeto): View
    {
        return view('projetos.estrutura', $this->dados($request, $projeto) + [
            'disponiveis' => Item::whereNotIn('id', $projeto->itens()->pluck('itens.id'))->orderBy('codigo')->get(),
        ]);
    }

    public function subprojetos(Request $request, Projeto $projeto): View
    {
        return view('projetos.subprojetos', $this->dados($request, $projeto) + [
            'candidatos' => Projeto::where('id', '!=', $projeto->id)
                ->whereNotIn('id', $projeto->vinculos()->pluck('subprojeto_id'))
                ->orderBy('codigo')->get(),
        ]);
    }

    public function historico(Request $request, Projeto $projeto): View
    {
        return view('projetos.historico', $this->dados($request, $projeto));
    }

    /** @return array<string, mixed> */
    private function dados(Request $request, Projeto $projeto): array
    {
        return [
            'projeto' => $projeto->load('responsavel', 'itens.revisoes', 'portoes.decididoPor', 'vinculos.subprojeto', 'vinculadoA.projeto'),
            'usuarios' => $this->usuarios($request),
            'camposExtras' => CampoProjeto::where('ativo', true)->orderBy('ordem')->get(),
            'valoresExtras' => $projeto->valoresExtras()->pluck('valor', 'campo_id'),
        ];
    }

    /** Edicao direta de um campo personalizado da empresa. */
    public function campoExtra(Request $request, Projeto $projeto, CampoProjeto $campo): JsonResponse
    {
        abort_unless($campo->ativo, 404);
        $regra = match ($campo->tipo) {
            'numero' => ['nullable', 'string', 'max:30', 'regex:/^-?\d+([.,]\d+)?$/'],
            'data' => ['nullable', 'date'],
            'lista', 'sim_nao' => ['nullable', Rule::in(array_keys($campo->escolhas()))],
            default => ['nullable', 'string', 'max:500'],
        };
        $valor = $request->merge(['valor' => $request->input('valor')])->validate(['valor' => $regra], [
            'valor.regex' => 'Informe um número (ex.: 12 ou 12,5).',
            'valor.in' => 'Escolha uma das opções.',
        ])['valor'] ?? null;
        $valor = $valor === null ? null : trim($valor);

        if ($valor === null || $valor === '') {
            ProjetoCampoValor::where('projeto_id', $projeto->id)->where('campo_id', $campo->id)->delete();
            $valor = null;
        } else {
            $registro = ProjetoCampoValor::firstOrNew(['projeto_id' => $projeto->id, 'campo_id' => $campo->id]);
            $registro->empresa_id = $projeto->empresa_id;
            $registro->valor = $valor;
            $registro->save();
        }
        Auditoria::registrar('projeto_editado', $projeto, ['codigo' => $projeto->codigo, 'campo' => $campo->nome]);

        return response()->json(['valor' => $valor, 'exibicao' => $campo->exibir($valor)]);
    }

    public function foto(Projeto $projeto)
    {
        return Imagens::resposta($projeto->foto_path);
    }

    public function salvarFoto(Request $request, Projeto $projeto): RedirectResponse
    {
        $request->validate(['foto' => ['required', 'file', 'mimes:jpg,jpeg,png,webp', 'max:5120']], [
            'foto.mimes' => 'Envie uma imagem JPG, PNG ou WebP.',
            'foto.max' => 'A foto deve ter no máximo 5 MB.',
        ]);

        try {
            $novo = Imagens::salvar($request->file('foto'), 'projetos/'.$projeto->empresa_id, 'projeto-'.$projeto->id.'-'.bin2hex(random_bytes(4)), 800);
        } catch (RuntimeException) {
            return back()->withErrors(['foto' => 'Não foi possível ler essa imagem. Tente outro arquivo.']);
        }

        Imagens::apagar($projeto->foto_path);
        $projeto->forceFill(['foto_path' => $novo])->save();
        Auditoria::registrar('projeto_foto_alterada', $projeto, ['codigo' => $projeto->codigo]);

        return back()->with('status', 'Foto do projeto atualizada.');
    }

    public function removerFoto(Projeto $projeto): RedirectResponse
    {
        Imagens::apagar($projeto->foto_path);
        $projeto->forceFill(['foto_path' => null])->save();
        Auditoria::registrar('projeto_foto_removida', $projeto, ['codigo' => $projeto->codigo]);

        return back()->with('status', 'Foto do projeto removida.');
    }

    /** Edicao direta de um campo (clicar, editar, salvar), respondendo em JSON para a tela atualizar sem recarregar. */
    public function campo(Request $request, Projeto $projeto, string $campo): JsonResponse
    {
        $regras = [
            'nome' => ['required', 'string', 'max:255'],
            'descricao' => ['nullable', 'string', 'max:5000'],
            'responsavel_id' => ['required', 'integer', Rule::exists('users', 'id')->where('empresa_id', $request->user()->empresa_id)->where('ativo', true)],
            'inicio_previsto' => ['nullable', 'date', ...($projeto->fim_previsto ? ['before_or_equal:'.$projeto->fim_previsto->format('Y-m-d')] : [])],
            'fim_previsto' => ['nullable', 'date', ...($projeto->inicio_previsto ? ['after_or_equal:'.$projeto->inicio_previsto->format('Y-m-d')] : [])],
        ];
        abort_unless(isset($regras[$campo]), 404);

        $valor = $request->merge([$campo => $request->input('valor')])->validate([$campo => $regras[$campo]])[$campo] ?? null;

        $projeto->forceFill([$campo => $valor])->save();
        $projeto->load('responsavel');
        Auditoria::registrar('projeto_editado', $projeto, ['codigo' => $projeto->codigo, 'campo' => $campo]);

        $exibicao = match ($campo) {
            'responsavel_id' => $projeto->responsavel?->name,
            'inicio_previsto' => $projeto->inicio_previsto?->format('d/m/Y'),
            'fim_previsto' => $projeto->fim_previsto?->format('d/m/Y'),
            default => $projeto->{$campo},
        };
        $bruto = match ($campo) {
            'inicio_previsto' => $projeto->inicio_previsto?->format('Y-m-d'),
            'fim_previsto' => $projeto->fim_previsto?->format('Y-m-d'),
            default => $projeto->{$campo},
        };

        return response()->json([
            'valor' => $bruto,
            'exibicao' => $exibicao,
            'titulo' => $campo === 'nome' ? $projeto->codigo.' · '.$projeto->nome : null,
        ]);
    }

    public function edit(Request $request, Projeto $projeto): View
    {
        return view('projetos.form', ['projeto' => $projeto, 'usuarios' => $this->usuarios($request)]);
    }

    public function update(Request $request, Projeto $projeto): RedirectResponse
    {
        $dados = $this->validar($request);

        $projeto->fill(collect($dados)->only(['nome', 'descricao', 'inicio_previsto', 'fim_previsto'])->all());
        $projeto->responsavel_id = $dados['responsavel_id'] ?? $projeto->responsavel_id;
        $projeto->save();

        Auditoria::registrar('projeto_editado', $projeto, ['codigo' => $projeto->codigo]);

        return redirect()->route('projetos.show', $projeto)->with('status', 'Projeto atualizado.');
    }

    public function decidirFase(Request $request, Projeto $projeto): RedirectResponse
    {
        $dados = $request->validate([
            'decisao' => ['required', Rule::in(['aprovar', 'devolver'])],
            'parecer' => ['nullable', 'string', 'max:2000'],
        ]);

        $modo = $projeto->empresa->modoDoSegmento('projeto_desenvolvimento');
        $parecer = trim((string) ($dados['parecer'] ?? ''));
        $avanca = $dados['decisao'] === 'aprovar';
        $para = $projeto->fase_atual + ($avanca ? 1 : -1);

        if ($para < 0 || $para > Projeto::FASE_MAXIMA) {
            return back()->withErrors(['fase' => $avanca ? 'O projeto já está na última fase.' : 'O projeto já está na primeira fase.']);
        }

        // Devolver sempre exige o motivo; aprovar exige parecer quando o segmento e obrigatorio.
        if (($avanca && $modo === 'obrigatorio' || ! $avanca) && mb_strlen($parecer) < 10) {
            return back()->withErrors(['parecer' => 'Registre o parecer da aprovação de fase (mínimo de 10 caracteres).'])->withInput();
        }

        // Fluxo em etapas (se o projeto tiver aprovadores): so quem esta na vez vota; a fase so muda quando
        // a ultima etapa fecha (ou quando alguem devolve).
        $usuario = $request->user();
        $etapas = AprovacaoEtapas::configurado($projeto);
        $meu = null;
        if ($etapas) {
            $meu = AprovacaoEtapas::pendentes($projeto)->firstWhere('user_id', $usuario->id);
            if (! $meu) {
                return back()->withErrors(['fase' => 'Você não é aprovador pendente da etapa atual deste projeto.']);
            }
        }
        $muda = ! $etapas || ! $avanca || AprovacaoEtapas::finalizaCom($projeto, $usuario);

        // Subprojetos exigidos: obrigatorio bloqueia; aviso deixa seguir com justificativa; desligado ignora.
        if ($avanca && $muda && $modo !== 'desligado' && ($pendencias = VinculosProjeto::pendencias($projeto, $para))) {
            $lista = implode('; ', $pendencias);
            if ($modo === 'obrigatorio') {
                return back()->withErrors(['fase' => 'Avanço de fase bloqueado por subprojetos: '.$lista.'.']);
            }
            if (mb_strlen($parecer) < 10) {
                return back()->withErrors(['parecer' => 'Há subprojetos pendentes ('.$lista.'). Para avançar mesmo assim, registre a justificativa no parecer (mínimo de 10 caracteres).'])->withInput();
            }
            $parecer = '[Avançou com subprojetos pendentes: '.$lista.'] '.$parecer;
        }

        if ($etapas) {
            AprovacaoEtapas::votar($projeto, $usuario, $meu->etapa, $avanca ? 'aprovado' : 'devolvido', $parecer);
            Auditoria::registrar('voto_de_fase', $projeto, ['codigo' => $projeto->codigo, 'fase' => $projeto->fase_atual, 'etapa' => $meu->etapa, 'decisao' => $avanca ? 'aprovado' : 'devolvido']);

            if (! $muda) {
                $faltam = AprovacaoEtapas::pendentes($projeto);
                AprovacaoEtapas::avisarPendentes($projeto);
                $quem = $faltam->map(fn ($f) => $f->usuario->name)->implode(', ');

                return back()->with('status', 'Seu voto foi registrado. Falta aprovar: '.$quem.'.');
            }
        }

        $portao = new ProjetoPortao([]);
        $portao->empresa_id = $projeto->empresa_id;
        $portao->projeto_id = $projeto->id;
        $portao->de_fase = $projeto->fase_atual;
        $portao->para_fase = $para;
        $portao->decisao = $avanca ? 'aprovado' : 'devolvido';
        $portao->parecer = $parecer ?: null;
        $portao->decidido_por = $usuario->id;
        $portao->save();

        $projeto->forceFill(['fase_atual' => $para])->save();
        AprovacaoEtapas::novaRodada($projeto);

        Auditoria::registrar('portao_decidido', $projeto, [
            'codigo' => $projeto->codigo,
            'de' => $portao->de_fase,
            'para' => $para,
            'decisao' => $portao->decisao,
            'parecer' => $portao->parecer,
        ]);

        if ($etapas) {
            AprovacaoEtapas::avisarPendentes($projeto);
        }

        $aviso = $avanca && $modo === 'aviso' && $parecer === '' ? ' Sem parecer registrado (segmento em modo aviso).' : '';

        return back()->with('status', ($avanca ? 'Fase aprovada: projeto agora na fase "' : 'Projeto devolvido para a fase "').$projeto->nomeDaFase().'".'.$aviso);
    }

    public function vincularItem(Request $request, Projeto $projeto): RedirectResponse
    {
        $dados = $request->validate(['item_id' => ['required', 'integer'], 'entregavel' => ['nullable', 'boolean']]);
        $item = Item::findOrFail((int) $dados['item_id']);
        $entregavel = (bool) ($dados['entregavel'] ?? false);
        $projeto->itens()->syncWithoutDetaching([$item->id => ['entregavel' => $entregavel]]);
        Auditoria::registrar('projeto_item_vinculado', $projeto, ['codigo' => $projeto->codigo, 'item' => $item->codigo, 'entregavel' => $entregavel]);

        return back()->with('status', 'Item vinculado ao projeto.');
    }

    public function entregavel(Request $request, Projeto $projeto, Item $item): RedirectResponse
    {
        $entregavel = $request->boolean('entregavel');
        abort_unless($projeto->itens()->whereKey($item->id)->exists(), 404);

        $projeto->itens()->updateExistingPivot($item->id, ['entregavel' => $entregavel]);
        Auditoria::registrar('projeto_entregavel_alterado', $projeto, ['codigo' => $projeto->codigo, 'item' => $item->codigo, 'entregavel' => $entregavel]);

        return back()->with('status', $entregavel ? 'Item marcado como entregável do projeto.' : 'Item deixou de ser entregável do projeto.');
    }

    public function vincularProjeto(Request $request, Projeto $projeto): RedirectResponse
    {
        $maxima = Projeto::FASE_MAXIMA;
        $dados = $request->validate([
            'subprojeto_id' => ['required', 'integer', Rule::exists('projetos', 'id')->where('empresa_id', $request->user()->empresa_id)],
            'para_fase_pai' => ['required', 'integer', 'between:1,'.$maxima],
            'fase_exigida' => ['required', 'integer', 'between:0,'.$maxima],
        ]);

        VinculosProjeto::vincular($projeto, Projeto::findOrFail((int) $dados['subprojeto_id']), (int) $dados['para_fase_pai'], (int) $dados['fase_exigida'], $request->user());

        return back()->with('status', 'Subprojeto vinculado.');
    }

    public function desvincularProjeto(Projeto $projeto, Projeto $subprojeto): RedirectResponse
    {
        $removidos = $projeto->vinculos()->where('subprojeto_id', $subprojeto->id)->delete();
        abort_if($removidos === 0, 404);
        Auditoria::registrar('projeto_desvinculado', $projeto, ['projeto' => $projeto->codigo, 'subprojeto' => $subprojeto->codigo]);

        return back()->with('status', 'Vínculo removido.');
    }

    public function desvincularItem(Projeto $projeto, Item $item): RedirectResponse
    {
        $projeto->itens()->detach($item->id);
        Auditoria::registrar('projeto_item_desvinculado', $projeto, ['codigo' => $projeto->codigo, 'item' => $item->codigo]);

        return back()->with('status', 'Item removido do projeto.');
    }

    /** @return array<string, mixed> */
    private function validar(Request $request): array
    {
        return $request->validate([
            'nome' => ['required', 'string', 'max:255'],
            'descricao' => ['nullable', 'string', 'max:5000'],
            'responsavel_id' => ['nullable', 'integer', Rule::exists('users', 'id')->where('empresa_id', $request->user()->empresa_id)->where('ativo', true)],
            'inicio_previsto' => ['nullable', 'date'],
            'fim_previsto' => ['nullable', 'date', 'after_or_equal:inicio_previsto'],
        ]);
    }

    private function usuarios(Request $request)
    {
        return User::where('empresa_id', $request->user()->empresa_id)->where('ativo', true)->orderBy('name')->get();
    }
}
