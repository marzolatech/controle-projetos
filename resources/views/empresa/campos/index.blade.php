@extends('layouts.app')
@section('titulo', 'Campos do projeto')
@section('classe', 'largo')
@section('conteudo')
    @include('_mensagens')
    @if ($errors->any())<p class="erro" role="alert">{{ $errors->first() }}</p>@endif
    <p>Crie campos extras para os projetos da sua empresa (por exemplo: Cliente, Prioridade, Linha de produto). Eles aparecem na ficha do projeto, editáveis com um clique, e viram filtros na lista de projetos.
        O tipo não muda depois de criado. Arquivar esconde o campo sem apagar os valores já preenchidos.</p>

    <section class="painel-card">
        <table>
            <thead><tr><th>Campo</th><th>Tipo</th><th>Opções / situação</th><th></th></tr></thead>
            <tbody>
            @forelse ($campos as $c)
                <tr>
                    <td colspan="4">
                        @can('configuracoes.alterar')
                            <form method="POST" action="{{ route('configuracoes.campos.update', $c) }}" class="linha">
                                @csrf @method('PUT')
                                <label for="nome-{{ $c->id }}" class="so-leitor">Nome</label>
                                <input id="nome-{{ $c->id }}" name="nome" value="{{ $c->nome }}" maxlength="80" required>
                                <span>{{ $tipos[$c->tipo] }}</span>
                                @if ($c->tipo === 'lista')
                                    <label for="op-{{ $c->id }}" class="so-leitor">Opções</label>
                                    <textarea id="op-{{ $c->id }}" name="opcoes" rows="2">{{ implode("\n", $c->opcoes ?? []) }}</textarea>
                                @endif
                                <label class="opcao"><input type="checkbox" name="ativo" value="1" @checked($c->ativo)> Ativo</label>
                                <button type="submit" class="secundario">Salvar</button>
                            </form>
                        @else
                            {{ $c->nome }} · {{ $tipos[$c->tipo] }} · {{ $c->ativo ? 'ativo' : 'arquivado' }}
                        @endcan
                    </td>
                </tr>
            @empty
                <tr><td colspan="4" class="vazio">Nenhum campo criado ainda.</td></tr>
            @endforelse
            </tbody>
        </table>
    </section>

    @can('configuracoes.alterar')
        <section class="painel-card">
            <h2 class="secao">Novo campo</h2>
            <form method="POST" action="{{ route('configuracoes.campos.store') }}">
                @csrf
                <label for="novo-nome">Nome</label>
                <input id="novo-nome" name="nome" maxlength="80" required value="{{ old('nome') }}">
                <label for="novo-tipo">Tipo</label>
                <select id="novo-tipo" name="tipo">@foreach ($tipos as $chave => $rotulo)<option value="{{ $chave }}" @selected(old('tipo') === $chave)>{{ $rotulo }}</option>@endforeach</select>
                <label for="novo-opcoes">Opções (só para "Lista de opções": uma por linha)</label>
                <textarea id="novo-opcoes" name="opcoes" rows="3">{{ old('opcoes') }}</textarea>
                <button type="submit">Criar campo</button>
            </form>
        </section>
    @endcan
@endsection
