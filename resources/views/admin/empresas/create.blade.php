@extends('layouts.base')
@section('titulo', 'Nova empresa')
@section('conteudo')
    @if ($errors->any())
        <p class="erro" role="alert">{{ $errors->first() }}</p>
    @endif
    <form method="POST" action="{{ route('admin.empresas.store') }}">
        @csrf
        <label for="nome">Nome</label>
        <input id="nome" name="nome" type="text" value="{{ old('nome') }}" required autofocus>
        <label for="cnpj">CNPJ (opcional)</label>
        <input id="cnpj" name="cnpj" type="text" value="{{ old('cnpj') }}" placeholder="00.000.000/0000-00">
        <button type="submit">Criar empresa</button>
        <a href="{{ route('admin.empresas.index') }}">Cancelar</a>
    </form>
@endsection
