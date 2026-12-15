<form method="POST" action="{{ $projeto->exists ? route('projetos.update', $projeto) : route('projetos.store') }}">
        @csrf
        @if ($modal ?? false)<input type="hidden" name="_modal" value="{{ $modal }}">@endif
        @if ($projeto->exists) @method('PUT') @endif
        <label for="nome">Nome</label>
        <input id="nome" name="nome" type="text" value="{{ old('nome', $projeto->nome) }}" required maxlength="255" autofocus>
        <label for="descricao">Descrição</label>
        <textarea id="descricao" name="descricao" rows="4" maxlength="5000">{{ old('descricao', $projeto->descricao) }}</textarea>
        <label for="responsavel_id">Responsável</label>
        <select id="responsavel_id" name="responsavel_id">
            @foreach ($usuarios as $usuario)
                <option value="{{ $usuario->id }}" @selected(old('responsavel_id', $projeto->responsavel_id ?? auth()->id()) == $usuario->id)>{{ $usuario->name }}</option>
            @endforeach
        </select>
        <label for="inicio_previsto">Início previsto</label>
        <input id="inicio_previsto" name="inicio_previsto" type="date" value="{{ old('inicio_previsto', $projeto->inicio_previsto?->format('Y-m-d')) }}">
        <label for="fim_previsto">Fim previsto</label>
        <input id="fim_previsto" name="fim_previsto" type="date" value="{{ old('fim_previsto', $projeto->fim_previsto?->format('Y-m-d')) }}">
        <button type="submit">Salvar</button>
        @if ($modal ?? false)
            <button type="button" class="secundario" data-fechar-modal>Cancelar</button>
        @else
            <a href="{{ $projeto->exists ? route('projetos.show', $projeto) : route('projetos.index') }}">Cancelar</a>
        @endif
    </form>
