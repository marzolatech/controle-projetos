@extends('layouts.base')
@section('titulo', $cargo->exists ? 'Editar cargo' : 'Novo cargo')
@section('classe', 'largo')
@section('conteudo')
    @if ($errors->any())
        <p class="erro" role="alert">{{ $errors->first() }}</p>
    @endif
    <form method="POST" action="{{ $cargo->exists ? route('equipe.cargos.update', $cargo->id) : route('equipe.cargos.store') }}">
        @csrf
        @if ($cargo->exists) @method('PUT') @endif
        <label for="nome">Nome</label>
        <input id="nome" name="nome" type="text" value="{{ old('nome', $cargo->nome) }}" required maxlength="80">
        <label for="descricao">Descrição (opcional)</label>
        <input id="descricao" name="descricao" type="text" value="{{ old('descricao', $cargo->descricao) }}" maxlength="255">
        <p>Marque o que este cargo pode fazer. Você só vê habilitadas as permissões que você mesmo tem.</p>
        @include('empresa._permissoes', ['marcadas' => $marcadas, 'permitidas' => $permitidas])
        <button type="submit">Salvar</button>
        <a href="{{ route('equipe.cargos.index') }}">Cancelar</a>
    </form>
@endsection
