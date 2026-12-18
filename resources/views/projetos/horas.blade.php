@extends('layouts.app')
@section('titulo', $projeto->codigo.' · '.$projeto->nome)
@section('classe', 'largo')
@section('trilho')
    @include('projetos._trilho', ['aba' => 'horas'])
@endsection
@section('acoes-topo')
    <nav class="escalas" aria-label="Mês">
        <a href="{{ route('projetos.horas', [$projeto, 'mes' => $mes->copy()->subMonth()->format('Y-m')]) }}">← Anterior</a>
        <a href="{{ route('projetos.horas', [$projeto, 'mes' => $mes->format('Y-m')]) }}" class="ativo">{{ $mes->translatedFormat('F/Y') }}</a>
        <a href="{{ route('projetos.horas', [$projeto, 'mes' => $mes->copy()->addMonth()->format('Y-m')]) }}">Próximo →</a>
    </nav>
@endsection
@section('conteudo')
    @include('_mensagens')
    @php
        $total = $registros->sum('minutos');
        $formatar = fn ($m) => \App\Models\ProjetoHora::formatar((int) $m);
    @endphp
    <div class="grade-duas">
        <section class="painel-card">
            <h2 class="secao">Total do mês: {{ $formatar($total) }}</h2>
            <table>
                <thead><tr><th>Pessoa</th><th>Horas</th></tr></thead>
                <tbody>@forelse ($porPessoa as $nome => $min)<tr><td>{{ $nome }}</td><td>{{ $formatar($min) }}</td></tr>@empty<tr><td colspan="2" class="vazio">Nada apontado neste mês.</td></tr>@endforelse</tbody>
            </table>
            <table>
                <thead><tr><th>Tarefa</th><th>Horas</th></tr></thead>
                <tbody>@foreach ($porTarefa as $nome => $min)<tr><td>{{ $nome }}</td><td>{{ $formatar($min) }}</td></tr>@endforeach</tbody>
            </table>
        </section>

        @can('projetos.editar')
            <section class="painel-card">
                <h2 class="secao">Apontar horas</h2>
                @if ($errors->any())<div class="erro" role="alert">{{ $errors->first() }}</div>@endif
                <form method="POST" action="{{ route('projetos.horas.criar', $projeto) }}">
                    @csrf
                    <label for="h-data">Data</label>
                    <input id="h-data" name="data" type="date" value="{{ old('data', now()->format('Y-m-d')) }}" max="{{ now()->format('Y-m-d') }}" required>
                    <label for="h-dur">Duração (1:30 ou 1,5)</label>
                    <input id="h-dur" name="duracao" type="text" inputmode="decimal" value="{{ old('duracao') }}" required maxlength="5">
                    <label for="h-tarefa">Tarefa (opcional)</label>
                    <select id="h-tarefa" name="tarefa_id"><option value="">Sem tarefa</option>@foreach ($tarefas as $t)<option value="{{ $t->id }}" @selected((int) old('tarefa_id') === $t->id)>{{ $t->titulo }}</option>@endforeach</select>
                    <label for="h-desc">O que foi feito (opcional)</label>
                    <input id="h-desc" name="descricao" type="text" maxlength="255" value="{{ old('descricao') }}">
                    <button type="submit">Apontar</button>
                </form>
            </section>
        @endcan
    </div>

    <section class="painel-card">
        <h2 class="secao">Apontamentos de {{ $mes->translatedFormat('F/Y') }}</h2>
        <table>
            <thead><tr><th>Data</th><th>Pessoa</th><th>Tarefa</th><th>Horas</th><th>Descrição</th><th></th></tr></thead>
            <tbody>
            @forelse ($registros as $r)
                <tr>
                    <td>{{ $r->data->format('d/m/Y') }}</td><td>{{ $r->usuario->name }}</td><td>{{ $r->tarefa?->titulo ?? '-' }}</td>
                    <td>{{ $formatar($r->minutos) }}</td><td>{{ $r->descricao ?? '-' }}</td>
                    <td>@if ($r->user_id === auth()->id() || auth()->user()->can('configuracoes.alterar'))
                        <form method="POST" action="{{ route('projetos.horas.remover', [$projeto, $r]) }}" class="linha">@csrf @method('DELETE')<button type="submit" class="secundario">Remover</button></form>
                    @endif</td>
                </tr>
            @empty
                <tr><td colspan="6" class="vazio">Nenhum apontamento neste mês.</td></tr>
            @endforelse
            </tbody>
        </table>
    </section>
@endsection
