@extends('layouts.app')
@section('titulo', $projeto->exists ? 'Editar projeto' : 'Novo projeto')
@section('conteudo')
    @include('_mensagens')
    @include('projetos._form', ['projeto' => $projeto, 'usuarios' => $usuarios])
@endsection
