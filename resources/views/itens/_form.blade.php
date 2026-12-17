@php($travado = $travado ?? false)
<form method="POST" action="{{ $item->exists ? route('itens.update', $item) : route('itens.store') }}">
        @csrf
        @if ($modal ?? false)<input type="hidden" name="_modal" value="{{ $modal }}">@endif
        @if ($item->exists) @method('PUT') @endif
        @if (! $item->exists)
            <input type="hidden" name="projeto" value="{{ $projetoId }}">
            @if ($projetoId)
                <label class="opcao"><input type="checkbox" name="entregavel" value="1" @checked(old('entregavel'))> Este item é um entregável do projeto (fica disponível para outros projetos quando a revisão for liberada)</label>
            @endif
            <label for="codigo">Código (deixe em branco para gerar automaticamente)</label>
            <input id="codigo" name="codigo" type="text" value="{{ old('codigo') }}" maxlength="40">
            <label for="tipo">Tipo</label>
            <select id="tipo" name="tipo" required>
                @foreach (config('engenharia.tipos_item') as $valor => $rotulo)
                    <option value="{{ $valor }}" @selected(old('tipo') === $valor)>{{ $rotulo }}</option>
                @endforeach
            </select>
        @else
            <p>Código: <strong>{{ $item->codigo }}</strong> · Tipo: {{ $item->nomeDoTipo() }} (não mudam depois de criados)</p>
        @endif
        <label for="descricao">Descrição</label>
        <input id="descricao" name="descricao" type="text" value="{{ old('descricao', $item->descricao) }}" required maxlength="255">
        @if ($travado)
            <p class="atencao">Unidade, controle e perfis ficam travados depois da primeira liberação, porque fazem parte do conteúdo protegido pelo hash.</p>
        @endif
        <label for="unidade">Unidade</label>
        <select id="unidade" name="unidade" @disabled($travado)>
            @foreach (config('engenharia.unidades') as $valor => $rotulo)
                <option value="{{ $valor }}" @selected(old('unidade', $item->unidade ?? 'un') === $valor)>{{ $rotulo }}</option>
            @endforeach
        </select>
        @if ($travado)<input type="hidden" name="unidade" value="{{ $item->unidade }}">@endif
        <label for="controle">Controle</label>
        <select id="controle" name="controle" @disabled($travado)>
            @foreach (config('engenharia.controles') as $valor => $rotulo)
                <option value="{{ $valor }}" @selected(old('controle', $item->controle ?? 'nenhum') === $valor)>{{ $rotulo }}</option>
            @endforeach
        </select>
        @if ($travado)<input type="hidden" name="controle" value="{{ $item->controle }}">@endif
        <fieldset>
            <legend>Perfis de requisitos</legend>
            @foreach (config('perfis') as $chave => $perfil)
                <label class="opcao">
                    <input type="checkbox" name="perfis[]" value="{{ $chave }}"
                        @checked(in_array($chave, old('perfis', $item->perfis ?? []), true)) @disabled($travado)>
                    {{ $perfil['nome'] }}
                </label>
                @if ($travado && in_array($chave, $item->perfis ?? [], true))<input type="hidden" name="perfis[]" value="{{ $chave }}">@endif
            @endforeach
        </fieldset>
        <label for="fabricante">Fabricante (itens comprados)</label>
        <input id="fabricante" name="fabricante" type="text" value="{{ old('fabricante', $item->fabricante) }}" maxlength="255">
        <label for="codigo_fabricante">Código do fabricante</label>
        <input id="codigo_fabricante" name="codigo_fabricante" type="text" value="{{ old('codigo_fabricante', $item->codigo_fabricante) }}" maxlength="80">
        <label for="observacoes">Observações</label>
        <textarea id="observacoes" name="observacoes" rows="3" maxlength="5000">{{ old('observacoes', $item->observacoes) }}</textarea>
        <button type="submit">Salvar</button>
        @if ($modal ?? false)
            <button type="button" class="secundario" data-fechar-modal>Cancelar</button>
        @else
            <a href="{{ $item->exists ? route('itens.show', $item) : route('itens.index') }}">Cancelar</a>
        @endif
    </form>
