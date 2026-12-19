@extends('layouts.app')
@section('titulo', $item->codigo.' · Revisão '.$revisao->revisao)
@section('classe', 'largo')
@section('conteudo')
    @include('_mensagens')
    <p><a href="{{ route('itens.show', $item) }}">{{ $item->codigo }} · {{ $item->descricao }}</a></p>
    <p>Situação: <strong>{{ $revisao->nomeDoStatus() }}</strong>
        @if ($revisao->status === 'liberada')
            · liberada por {{ $revisao->liberadoPor?->name ?? '-' }} em {{ $revisao->liberado_em->timezone('America/Sao_Paulo')->format('d/m/Y H:i') }}
        @endif
    </p>

    @if ($revisao->hash_conteudo)
        <p>Hash do conteúdo na liberação: <code>{{ $revisao->hash_conteudo }}</code>
            · {{ $revisao->integridadeOk() ? 'Conteúdo íntegro.' : 'ATENÇÃO: o conteúdo não confere com o hash.' }}</p>
        @php($vigentes = $revisao->controles_vigentes ?? [])
        <details>
            <summary>Regras em vigor na hora da liberação</summary>
            <ul>
                @foreach (($vigentes['segmentos'] ?? []) as $id => $modo)
                    <li>{{ config("segmentos.segmentos.$id.nome", $id) }}: {{ config("segmentos.modos.$modo", $modo) }}</li>
                @endforeach
            </ul>
            @if (! empty($vigentes['avisos']))
                <p>Liberada com avisos:</p>
                <ul>@foreach ($vigentes['avisos'] as $aviso)<li>{{ $aviso }}</li>@endforeach</ul>
            @endif
            @if (! empty($vigentes['sem_separacao_de_funcoes']))
                <p>Liberada por quem também editou a revisão.</p>
            @endif
        </details>
    @endif

    @if ($revisao->editavel())
        @can('itens.editar')
            <form method="POST" action="{{ route('itens.revisoes.update', [$item, $revisao->revisao]) }}">
                @csrf @method('PUT')
                <label for="descricao_mudanca">Descrição da mudança</label>
                <textarea id="descricao_mudanca" name="descricao_mudanca" rows="2" maxlength="2000">{{ old('descricao_mudanca', $revisao->descricao_mudanca) }}</textarea>
                @foreach (config('engenharia.dados_tecnicos') as $campo => $rotulo)
                    <label for="dados-{{ $campo }}">{{ $rotulo }}</label>
                    <input id="dados-{{ $campo }}" name="dados[{{ $campo }}]" type="text" maxlength="1000" value="{{ old("dados.$campo", $revisao->dados_tecnicos[$campo] ?? '') }}">
                @endforeach
                <button type="submit">Salvar rascunho</button>
            </form>
        @endcan
    @else
        <h3>Conteúdo</h3>
        <p>{{ $revisao->descricao_mudanca ?: '-' }}</p>
        <table>
            <tbody>
            @foreach (config('engenharia.dados_tecnicos') as $campo => $rotulo)
                <tr><th>{{ $rotulo }}</th><td>{{ $revisao->dados_tecnicos[$campo] ?? '-' }}</td></tr>
            @endforeach
            </tbody>
        </table>
    @endif

    @if ($item->tipo === 'montagem')
        @include('itens._estrutura')
    @endif

    @if ($revisao->status === 'rascunho')
        @can('itens.enviar_revisao')
            <form method="POST" action="{{ route('itens.revisoes.enviar', [$item, $revisao->revisao]) }}">
                @csrf
                <button type="submit" class="secundario">Enviar para revisão</button>
            </form>
        @endcan
        @can('itens.editar')
            @if ($item->revisoes()->count() > 1)
                <form method="POST" action="{{ route('itens.revisoes.apagar', [$item, $revisao->revisao]) }}">
                    @csrf @method('DELETE')
                    <button type="submit" class="secundario">Apagar rascunho</button>
                </form>
            @endif
        @endcan
    @endif

    @if (in_array($revisao->status, ['rascunho', 'em_revisao'], true))
        @can('itens.liberar')
            <h3>Liberar revisão</h3>
            <form method="POST" action="{{ route('itens.revisoes.liberar', [$item, $revisao->revisao]) }}">
                @csrf
                <p>Lista de verificação. Cada item segue o modo do seu segmento
                    ({{ config('segmentos.modos.'.$modos['projeto_desenvolvimento']) }} para projeto e desenvolvimento).</p>
                @foreach ($checklist as $id => $dados)
                    <label class="opcao">
                        <input type="checkbox" name="marcados[]" value="{{ $id }}">
                        {{ $dados['rotulo'] }}
                        <small>({{ config("segmentos.segmentos.{$dados['segmento']}.nome") }}: {{ strtolower(config('segmentos.modos.'.$modos[$dados['segmento']])) }})</small>
                    </label><br>
                @endforeach
                <button type="submit">Liberar revisão {{ $revisao->revisao }}</button>
            </form>
            @if ($revisao->status === 'em_revisao')
                <form method="POST" action="{{ route('itens.revisoes.devolver', [$item, $revisao->revisao]) }}">
                    @csrf
                    <label for="parecer">Devolver para rascunho (motivo)</label>
                    <input id="parecer" name="parecer" type="text" minlength="10" maxlength="2000">
                    <button type="submit" class="secundario">Devolver</button>
                </form>
            @endif
        @endcan
    @endif

    @if ($revisao->status === 'liberada')
        @can('itens.obsoletar')
            <form method="POST" action="{{ route('itens.revisoes.obsoletar', [$item, $revisao->revisao]) }}">
                @csrf
                <label for="motivo">Marcar como obsoleta (motivo)</label>
                <input id="motivo" name="motivo" type="text" minlength="10" maxlength="2000" required>
                <button type="submit" class="secundario">Obsoletar</button>
            </form>
        @endcan
    @endif
@endsection
