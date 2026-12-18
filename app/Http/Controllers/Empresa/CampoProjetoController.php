<?php

namespace App\Http\Controllers\Empresa;

use App\Http\Controllers\Controller;
use App\Models\Auditoria;
use App\Models\CampoProjeto;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** Campos extras que cada empresa define para os seus projetos (aparecem na ficha e viram filtro na lista). */
class CampoProjetoController extends Controller
{
    private const LIMITE = 20;

    public function index(): View
    {
        return view('empresa.campos.index', ['campos' => CampoProjeto::orderBy('ordem')->orderBy('id')->get(), 'tipos' => CampoProjeto::TIPOS]);
    }

    public function store(Request $request): RedirectResponse
    {
        $dados = $request->validate([
            'nome' => ['required', 'string', 'max:80'],
            'tipo' => ['required', Rule::in(array_keys(CampoProjeto::TIPOS))],
            'opcoes' => ['nullable', 'string', 'max:1000'],
        ]);

        if (CampoProjeto::count() >= self::LIMITE) {
            throw ValidationException::withMessages(['nome' => 'Limite de '.self::LIMITE.' campos por empresa.']);
        }
        if (CampoProjeto::where('nome', $dados['nome'])->exists()) {
            throw ValidationException::withMessages(['nome' => 'Já existe um campo com este nome.']);
        }
        $opcoes = $this->opcoes($dados['tipo'], $dados['opcoes'] ?? null);

        $campo = new CampoProjeto(['nome' => trim($dados['nome']), 'tipo' => $dados['tipo'], 'opcoes' => $opcoes, 'ordem' => (int) CampoProjeto::max('ordem') + 1]);
        $campo->empresa_id = $request->user()->empresa_id;
        $campo->save();

        Auditoria::registrar('campo_projeto_criado', $campo, ['nome' => $campo->nome, 'tipo' => $campo->tipo]);

        return back()->with('status', 'Campo criado.');
    }

    /** Renomear, mudar opcoes da lista ou arquivar/reativar (o tipo nao muda, para nao corromper valores). */
    public function update(Request $request, CampoProjeto $campo): RedirectResponse
    {
        $dados = $request->validate([
            'nome' => ['required', 'string', 'max:80'],
            'opcoes' => ['nullable', 'string', 'max:1000'],
            'ativo' => ['nullable', 'boolean'],
        ]);
        if (CampoProjeto::where('nome', $dados['nome'])->where('id', '!=', $campo->id)->exists()) {
            throw ValidationException::withMessages(['nome' => 'Já existe um campo com este nome.']);
        }

        $campo->nome = trim($dados['nome']);
        $campo->ativo = $request->boolean('ativo');
        if ($campo->tipo === 'lista') {
            $campo->opcoes = $this->opcoes('lista', $dados['opcoes'] ?? null);
        }
        $campo->save();

        Auditoria::registrar('campo_projeto_alterado', $campo, ['nome' => $campo->nome, 'ativo' => $campo->ativo]);

        return back()->with('status', 'Campo atualizado.');
    }

    /** @return list<string>|null */
    private function opcoes(string $tipo, ?string $texto): ?array
    {
        if ($tipo !== 'lista') {
            return null;
        }
        $lista = collect(preg_split('/\R|;/', (string) $texto))->map(fn ($o) => trim($o))->filter()->unique()->values();
        if ($lista->count() < 2 || $lista->count() > 30 || $lista->contains(fn ($o) => mb_strlen($o) > 60)) {
            throw ValidationException::withMessages(['opcoes' => 'Informe de 2 a 30 opções (uma por linha, até 60 caracteres cada).']);
        }

        return $lista->all();
    }
}
