@php
    $vista = in_array(request('vista'), ['arvore', 'consolidada'], true) ? request('vista') : 'nivel';
    $editavelEstrutura = $revisao->editavel();
    $fmt = fn ($n) => $n === null ? 'conforme necessário' : rtrim(rtrim(number_format($n, 4, ',', '.'), '0'), ',');
@endphp
<h3 id="estrutura">Estrutura (lista de materiais)</h3>
<p class="abas-vista">
    <a href="{{ request()->fullUrlWithQuery(['vista' => 'nivel']) }}#estrutura" @class(['ativa' => $vista === 'nivel'])>Nível único</a>
    <a href="{{ request()->fullUrlWithQuery(['vista' => 'arvore']) }}#estrutura" @class(['ativa' => $vista === 'arvore'])>Árvore</a>
    <a href="{{ request()->fullUrlWithQuery(['vista' => 'consolidada']) }}#estrutura" @class(['ativa' => $vista === 'consolidada'])>Lista consolidada</a>
</p>

@error('estrutura')<p class="erro">{{ $message }}</p>@enderror

@if ($vista === 'nivel')
    <table>
        <thead><tr><th>Bal.</th><th>Item</th><th>Tipo</th><th>Rev.</th><th>Qtd.</th><th>Un.</th><th>Observação</th><th></th></tr></thead>
        <tbody>
        @forelse ($revisao->linhas()->with('filho')->get() as $linha)
            <tr>
                <td>{{ $linha->balao ?: '-' }}</td>
                <td><a href="{{ route('itens.show', $linha->filho) }}">{{ $linha->filho->codigo }}</a> · {{ $linha->filho->descricao }}</td>
                <td>{{ $linha->filho->nomeDoTipo() }}</td>
                <td>{{ $linha->revisao_filha ?? 'vigente' }}</td>
                <td>{{ $fmt($linha->quantidade === null ? null : (float) $linha->quantidade) }}</td>
                <td>{{ $linha->filho->unidade }}</td>
                <td>{{ $linha->observacao ?: '-' }}</td>
                <td>
                    @if ($editavelEstrutura)
                        @can('estruturas.editar')
                            <form method="POST" action="{{ route('itens.estrutura.destroy', [$item, $revisao->revisao, $linha]) }}" class="linha">
                                @csrf @method('DELETE')
                                <button type="submit" class="secundario">Remover</button>
                            </form>
                        @endcan
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="8">Nenhum componente ainda.</td></tr>
        @endforelse
        </tbody>
    </table>

    @if ($editavelEstrutura)
        @can('estruturas.editar')
            <form method="POST" action="{{ route('itens.estrutura.store', [$item, $revisao->revisao]) }}" class="formulario-linha">
                @csrf
                <label for="item_filho">Componente</label>
                <select id="item_filho" name="item_filho" required>
                    <option value="">Escolha um item</option>
                    @foreach ($candidatos as $candidato)
                        <option value="{{ $candidato->id }}">{{ $candidato->codigo }} · {{ $candidato->descricao }} ({{ $candidato->nomeDoTipo() }})</option>
                    @endforeach
                </select>
                <label for="quantidade">Qtd.</label>
                <input id="quantidade" name="quantidade" type="text" inputmode="decimal" class="campo-curto" placeholder="vazio p/ consumível">
                <label for="balao">Balão</label>
                <input id="balao" name="balao" type="text" maxlength="20" class="campo-curto">
                <label for="observacao_linha">Obs.</label>
                <input id="observacao_linha" name="observacao" type="text" maxlength="500">
                <button type="submit">Adicionar</button>
            </form>
        @endcan
    @endif
@elseif ($vista === 'arvore')
    <ul class="arvore-bom">
        @include('itens._no_arvore', ['nos' => $arvore, 'fmt' => $fmt])
    </ul>
    @if ($arvore === [])<p>Nenhum componente ainda.</p>@endif
@else
    <table>
        <thead><tr><th>Item</th><th>Tipo</th><th>Qtd. total</th><th>Un.</th></tr></thead>
        <tbody>
        @foreach ($consolidada['itens'] as $linha)
            <tr>
                <td><a href="{{ route('itens.show', $linha['item']) }}">{{ $linha['item']->codigo }}</a> · {{ $linha['item']->descricao }}</td>
                <td>{{ $linha['item']->nomeDoTipo() }}</td>
                <td>{{ $fmt($linha['quantidade']) }}</td>
                <td>{{ $linha['item']->unidade }}</td>
            </tr>
        @endforeach
        @foreach ($consolidada['consumiveis'] as $consumivel)
            <tr>
                <td><a href="{{ route('itens.show', $consumivel) }}">{{ $consumivel->codigo }}</a> · {{ $consumivel->descricao }}</td>
                <td>{{ $consumivel->nomeDoTipo() }}</td>
                <td>conforme necessário</td>
                <td>{{ $consumivel->unidade }}</td>
            </tr>
        @endforeach
        @if ($consolidada['itens'] === [] && $consolidada['consumiveis'] === [])
            <tr><td colspan="4">Nenhum componente ainda.</td></tr>
        @endif
        </tbody>
    </table>
    <p><small>Somam-se as quantidades dos componentes finais (peças, comprados, matéria-prima) em todos os níveis, por unidade da montagem. Consumíveis sem quantidade aparecem à parte.</small></p>
@endif
