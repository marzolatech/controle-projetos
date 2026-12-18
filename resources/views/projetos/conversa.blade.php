@extends('layouts.app')
@section('titulo', $projeto->codigo.' · '.$projeto->nome)
@section('classe', 'largo')
@section('trilho')
    @include('projetos._trilho', ['aba' => 'conversa'])
@endsection
@section('conteudo')
    @include('_mensagens')
    @can('projetos.editar')
        <section class="painel-card">
            <h2 class="secao">Novo comentário</h2>
            @if ($errors->any())<div class="erro" role="alert">{{ $errors->first() }}</div>@endif
            <form method="POST" action="{{ route('projetos.comentarios.criar', $projeto) }}">
                @csrf
                <label for="c-texto">Comentário</label>
                <textarea id="c-texto" name="texto" rows="3" maxlength="3000" required>{{ old('texto') }}</textarea>
                <label for="c-tarefa">Sobre a tarefa (opcional)</label>
                <select id="c-tarefa" name="tarefa_id"><option value="">Projeto em geral</option>@foreach ($tarefas as $t)<option value="{{ $t->id }}" @selected((int) old('tarefa_id', $tarefaFiltro) === $t->id)>{{ $t->titulo }}</option>@endforeach</select>
                <label for="c-mencoes">Mencionar colegas (segure Ctrl para escolher vários)</label>
                <select id="c-mencoes" name="mencionados[]" multiple size="4">@foreach ($usuarios as $u)@if ($u->id !== auth()->id())<option value="{{ $u->id }}">{{ $u->name }}</option>@endif @endforeach</select>
                <button type="submit">Publicar</button>
            </form>
        </section>
    @endcan

    <section class="painel-card">
        <h2 class="secao">Conversa</h2>
        <form method="GET" action="{{ route('projetos.conversa', $projeto) }}" class="linha filtro-fase">
            <label for="f-tarefa">Ver</label>
            <select id="f-tarefa" name="tarefa" data-enviar-ao-mudar><option value="">Tudo</option>@foreach ($tarefas as $t)<option value="{{ $t->id }}" @selected($tarefaFiltro === $t->id)>{{ $t->titulo }}</option>@endforeach</select>
        </form>
        @forelse ($comentarios as $c)
            <article class="comentario">
                <header><strong>{{ $c->usuario->name }}</strong> · {{ $c->created_at->timezone('America/Sao_Paulo')->format('d/m/Y H:i') }}
                    @if ($c->tarefa) · <span class="chip-fase">{{ $c->tarefa->titulo }}</span>@endif</header>
                <p>{!! nl2br(e($c->texto)) !!}</p>
                @if ($c->mencionados)<small>Mencionou: {{ collect($c->mencionados)->map(fn ($i) => $nomes[$i] ?? '—')->implode(', ') }}</small>@endif
                @if ($c->user_id === auth()->id() || auth()->user()->can('configuracoes.alterar'))
                    <form method="POST" action="{{ route('projetos.comentarios.remover', [$projeto, $c]) }}" class="linha">@csrf @method('DELETE')<button type="submit" class="secundario">Remover</button></form>
                @endif
            </article>
        @empty
            <p class="vazio">Nenhum comentário ainda.</p>
        @endforelse
    </section>
@endsection
@push('scripts')
    <script src="{{ \App\Support\Assets::url('js/quadro-tarefas.js') }}" defer></script>
@endpush
