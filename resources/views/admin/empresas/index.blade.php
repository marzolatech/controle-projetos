@extends('layouts.base')
@section('titulo', 'Empresas')
@section('classe', 'largo')
@section('conteudo')
    @if (session('status'))
        <p class="aviso" role="status">{{ session('status') }}</p>
    @endif
    <p><a class="botao" href="{{ route('admin.empresas.create') }}">Nova empresa</a>
        <a href="{{ route('painel') }}">Voltar ao painel</a></p>
    <table>
        <thead><tr><th>Empresa</th><th>CNPJ</th><th>Usuários</th><th>Situação</th></tr></thead>
        <tbody>
        @forelse ($empresas as $empresa)
            <tr>
                <td><a href="{{ route('admin.empresas.show', $empresa) }}">{{ $empresa->nome }}</a></td>
                <td>{{ $empresa->cnpj ?? '-' }}</td>
                <td>{{ $empresa->usuarios_count }} / {{ \App\Models\Empresa::LIMITE_USUARIOS }}</td>
                <td>{{ $empresa->ativa ? 'Ativa' : 'Desativada' }}</td>
            </tr>
        @empty
            <tr><td colspan="4">Nenhuma empresa cadastrada.</td></tr>
        @endforelse
        </tbody>
    </table>
@endsection
