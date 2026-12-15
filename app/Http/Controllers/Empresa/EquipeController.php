<?php

namespace App\Http\Controllers\Empresa;

use App\Http\Controllers\Controller;
use App\Models\Auditoria;
use App\Models\Cargo;
use App\Models\Convite;
use App\Models\User;
use App\Services\AcessoService;
use App\Services\ConviteService;
use App\Support\Permissoes;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EquipeController extends Controller
{
    public function index(Request $request): View
    {
        $empresa = $request->user()->empresa;

        return view('empresa.equipe.index', [
            'empresa' => $empresa,
            'usuarios' => $empresa->usuarios()->with('cargo')->orderBy('name')->get(),
            'convites' => $empresa->convites()->pendentes()->with('cargo')->orderBy('expira_em')->get(),
            'cargos' => $empresa->cargos()->orderByDesc('administrador')->orderBy('nome')->get(),
            'vagas' => $empresa->vagasDisponiveis(),
            'linkConvite' => session('link_convite'),
        ]);
    }

    public function convidar(Request $request): RedirectResponse
    {
        $dados = $request->validate([
            'nome' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'cargo_id' => ['required', 'integer'],
        ]);

        $ator = $request->user();
        $cargo = Cargo::daEmpresa($ator->empresa_id)->find($dados['cargo_id']);

        if ($cargo && ! $this->podeAtribuir($ator, $cargo)) {
            return back()->withErrors(['cargo_id' => 'Você não pode convidar para um cargo com permissões que você não tem.'])->withInput();
        }

        [$convite, $token] = ConviteService::criar($ator->empresa, $dados['nome'], $dados['email'], (int) $dados['cargo_id'], $ator);

        if (AcessoService::enviarConvite($convite, $token)) {
            return redirect()->route('equipe.index')->with('status', 'Convite enviado para '.$convite->email.'.');
        }

        return redirect()->route('equipe.index')
            ->with('link_convite', route('convite.mostrar', $token))
            ->with('status', 'Convite criado. Copie o link agora: ele não será mostrado de novo.');
    }

    public function revogarConvite(Request $request, int $convite): RedirectResponse
    {
        $registro = Convite::where('empresa_id', $request->user()->empresa_id)->findOrFail($convite);
        Auditoria::registrar('convite_revogado', $registro, ['email' => $registro->email]);
        $registro->delete();

        return redirect()->route('equipe.index')->with('status', 'Convite revogado.');
    }

    public function editar(Request $request, int $usuario): View
    {
        $alvo = $this->alvo($request, $usuario);
        abort_if($this->protegidoContra($request->user(), $alvo), 403);

        return view('empresa.equipe.editar', [
            'alvo' => $alvo,
            'cargos' => $request->user()->empresa->cargos()->orderByDesc('administrador')->orderBy('nome')->get(),
            'marcadas' => $alvo->permissoesEfetivas(),
            'permitidas' => $request->user()->ehAdministradorDaEmpresa() ? Permissoes::codigos() : $request->user()->permissoesEfetivas(),
        ]);
    }

    public function atualizar(Request $request, int $usuario): RedirectResponse
    {
        $ator = $request->user();
        $alvo = $this->alvo($request, $usuario);
        abort_if($this->protegidoContra($ator, $alvo), 403);

        $dados = $request->validate([
            'cargo_id' => ['required', 'integer'],
            'permissoes' => ['nullable', 'array'],
        ]);

        $cargo = Cargo::daEmpresa($ator->empresa_id)->find($dados['cargo_id']);
        if (! $cargo) {
            return back()->withErrors(['cargo_id' => 'Escolha um cargo desta empresa.']);
        }

        $antes = $alvo->permissoesEfetivas();
        $cargoAntes = $alvo->cargo;

        // Ajustes = diferenca entre o que foi marcado e o que o cargo ja concede.
        $ajustes = null;
        $marcadas = Permissoes::filtrar($dados['permissoes'] ?? []);
        if (! $cargo->administrador) {
            $base = $cargo->permissoesEfetivas();
            $ajustes = [];
            foreach (array_diff($marcadas, $base) as $codigo) {
                $ajustes[$codigo] = true;
            }
            foreach (array_diff($base, $marcadas) as $codigo) {
                $ajustes[$codigo] = false;
            }
            $ajustes = $ajustes ?: null;
        }

        if ($cargo->administrador && ! $ator->ehAdministradorDaEmpresa()) {
            return back()->withErrors(['cargo_id' => 'Só um administrador da empresa pode atribuir este cargo.']);
        }

        // Garante que sempre sobre ao menos um administrador ativo.
        if ($cargoAntes?->administrador && ! $cargo->administrador && $this->administradoresAtivosAlemDe($alvo) < 1) {
            return back()->withErrors(['cargo_id' => 'A empresa precisa de ao menos um administrador ativo.']);
        }

        $alvo->cargo_id = $cargo->id;
        $alvo->setRelation('cargo', $cargo); // sem isto o calculo usaria o cargo antigo, ja carregado
        $alvo->permissoes_ajustes = $ajustes;
        $depois = $alvo->permissoesEfetivas();

        $novas = array_values(array_diff($depois, $antes));
        if (! $ator->podeConceder($novas)) {
            return back()->withErrors(['permissoes' => 'Você só pode conceder permissões que você mesmo tem.']);
        }

        $alvo->save();

        if ($cargoAntes?->id !== $cargo->id) {
            Auditoria::registrar('usuario_cargo_alterado', $alvo, ['de' => $cargoAntes?->nome, 'para' => $cargo->nome]);
        }
        $concedidas = array_values(array_diff($depois, $antes));
        $retiradas = array_values(array_diff($antes, $depois));
        if ($concedidas || $retiradas) {
            Auditoria::registrar('usuario_permissoes_alteradas', $alvo, ['concedidas' => $concedidas, 'retiradas' => $retiradas]);
        }

        return redirect()->route('equipe.index')->with('status', 'Cargo e permissões atualizados.');
    }

    public function alternarAtivo(Request $request, int $usuario): RedirectResponse
    {
        $ator = $request->user();
        $alvo = $this->alvo($request, $usuario);

        if ($alvo->id === $ator->id) {
            return back()->withErrors(['usuario' => 'Você não pode desativar a própria conta.']);
        }
        abort_if($this->protegidoContra($ator, $alvo), 403);

        if ($alvo->ativo && $alvo->ehAdministradorDaEmpresa() && $this->administradoresAtivosAlemDe($alvo) < 1) {
            return back()->withErrors(['usuario' => 'A empresa precisa de ao menos um administrador ativo.']);
        }

        $alvo->forceFill(['ativo' => ! $alvo->ativo])->save();
        Auditoria::registrar($alvo->ativo ? 'usuario_ativado' : 'usuario_desativado', $alvo);

        return back()->with('status', $alvo->ativo ? 'Usuário ativado.' : 'Usuário desativado.');
    }

    public function reenviarAcesso(Request $request, int $usuario): RedirectResponse
    {
        $ator = $request->user();
        $alvo = $this->alvo($request, $usuario);
        abort_if($this->protegidoContra($ator, $alvo), 403);

        AcessoService::reenviar($alvo, $ator, $request->boolean('redefinir_2fa'));

        return back()->with('status', 'Enviamos o link para '.$alvo->email.'. Ele vale por '.(int) config('auth.passwords.users.expire').' minutos.');
    }

    private function alvo(Request $request, int $id): User
    {
        return User::where('empresa_id', $request->user()->empresa_id)->with('cargo')->findOrFail($id);
    }

    /** Quem nao e administrador nao mexe em administradores. */
    private function protegidoContra(User $ator, User $alvo): bool
    {
        return $alvo->ehAdministradorDaEmpresa() && ! $ator->ehAdministradorDaEmpresa();
    }

    private function podeAtribuir(User $ator, Cargo $cargo): bool
    {
        return $ator->podeConceder($cargo->permissoesEfetivas()) && (! $cargo->administrador || $ator->ehAdministradorDaEmpresa());
    }

    private function administradoresAtivosAlemDe(User $alvo): int
    {
        return User::where('empresa_id', $alvo->empresa_id)
            ->where('id', '!=', $alvo->id)
            ->where('ativo', true)
            ->whereHas('cargo', fn ($q) => $q->where('administrador', true))
            ->count();
    }
}
