@extends('layouts.app')
@section('titulo', 'Meu perfil')
@section('conteudo')
    @include('_mensagens')
    <form method="POST" action="{{ route('perfil.update') }}" enctype="multipart/form-data" class="formulario">
        @csrf
        <div class="foto-perfil">
            @include('layouts._avatar', ['usuario' => $usuario])
            <div>
                <label for="foto">Foto (JPG, PNG ou WEBP, até 2 MB)</label>
                <input id="foto" name="foto" type="file" accept="image/jpeg,image/png,image/webp">
                @if ($usuario->foto_path)
                    <label class="opcao"><input type="checkbox" name="remover_foto" value="1"> Remover a foto atual</label>
                @endif
            </div>
        </div>

        <label for="name">Nome</label>
        <input id="name" name="name" type="text" value="{{ old('name', $usuario->name) }}" required maxlength="255">
        <label>E-mail de acesso</label>
        <input type="email" value="{{ $usuario->email }}" disabled>
        <label for="funcao">Função ou cargo na empresa</label>
        <input id="funcao" name="funcao" type="text" value="{{ old('funcao', $usuario->funcao) }}" maxlength="120">
        <label for="setor">Setor</label>
        <input id="setor" name="setor" type="text" value="{{ old('setor', $usuario->setor) }}" maxlength="120">
        <label for="telefone">Telefone</label>
        <input id="telefone" name="telefone" type="tel" value="{{ old('telefone', $usuario->telefone) }}" maxlength="30">
        <label for="data_nascimento">Data de aniversário</label>
        <input id="data_nascimento" name="data_nascimento" type="date" value="{{ old('data_nascimento', $usuario->data_nascimento?->format('Y-m-d')) }}">
        <p><small>Todos os campos, exceto o nome, são opcionais. Só você edita estes dados. A permissão de acesso (cargo no sistema) é definida pelo administrador da empresa e não muda aqui.</small></p>
        <button type="submit">Salvar perfil</button>
    </form>

    @if (\App\Models\DispositivoConfiavel::habilitado())
        <section class="painel-card formulario">
            <h2 class="secao">Dispositivos confiáveis (2FA)</h2>
            @if ($dispositivos->isEmpty())
                <p class="vazio">Nenhum dispositivo. Na tela do código de 2FA você pode marcar "Confiar neste dispositivo".</p>
            @else
                <table>
                    <thead><tr><th>Dispositivo</th><th>Último uso</th><th>Vale até</th><th></th></tr></thead>
                    <tbody>
                    @foreach ($dispositivos as $d)
                        <tr>
                            <td>{{ $d->nome }}@if ($d->ehDesteNavegador(request())) <small>(este)</small>@endif</td>
                            <td>{{ $d->ultimo_uso_em?->timezone('America/Sao_Paulo')->format('d/m/Y H:i') ?? '-' }}</td>
                            <td>{{ $d->expira_em->timezone('America/Sao_Paulo')->format('d/m/Y') }}</td>
                            <td>
                                <form method="POST" action="{{ route('perfil.dispositivos.revogar', $d->id) }}">
                                    @csrf
                                    <button type="submit" class="secundario">Remover</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
                <form method="POST" action="{{ route('perfil.dispositivos.revogar-todos') }}">
                    @csrf
                    <button type="submit" class="secundario">Remover todos</button>
                </form>
            @endif
            <p><small>Trocar a senha, mudar o 2FA ou usar um código de recuperação remove todos automaticamente.</small></p>
        </section>
    @endif
@endsection
