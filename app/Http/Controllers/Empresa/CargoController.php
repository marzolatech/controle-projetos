<?php

namespace App\Http\Controllers\Empresa;

use App\Http\Controllers\Controller;
use App\Models\Auditoria;
use App\Models\Cargo;
use App\Support\Permissoes;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CargoController extends Controller
{
    public function index(Request $request): View
    {
        return view('empresa.cargos.index', [
            'cargos' => $request->user()->empresa->cargos()->withCount('usuarios')->orderByDesc('administrador')->orderBy('nome')->get(),
        ]);
    }

    public function create(Request $request): View
    {
        $modelo = $request->integer('copiar') ? Cargo::daEmpresa($request->user()->empresa_id)->find($request->integer('copiar')) : null;

        return view('empresa.cargos.form', [
            'cargo' => new Cargo(['nome' => $modelo ? $modelo->nome.' (cópia)' : '', 'descricao' => $modelo?->descricao]),
            'marcadas' => $modelo?->permissoesEfetivas() ?? [],
            'permitidas' => $this->permitidas($request),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $dados = $this->validar($request);
        $permissoes = Permissoes::filtrar($dados['permissoes'] ?? []);

        if (! $request->user()->podeConceder($permissoes)) {
            return back()->withErrors(['permissoes' => 'Você só pode incluir permissões que você mesmo tem.'])->withInput();
        }

        $cargo = new Cargo(['nome' => $dados['nome'], 'descricao' => $dados['descricao'] ?? null]);
        $cargo->empresa_id = $request->user()->empresa_id;
        $cargo->permissoes = $permissoes;
        $cargo->save();

        Auditoria::registrar('cargo_criado', $cargo, ['nome' => $cargo->nome, 'permissoes' => $permissoes]);

        return redirect()->route('equipe.cargos.index')->with('status', 'Cargo criado.');
    }

    public function edit(Request $request, int $cargo): View
    {
        $registro = $this->editavel($request, $cargo);

        return view('empresa.cargos.form', [
            'cargo' => $registro,
            'marcadas' => $registro->permissoesEfetivas(),
            'permitidas' => $this->permitidas($request),
        ]);
    }

    public function update(Request $request, int $cargo): RedirectResponse
    {
        $registro = $this->editavel($request, $cargo);
        $dados = $this->validar($request, $registro);
        $novas = Permissoes::filtrar($dados['permissoes'] ?? []);
        $antes = $registro->permissoesEfetivas();

        // So exige poder sobre o que foi ACRESCENTADO; manter o que ja existia e permitido.
        if (! $request->user()->podeConceder(array_values(array_diff($novas, $antes)))) {
            return back()->withErrors(['permissoes' => 'Você só pode incluir permissões que você mesmo tem.'])->withInput();
        }

        $registro->fill(['nome' => $dados['nome'], 'descricao' => $dados['descricao'] ?? null]);
        $registro->permissoes = $novas;
        $registro->save();

        Auditoria::registrar('cargo_alterado', $registro, [
            'nome' => $registro->nome,
            'incluidas' => array_values(array_diff($novas, $antes)),
            'retiradas' => array_values(array_diff($antes, $novas)),
        ]);

        return redirect()->route('equipe.cargos.index')->with('status', 'Cargo atualizado.');
    }

    public function destroy(Request $request, int $cargo): RedirectResponse
    {
        $registro = $this->editavel($request, $cargo);

        if ($registro->usuarios()->exists() || $registro->convites()->exists()) {
            return back()->withErrors(['cargo' => 'Há usuários ou convites com este cargo. Mude-os antes de apagar.']);
        }

        Auditoria::registrar('cargo_removido', $registro, ['nome' => $registro->nome]);
        $registro->delete();

        return redirect()->route('equipe.cargos.index')->with('status', 'Cargo removido.');
    }

    private function editavel(Request $request, int $id): Cargo
    {
        $cargo = Cargo::daEmpresa($request->user()->empresa_id)->findOrFail($id);
        abort_unless($cargo->podeSerEditado(), 403, 'Cargos prontos não são editados: duplique para ajustar.');

        return $cargo;
    }

    /** @return array<string, mixed> */
    private function validar(Request $request, ?Cargo $atual = null): array
    {
        return $request->validate([
            'nome' => [
                'required', 'string', 'max:80',
                Rule::unique('cargos', 'nome')->where('empresa_id', $request->user()->empresa_id)->ignore($atual?->id),
            ],
            'descricao' => ['nullable', 'string', 'max:255'],
            'permissoes' => ['nullable', 'array'],
        ]);
    }

    /** @return list<string> */
    private function permitidas(Request $request): array
    {
        return $request->user()->ehAdministradorDaEmpresa() ? Permissoes::codigos() : $request->user()->permissoesEfetivas();
    }
}
