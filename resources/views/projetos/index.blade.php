@extends('layouts.app')
@section('titulo', 'Projetos')
@section('acoes-topo')
    @can('projetos.criar')
        <button type="button" class="botao-icone" data-modal="novo-projeto">Novo projeto</button>
    @endcan
@endsection
@section('conteudo')
    @include('_mensagens')
    <section class="painel-card">
        <table>
            <thead><tr><th>Código</th><th>Projeto</th><th>Fase</th><th>Responsável</th></tr></thead>
            <tbody>
            @forelse ($projetos as $projeto)
                <tr>
                    <td><a href="{{ route('projetos.show', $projeto) }}">{{ $projeto->codigo }}</a></td>
                    <td>{{ $projeto->nome }}</td>
                    <td>{{ $projeto->fase_atual }} · {{ $projeto->nomeDaFase() }}</td>
                    <td>{{ $projeto->responsavel?->name ?? '-' }}</td>
                </tr>
            @empty
                <tr><td colspan="4" class="vazio">Nenhum projeto cadastrado.</td></tr>
            @endforelse
            </tbody>
        </table>
    </section>

    @can('projetos.criar')
        <x-modal id="novo-projeto" titulo="Novo projeto" :abrir="$errors->any() && old('_modal') === 'novo-projeto'">
            @include('_erros_modal', ['id' => 'novo-projeto'])
            @include('projetos._form', ['projeto' => new \App\Models\Projeto, 'usuarios' => $usuarios, 'modal' => 'novo-projeto'])
        </x-modal>
    @endcan
@endsection
