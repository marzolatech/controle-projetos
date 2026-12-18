@php($sufixo = $tarefa->exists ? $tarefa->id : 'nova')
<form method="POST" action="{{ $acao }}">
    @csrf
    @isset($metodo) @method($metodo) @endisset
    <input type="hidden" name="_modal" value="{{ $modal }}">
    <label for="titulo-{{ $sufixo }}">Título</label>
    <input id="titulo-{{ $sufixo }}" name="titulo" type="text" value="{{ old('_modal') === $modal ? old('titulo') : $tarefa->titulo }}" required maxlength="255">
    <label for="descricao-{{ $sufixo }}">Descrição</label>
    <textarea id="descricao-{{ $sufixo }}" name="descricao" rows="3" maxlength="5000">{{ old('_modal') === $modal ? old('descricao') : $tarefa->descricao }}</textarea>
    <label for="fase-{{ $sufixo }}">Fase</label>
    <select id="fase-{{ $sufixo }}" name="fase">
        @foreach (config('engenharia.fases') as $n => $nome)
            <option value="{{ $n }}" @selected((int) (old('_modal') === $modal ? old('fase') : $tarefa->fase) === $n) @disabled($n > $projeto->fase_atual)>{{ $n }} · {{ $nome }}@if ($n > $projeto->fase_atual) (bloqueada)@endif</option>
        @endforeach
    </select>
    <label for="status-{{ $sufixo }}">Andamento</label>
    <select id="status-{{ $sufixo }}" name="status">
        @foreach (config('engenharia.tarefa_status') as $chave => $rotulo)
            <option value="{{ $chave }}" @selected((old('_modal') === $modal ? old('status') : $tarefa->status) === $chave)>{{ $rotulo }}</option>
        @endforeach
    </select>
    <label for="resp-{{ $sufixo }}">Responsável</label>
    <select id="resp-{{ $sufixo }}" name="responsavel_id">
        <option value="">Sem responsável</option>
        @foreach ($usuarios as $u)
            <option value="{{ $u->id }}" @selected((int) (old('_modal') === $modal ? old('responsavel_id') : $tarefa->responsavel_id) === $u->id)>{{ $u->name }}</option>
        @endforeach
    </select>
    <label for="inicio-{{ $sufixo }}">Início</label>
    <input id="inicio-{{ $sufixo }}" name="inicio" type="date" value="{{ old('_modal') === $modal ? old('inicio') : $tarefa->inicio?->format('Y-m-d') }}">
    <label for="fim-{{ $sufixo }}">Fim</label>
    <input id="fim-{{ $sufixo }}" name="fim" type="date" value="{{ old('_modal') === $modal ? old('fim') : $tarefa->fim?->format('Y-m-d') }}">
    <button type="submit">Salvar</button>
    <button type="button" class="secundario" data-fechar-modal>Cancelar</button>
</form>
