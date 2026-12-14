@extends('layouts.base')
@section('titulo', 'Cargos')
@section('classe', 'largo')
@section('conteudo')
    @if (session('status'))
        <p class="aviso" role="status">{{ session('status') }}</p>
    @endif
    @if ($errors->any())
        <p class="erro" role="alert">{{ $errors->first() }}</p>
    @endif
    <p>
        @can('usuarios.gerenciar')
            <a class="botao" href="{{ route('equipe.cargos.create') }}">Novo cargo</a>
        @endcan
        <a href="{{ route('equipe.index') }}">Voltar à equipe</a>
    </p>
    <table>
        <thead><tr><th>Cargo</th><th>Descrição</th><th>Usuários</th><th></th></tr></thead>
        <tbody>
        @foreach ($cargos as $cargo)
            <tr>
                <td>{{ $cargo->nome }} @if ($cargo->sistema)<small>(pronto)</small>@endif</td>
                <td>{{ $cargo->descricao }}</td>
                <td>{{ $cargo->usuarios_count }}</td>
                <td>
                    @can('usuarios.gerenciar')
                        <a href="{{ route('equipe.cargos.create', ['copiar' => $cargo->id]) }}">Duplicar</a>
                        @if ($cargo->podeSerEditado())
                            · <a href="{{ route('equipe.cargos.edit', $cargo->id) }}">Editar</a>
                            <form method="POST" action="{{ route('equipe.cargos.destroy', $cargo->id) }}" class="linha">
                                @csrf @method('DELETE')
                                <button type="submit" class="secundario">Apagar</button>
                            </form>
                        @endif
                    @endcan
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>
@endsection
