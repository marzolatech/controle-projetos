<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Auditoria;
use App\Models\Convite;
use App\Models\Empresa;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EmpresaController extends Controller
{
    public function index(): View
    {
        return view('admin.empresas.index', [
            'empresas' => Empresa::query()->withCount('usuarios')->orderBy('nome')->get(),
            'usuariosAtivos' => User::whereNotNull('empresa_id')->where('ativo', true)->count(),
            'convitesPendentes' => Convite::pendentes()->count(),
        ]);
    }

    public function create(): View
    {
        return view('admin.empresas.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $dados = $request->validate([
            'nome' => ['required', 'string', 'max:255'],
            'cnpj' => ['nullable', 'string', 'regex:/^\d{2}\.?\d{3}\.?\d{3}\/?\d{4}-?\d{2}$/', 'unique:empresas,cnpj'],
        ], ['cnpj.regex' => 'Informe o CNPJ no formato 00.000.000/0000-00.']);

        $empresa = Empresa::create($dados);
        Auditoria::registrar('empresa_criada', $empresa, ['nome' => $empresa->nome]);

        return redirect()->route('admin.empresas.show', $empresa)->with('status', 'Empresa criada.');
    }

    public function show(Empresa $empresa): View
    {
        return view('admin.empresas.show', [
            'empresa' => $empresa,
            'usuarios' => $empresa->usuarios()->with('cargo')->orderBy('name')->get(),
            'cargos' => $empresa->cargos()->orderByDesc('administrador')->orderBy('nome')->get(),
            'convites' => $empresa->convites()->pendentes()->orderBy('expira_em')->get(),
            'vagas' => $empresa->vagasDisponiveis(),
            'linkConvite' => session('link_convite'),
        ]);
    }

    public function alternarAtiva(Empresa $empresa): RedirectResponse
    {
        $empresa->forceFill(['ativa' => ! $empresa->ativa])->save();
        Auditoria::registrar($empresa->ativa ? 'empresa_ativada' : 'empresa_desativada', $empresa);

        return back()->with('status', $empresa->ativa ? 'Empresa ativada.' : 'Empresa desativada: ninguém dela consegue entrar.');
    }
}
