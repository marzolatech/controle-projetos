@extends('layouts.base')
@section('titulo', 'Equipe')
@section('classe', 'largo')
@section('conteudo')
    @if (session('status'))
        <p class="aviso" role="status">{{ session('status') }}</p>
    @endif
    @if ($errors->any())
        <p class="erro" role="alert">{{ $errors->first() }}</p>
    @endif
    @if ($linkConvite)
        <div class="aviso">
            <p><strong>Link do convite (válido por {{ \App\Models\Convite::VALIDADE_HORAS }} horas, uso único):</strong></p>
            <input type="text" readonly value="{{ $linkConvite }}" aria-label="Link do convite">
            <p>Envie ao usuário por um canal seguro. Este link não será mostrado novamente.</p>
        </div>
    @endif

    <p>{{ $empresa->nome }} · <a href="{{ route('equipe.cargos.index') }}">Cargos</a> ·
        <a href="{{ route('painel') }}">Painel</a></p>

    @if ($usuarios->where('ativo', true)->count() <= 1)
        <p class="aviso">Você é o único usuário ativo e tem autonomia total. Ao convidar mais gente, defina o cargo de cada um
            para separar quem projeta, quem libera e quem só consulta.</p>
    @endif

    <h2>Usuários ({{ $usuarios->count() }} / {{ \App\Models\Empresa::LIMITE_USUARIOS }})</h2>
    <table>
        <thead><tr><th>Nome</th><th>E-mail</th><th>Cargo</th><th>2FA</th><th>Situação</th><th></th></tr></thead>
        <tbody>
        @foreach ($usuarios as $usuario)
            <tr>
                <td>{{ $usuario->name }}</td>
                <td>{{ $usuario->email }}</td>
                <td>{{ $usuario->cargo?->nome ?? '-' }}</td>
                <td>{{ $usuario->temDoisFatoresConfirmado() ? 'Ativo' : 'Pendente' }}</td>
                <td>{{ $usuario->ativo ? 'Ativo' : 'Desativado' }}</td>
                <td>
                    @can('usuarios.gerenciar')
                        <a href="{{ route('equipe.usuarios.editar', $usuario->id) }}">Cargo e permissões</a>
                        @if ($usuario->id !== auth()->id())
                            <form method="POST" action="{{ route('equipe.usuarios.ativo', $usuario->id) }}" class="linha">
                                @csrf @method('PATCH')
                                <button type="submit" class="secundario">{{ $usuario->ativo ? 'Desativar' : 'Ativar' }}</button>
                            </form>
                        @endif
                    @endcan
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>

    <h2>Convites pendentes</h2>
    <table>
        <thead><tr><th>Nome</th><th>E-mail</th><th>Cargo</th><th>Expira em</th><th></th></tr></thead>
        <tbody>
        @forelse ($convites as $convite)
            <tr>
                <td>{{ $convite->nome }}</td>
                <td>{{ $convite->email }}</td>
                <td>{{ $convite->cargo?->nome ?? 'Leitor' }}</td>
                <td>{{ $convite->expira_em->timezone('America/Sao_Paulo')->format('d/m/Y H:i') }}</td>
                <td>
                    @can('usuarios.convidar')
                        <form method="POST" action="{{ route('equipe.convites.destroy', $convite->id) }}">
                            @csrf @method('DELETE')
                            <button type="submit" class="secundario">Revogar</button>
                        </form>
                    @endcan
                </td>
            </tr>
        @empty
            <tr><td colspan="5">Nenhum convite pendente.</td></tr>
        @endforelse
        </tbody>
    </table>

    @can('usuarios.convidar')
        @if ($vagas > 0)
            <h2>Convidar usuário ({{ $vagas }} {{ $vagas === 1 ? 'vaga' : 'vagas' }})</h2>
            <form method="POST" action="{{ route('equipe.convidar') }}">
                @csrf
                <label for="nome">Nome</label>
                <input id="nome" name="nome" type="text" value="{{ old('nome') }}" required>
                <label for="email">E-mail</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required>
                <label for="cargo_id">Cargo</label>
                <select id="cargo_id" name="cargo_id" required>
                    @foreach ($cargos as $cargo)
                        <option value="{{ $cargo->id }}" @selected(old('cargo_id', $cargos->firstWhere('nome', 'Leitor')?->id) == $cargo->id)>{{ $cargo->nome }}</option>
                    @endforeach
                </select>
                <button type="submit">Gerar link de convite</button>
            </form>
        @else
            <p>Limite de usuários atingido (contando convites pendentes).</p>
        @endif
    @endcan
@endsection
