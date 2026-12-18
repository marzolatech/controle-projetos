@extends('layouts.app')
@section('titulo', $projeto->codigo.' · '.$projeto->nome)
@section('classe', 'largo')
@section('trilho')
    @include('projetos._trilho', ['aba' => 'historico'])
@endsection
@section('conteudo')
    @include('_mensagens')
    <section class="painel-card">
    <h2 class="secao">Histórico de aprovações de fase</h2>
    <table>
        <thead><tr><th>Quando</th><th>Decisão</th><th>Fases</th><th>Por</th><th>Parecer</th></tr></thead>
        <tbody>
        @forelse ($projeto->portoes as $portao)
            <tr>
                <td>{{ $portao->criado_em->timezone('America/Sao_Paulo')->format('d/m/Y H:i') }}</td>
                <td>{{ $portao->decisao === 'aprovado' ? 'Aprovado' : 'Devolvido' }}</td>
                <td>{{ $portao->de_fase }} → {{ $portao->para_fase }}</td>
                <td>{{ $portao->decididoPor?->name ?? '-' }}</td>
                <td>{{ $portao->parecer ?? '-' }}</td>
            </tr>
        @empty
            <tr><td colspan="5">Nenhuma aprovação de fase registrada ainda.</td></tr>
        @endforelse
        </tbody>
    </table>
    </section>
@endsection
