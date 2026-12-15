@extends('layouts.app')
@section('titulo', $item->exists ? 'Editar item '.$item->codigo : 'Novo item')
@section('conteudo')
    @include('_mensagens')
    @include('itens._form', ['item' => $item, 'projetoId' => $projetoId, 'travado' => $travado ?? false])
@endsection
