@extends('layouts.app')
@section('titulo', 'Empresas')
@section('acoes-topo')
    <button type="button" class="botao-icone" data-modal="nova-empresa">Nova empresa</button>
@endsection
@section('conteudo')
    @include('_mensagens')
    <div class="cartoes">
        <div class="cartao-resumo"><span class="rotulo">Empresas</span><span class="valor">{{ $empresas->count() }}</span><span class="detalhe">{{ $empresas->where('ativa', true)->count() }} ativas</span></div>
        <div class="cartao-resumo"><span class="rotulo">Usuários ativos</span><span class="valor">{{ $usuariosAtivos }}</span><span class="detalhe">limite de {{ \App\Models\Empresa::LIMITE_USUARIOS }} por empresa</span></div>
        <div class="cartao-resumo"><span class="rotulo">Convites pendentes</span><span class="valor">{{ $convitesPendentes }}</span><span class="detalhe">válidos por {{ \App\Models\Convite::VALIDADE_HORAS }} horas</span></div>
    </div>

    <section class="painel-card">
        <h2 class="secao">Empresas cadastradas</h2>
        <table>
            <thead><tr><th>Empresa</th><th>CNPJ</th><th>Usuários</th><th>Situação</th></tr></thead>
            <tbody>
            @forelse ($empresas as $empresa)
                <tr>
                    <td><a href="{{ route('admin.empresas.show', $empresa) }}">{{ $empresa->nome }}</a></td>
                    <td>{{ $empresa->cnpj ?? '-' }}</td>
                    <td>{{ $empresa->usuarios_count }} / {{ \App\Models\Empresa::LIMITE_USUARIOS }}</td>
                    <td>{{ $empresa->ativa ? 'Ativa' : 'Desativada' }}</td>
                </tr>
            @empty
                <tr><td colspan="4" class="vazio">Nenhuma empresa cadastrada.</td></tr>
            @endforelse
            </tbody>
        </table>
    </section>

    <x-modal id="nova-empresa" titulo="Nova empresa" :abrir="$errors->any() && old('_modal') === 'nova-empresa'">
        @include('_erros_modal', ['id' => 'nova-empresa'])
        <form method="POST" action="{{ route('admin.empresas.store') }}">
            @csrf
            <input type="hidden" name="_modal" value="nova-empresa">
            <label for="nome">Nome</label>
            <input id="nome" name="nome" type="text" value="{{ old('nome') }}" required>
            <label for="cnpj">CNPJ (opcional)</label>
            <input id="cnpj" name="cnpj" type="text" value="{{ old('cnpj') }}" placeholder="00.000.000/0000-00">
            <button type="submit">Criar empresa</button>
            <button type="button" class="secundario" data-fechar-modal>Cancelar</button>
        </form>
    </x-modal>
@endsection
