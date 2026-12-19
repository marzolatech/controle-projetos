@extends('layouts.app')
@section('titulo', $projeto->codigo.' · '.$projeto->nome)
@section('classe', 'largo')
@section('trilho')
    @include('projetos._trilho', ['aba' => 'subprojetos'])
@endsection
@section('conteudo')
    @include('_mensagens')
    <section class="painel-card">
    <h2 class="secao">Subprojetos exigidos</h2>
    <table>
        <thead><tr><th>Subprojeto</th><th>Fase atual</th><th>Exigido para avançar</th><th>Situação</th><th></th></tr></thead>
        <tbody>
        @forelse ($projeto->vinculos as $vinculo)
            <tr>
                <td><a href="{{ route('projetos.show', $vinculo->subprojeto) }}">{{ $vinculo->subprojeto->codigo }}</a> · {{ $vinculo->subprojeto->nome }}</td>
                <td>{{ $vinculo->subprojeto->nomeDaFase() }}</td>
                <td>Entrar em "{{ $projeto->nomeDaFase($vinculo->para_fase_pai) }}" exige o subprojeto em "{{ $projeto->nomeDaFase($vinculo->fase_exigida) }}"</td>
                <td>@if ($vinculo->atendido()) <span class="status-ponto ok">Atendido</span> @else <span class="status-ponto">Pendente</span> @endif</td>
                <td>
                    @can('projetos.editar')
                        <form method="POST" action="{{ route('projetos.vinculos.remover', [$projeto, $vinculo->subprojeto]) }}" class="linha">
                            @csrf @method('DELETE')
                            <button type="submit" class="secundario">Remover</button>
                        </form>
                    @endcan
                </td>
            </tr>
        @empty
            <tr><td colspan="5">Este projeto não exige subprojetos.</td></tr>
        @endforelse
        </tbody>
    </table>
    @if ($projeto->vinculadoA->isNotEmpty())
        <p>Também é subprojeto de: @foreach ($projeto->vinculadoA as $v)<a href="{{ route('projetos.show', $v->projeto) }}">{{ $v->projeto->codigo }}</a>@if (! $loop->last), @endif @endforeach</p>
    @endif
    @can('projetos.editar')
        @if ($candidatos->isNotEmpty())
            <form method="POST" action="{{ route('projetos.vinculos.criar', $projeto) }}">
                @csrf
                <label for="subprojeto_id">Vincular subprojeto</label>
                <select id="subprojeto_id" name="subprojeto_id">
                    @foreach ($candidatos as $c)
                        <option value="{{ $c->id }}">{{ $c->codigo }} · {{ $c->nome }}</option>
                    @endforeach
                </select>
                <label for="para_fase_pai">Este projeto só entra na fase</label>
                <select id="para_fase_pai" name="para_fase_pai">
                    @foreach (config('engenharia.fases') as $n => $nome) @if ($n >= 1)<option value="{{ $n }}">{{ \App\Models\Projeto::rotuloDaFase($n) }}</option>@endif @endforeach
                </select>
                <label for="fase_exigida">quando o subprojeto estiver pelo menos na fase</label>
                <select id="fase_exigida" name="fase_exigida">
                    @foreach (config('engenharia.fases') as $n => $nome)<option value="{{ $n }}">{{ \App\Models\Projeto::rotuloDaFase($n) }}</option>@endforeach
                </select>
                <button type="submit">Vincular subprojeto</button>
            </form>
        @endif
    @endcan
    </section>
@endsection
