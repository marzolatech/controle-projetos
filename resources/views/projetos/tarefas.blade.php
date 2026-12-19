@extends('layouts.app')
@section('titulo', $projeto->codigo.' · '.$projeto->nome)
@section('classe', 'tela-cheia')
@section('trilho')
    @include('projetos._trilho', ['aba' => 'tarefas'])
@endsection
@section('acoes-topo')
    <form method="GET" action="{{ route('projetos.tarefas', $projeto) }}" class="linha filtro-fase">
        <label for="filtro-fase">Fase</label>
        <select id="filtro-fase" name="fase" data-enviar-ao-mudar>
            <option value="">Todas</option>
            @foreach (config('engenharia.fases') as $n => $nome)
                <option value="{{ $n }}" @selected($faseFiltro === $n)>{{ \App\Models\Projeto::rotuloDaFase($n) }}</option>
            @endforeach
        </select>
    </form>
    @can('projetos.editar')
        <button type="button" class="botao-icone" data-modal="nova-tarefa">Nova tarefa</button>
    @endcan
@endsection
@section('conteudo')
    @include('_mensagens')
    @php($editar = auth()->user()->can('projetos.editar'))
    <div class="quadro" id="quadro-tarefas" data-url-base="{{ route('projetos.tarefas', $projeto) }}" data-editar="{{ $editar ? '1' : '0' }}">
        @foreach (config('engenharia.tarefa_status') as $chave => $rotulo)
            <section class="coluna" data-status="{{ $chave }}" aria-label="{{ $rotulo }}">
                <h2>{{ $rotulo }} <span class="contagem">{{ ($tarefas[$chave] ?? collect())->count() }}</span></h2>
                <ul class="cartoes" data-zona>
                    @foreach ($tarefas[$chave] ?? [] as $t)
                        @php($bloqueada = $t->fase > $projeto->fase_atual)
                        <li class="cartao @if ($t->atrasada()) atrasada @endif" data-id="{{ $t->id }}" data-mover="{{ route('projetos.tarefas.mover', [$projeto, $t]) }}" @if ($editar && ! $bloqueada) draggable="true" @endif>
                            <strong>{{ $t->titulo }}</strong>
                            <span class="chip-fase">Fase {{ $t->fase }}</span>
                            @if ($t->responsavel)<small>{{ $t->responsavel->name }}</small>@endif
                            @if ($t->inicio || $t->fim)
                                <small @class(['prazo', 'atrasada' => $t->atrasada()])>{{ $t->inicio?->format('d/m') ?? '…' }} → {{ $t->fim?->format('d/m/Y') ?? '…' }}@if ($t->atrasada()) · atrasada @endif</small>
                            @endif
                            @if ($editar && ! $bloqueada)
                                <span class="cartao-acoes">
                                    <button type="button" class="secundario" data-modal="editar-tarefa-{{ $t->id }}">Editar</button>
                                    <form method="POST" action="{{ route('projetos.tarefas.remover', [$projeto, $t]) }}" class="linha">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="secundario">Remover</button>
                                    </form>
                                </span>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </section>
        @endforeach
    </div>
    <p class="vazio" id="dica-quadro">@if ($editar) Arraste os cartões entre as colunas para mudar o andamento. @endif Tarefas de fases futuras só podem ser criadas quando o projeto chegar nelas.</p>

    @can('projetos.editar')
        <x-modal id="nova-tarefa" titulo="Nova tarefa" :abrir="$errors->any() && old('_modal') === 'nova-tarefa'">
            @include('_erros_modal', ['id' => 'nova-tarefa'])
            @include('projetos._form_tarefa', ['tarefa' => new \App\Models\ProjetoTarefa(['fase' => $faseFiltro ?? $projeto->fase_atual, 'status' => 'a_fazer']), 'modal' => 'nova-tarefa', 'acao' => route('projetos.tarefas.criar', $projeto)])
        </x-modal>
        @foreach ($tarefas->flatten() as $t)
            <x-modal :id="'editar-tarefa-'.$t->id" titulo="Editar tarefa" :abrir="$errors->any() && old('_modal') === 'editar-tarefa-'.$t->id">
                @include('_erros_modal', ['id' => 'editar-tarefa-'.$t->id])
                @include('projetos._form_tarefa', ['tarefa' => $t, 'modal' => 'editar-tarefa-'.$t->id, 'acao' => route('projetos.tarefas.atualizar', [$projeto, $t]), 'metodo' => 'PUT'])
            </x-modal>
        @endforeach
    @endcan
@endsection
@push('scripts')
    <script src="{{ \App\Support\Assets::url('js/quadro-tarefas.js') }}" defer></script>
@endpush
