@extends('layouts.app')
@section('titulo', 'Segmentos normativos')
@section('classe', 'largo')
@section('conteudo')
    @if (session('status'))
        <p class="aviso" role="status">{{ session('status') }}</p>
    @endif
    @if ($errors->any())
        <p class="erro" role="alert">{{ $errors->first() }}</p>
    @endif
    <p>Cada segmento pode ser <strong>obrigatório</strong> (bloqueia), em <strong>aviso</strong> (alerta e deixa seguir)
        ou <strong>desligado</strong>. Toda mudança exige justificativa e fica registrada na auditoria, e cada revisão
        liberada guarda as regras vigentes na hora da liberação.</p>
    <p>Não são desligáveis: isolamento entre empresas, 2FA, trilha de auditoria e imutabilidade de revisão liberada.
        O sistema apoia o cumprimento das normas; a conformidade depende de a empresa executar o processo.</p>
    <p><a href="{{ route('painel') }}">Voltar ao painel</a></p>

    @foreach ($segmentos as $id => $segmento)
        <section>
            <h2>{{ $segmento['nome'] }} <small>({{ $segmento['referencia'] }})</small></h2>
            <p>{{ $segmento['descricao'] }}</p>
            <p>Modo atual: <strong>{{ $modos[$atuais[$id]] }}</strong>
                @if ($registros->has($id))
                    · alterado em {{ $registros[$id]->updated_at->timezone('America/Sao_Paulo')->format('d/m/Y H:i') }}
                @else
                    · padrão do sistema
                @endif
            </p>
            @can('configuracoes.alterar')
                <form method="POST" action="{{ route('configuracoes.segmentos.update', $id) }}">
                    @csrf @method('PUT')
                    <label for="modo-{{ $id }}">Novo modo</label>
                    <select id="modo-{{ $id }}" name="modo">
                        @foreach ($modos as $valor => $rotulo)
                            <option value="{{ $valor }}" @selected($atuais[$id] === $valor)>{{ $rotulo }}</option>
                        @endforeach
                    </select>
                    <label for="just-{{ $id }}">Justificativa (obrigatória)</label>
                    <input id="just-{{ $id }}" name="justificativa" type="text" minlength="10" maxlength="1000" required>
                    <label for="senha-{{ $id }}">Sua senha (para confirmar a alteração)</label>
                    <input id="senha-{{ $id }}" name="senha_atual" type="password" autocomplete="current-password" required>
                    <button type="submit">Salvar</button>
                </form>
            @endcan
        </section>
    @endforeach

    <h2>Histórico de mudanças</h2>
    <table>
        <thead><tr><th>Quando</th><th>Segmento</th><th>De</th><th>Para</th><th>Justificativa</th></tr></thead>
        <tbody>
        @forelse ($historico as $registro)
            <tr>
                <td>{{ $registro->criado_em->timezone('America/Sao_Paulo')->format('d/m/Y H:i') }}</td>
                <td>{{ $segmentos[$registro->dados['segmento']]['nome'] ?? $registro->dados['segmento'] }}</td>
                <td>{{ $modos[$registro->dados['de']] ?? $registro->dados['de'] }}</td>
                <td>{{ $modos[$registro->dados['para']] ?? $registro->dados['para'] }}</td>
                <td>{{ $registro->dados['justificativa'] }}</td>
            </tr>
        @empty
            <tr><td colspan="5">Nenhuma mudança registrada.</td></tr>
        @endforelse
        </tbody>
    </table>
@endsection
