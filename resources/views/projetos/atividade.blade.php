@extends('layouts.app')
@section('titulo', $projeto->codigo.' · '.$projeto->nome)
@section('classe', 'largo')
@section('trilho')
    @include('projetos._trilho', ['aba' => 'atividade'])
@endsection
@section('conteudo')
    @include('_mensagens')
    <section class="painel-card">
        <h2 class="secao">Atividade do projeto</h2>
        <p class="vazio">Tudo o que mudou neste projeto, da mais recente para a mais antiga. Vem da trilha de auditoria, que ninguém pode editar.</p>
        <table>
            <thead><tr><th>Quando</th><th>Quem</th><th>O que aconteceu</th><th>Detalhe</th></tr></thead>
            <tbody>
            @forelse ($eventos as $e)
                <tr>
                    <td>{{ $e->criado_em->timezone('America/Sao_Paulo')->format('d/m/Y H:i') }}</td>
                    <td>{{ $nomes[$e->user_id] ?? 'Sistema' }}</td>
                    <td>{{ $rotulos[$e->acao] ?? \Illuminate\Support\Str::headline($e->acao) }}</td>
                    <td>{{ \App\Http\Controllers\AtividadeController::detalhe($e) }}</td>
                </tr>
            @empty
                <tr><td colspan="4" class="vazio">Nenhuma atividade registrada.</td></tr>
            @endforelse
            </tbody>
        </table>
        <p class="paginacao">
            @if ($eventos->previousPageUrl())<a href="{{ $eventos->previousPageUrl() }}">← Mais recentes</a>@endif
            @if ($eventos->nextPageUrl())<a href="{{ $eventos->nextPageUrl() }}">Mais antigas →</a>@endif
        </p>
    </section>
@endsection
