@extends('layouts.base')
@section('titulo', 'Cargo e permissões: '.$alvo->name)
@section('classe', 'largo')
@section('conteudo')
    @if ($errors->any())
        <p class="erro" role="alert">{{ $errors->first() }}</p>
    @endif
    <p>{{ $alvo->email }}</p>
    <form method="POST" action="{{ route('equipe.usuarios.atualizar', $alvo->id) }}">
        @csrf @method('PUT')
        <label for="cargo_id">Cargo</label>
        <select id="cargo_id" name="cargo_id" required>
            @foreach ($cargos as $cargo)
                <option value="{{ $cargo->id }}" @selected(old('cargo_id', $alvo->cargo_id) == $cargo->id)>{{ $cargo->nome }}</option>
            @endforeach
        </select>
        <p>O cargo define as permissões básicas. Marque ou desmarque abaixo para ajustar só este usuário
            (o administrador da empresa sempre tem todas). Ao trocar o cargo, as marcações abaixo valem sobre o novo cargo.</p>
        @include('empresa._permissoes', ['marcadas' => $marcadas, 'permitidas' => $permitidas])
        <button type="submit">Salvar</button>
        <a href="{{ route('equipe.index') }}">Cancelar</a>
    </form>
@endsection
