@extends('layouts.app')
@section('titulo', 'Projetos')
@section('acoes-topo')
    <label class="chave" title="Alternar entre lista e fichas">
        <span>Lista</span>
        <input type="checkbox" id="ver-fichas" role="switch">
        <i class="chave-trilho" aria-hidden="true"></i>
        <span>Fichas</span>
    </label>
    <label class="marcar-imagens"><input type="checkbox" id="ver-imagens" checked> Imagens</label>
    @can('projetos.criar')
        <button type="button" class="botao-icone" data-modal="novo-projeto">Novo projeto</button>
    @endcan
@endsection
@section('conteudo')
    @include('_mensagens')
    <section class="painel-card filtros-projetos">
        <form method="GET" action="{{ route('projetos.index') }}" class="filtros-linha">
            <div class="filtro"><label for="f-q">Buscar</label><input id="f-q" type="search" name="q" value="{{ $filtros['q'] ?? '' }}" maxlength="100" placeholder="Código ou nome"></div>
            <div class="filtro"><label for="f-fase">Fase</label>
                <select id="f-fase" name="fase"><option value="">Todas</option>@foreach (config('engenharia.fases') as $n => $nome)<option value="{{ $n }}" @selected(($filtros['fase'] ?? null) === $n)>{{ $n }} · {{ $nome }}</option>@endforeach</select></div>
            <div class="filtro"><label for="f-resp">Responsável</label>
                <select id="f-resp" name="responsavel"><option value="">Todos</option>@foreach ($usuarios as $u)<option value="{{ $u->id }}" @selected(($filtros['responsavel'] ?? null) === $u->id)>{{ $u->name }}</option>@endforeach</select></div>
            @foreach ($campos as $c)
                @php $atual = $filtros['cp'][$c->id] ?? ''; @endphp
                <div class="filtro"><label for="f-cp-{{ $c->id }}">{{ $c->nome }}</label>
                    @if (in_array($c->tipo, ['lista', 'sim_nao']))
                        <select id="f-cp-{{ $c->id }}" name="cp[{{ $c->id }}]"><option value="">Todos</option>@foreach ($c->escolhas() as $valor => $texto)<option value="{{ $valor }}" @selected((string) $atual === (string) $valor)>{{ $texto }}</option>@endforeach</select>
                    @else
                        <input id="f-cp-{{ $c->id }}" type="{{ $c->tipo === 'data' ? 'date' : 'text' }}" name="cp[{{ $c->id }}]" value="{{ $atual }}" maxlength="100">
                    @endif
                </div>
            @endforeach
            <div class="filtro filtro-botoes"><button type="submit">Filtrar</button>@if ($filtrando)<a href="{{ route('projetos.index') }}">Limpar</a>@endif</div>
        </form>

        @if ($errors->has('visao'))<div class="erro" role="alert">{{ $errors->first('visao') }}</div>@endif
        <div class="visoes">
            <strong>Visões:</strong>
            @forelse ($visoes as $v)
                <span class="visao @if ($visaoAtual?->id === $v->id) ativa @endif">
                    <a href="{{ route('projetos.index', ['visao' => $v->id]) }}">{{ $v->nome }}@if ($v->compartilhada) <small>(empresa)</small>@endif</a>
                    @if ($v->user_id === auth()->id() || ($v->compartilhada && auth()->user()->can('configuracoes.alterar')))
                        <form method="POST" action="{{ route('projetos.visoes.remover', $v) }}" class="linha">@csrf @method('DELETE')<button type="submit" class="secundario" aria-label="Remover a visão {{ $v->nome }}">×</button></form>
                    @endif
                </span>
            @empty
                <span class="vazio">nenhuma salva ainda</span>
            @endforelse
        </div>
        @if ($filtrando && ! $visaoAtual)
            <form method="POST" action="{{ route('projetos.visoes.criar') }}" class="filtros-linha">
                @csrf
                @if ($filtros['q'])<input type="hidden" name="filtros[q]" value="{{ $filtros['q'] }}">@endif
                @if ($filtros['fase'] !== null)<input type="hidden" name="filtros[fase]" value="{{ $filtros['fase'] }}">@endif
                @if ($filtros['responsavel'])<input type="hidden" name="filtros[responsavel]" value="{{ $filtros['responsavel'] }}">@endif
                @foreach ($filtros['cp'] as $id => $valor)<input type="hidden" name="filtros[cp][{{ $id }}]" value="{{ $valor }}">@endforeach
                <div class="filtro"><label for="v-nome">Salvar estes filtros como visão</label><input id="v-nome" name="nome" maxlength="60" required placeholder="Nome da visão"></div>
                @can('projetos.editar')<label class="opcao"><input type="checkbox" name="compartilhada" value="1"> Compartilhar com a empresa</label>@endcan
                <div class="filtro filtro-botoes"><button type="submit" class="secundario">Salvar visão</button></div>
            </form>
        @endif
    </section>

    <div id="lista-projetos" class="visao-lista">
        <section class="painel-card tabela-projetos">
            <table>
                <thead><tr><th class="col-imagem">Imagem</th><th>Código</th><th>Projeto</th><th>Fase</th><th>Responsável</th></tr></thead>
                <tbody>
                @forelse ($projetos as $projeto)
                    <tr>
                        <td class="col-imagem">
                            <a href="{{ route('projetos.show', $projeto) }}" tabindex="-1" aria-hidden="true">
                                @if ($projeto->fotoUrl())<img class="miniatura" src="{{ $projeto->fotoUrl() }}" alt="" width="48" height="48" loading="lazy">@else<span class="miniatura vazia">@include('layouts._icone', ['nome' => 'projetos', 'tamanho' => 22])</span>@endif
                            </a>
                        </td>
                        <td><a href="{{ route('projetos.show', $projeto) }}">{{ $projeto->codigo }}</a></td>
                        <td>{{ $projeto->nome }}</td>
                        <td>{{ $projeto->fase_atual }} · {{ $projeto->nomeDaFase() }}</td>
                        <td>{{ $projeto->responsavel?->name ?? '-' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="vazio">Nenhum projeto cadastrado.</td></tr>
                @endforelse
                </tbody>
            </table>
        </section>

        <ul class="fichas" aria-label="Projetos em fichas">
            @forelse ($projetos as $projeto)
                <li class="ficha">
                    <a href="{{ route('projetos.show', $projeto) }}">
                        <span class="ficha-imagem col-imagem">
                            @if ($projeto->fotoUrl())<img src="{{ $projeto->fotoUrl() }}" alt="" loading="lazy">@else<span class="miniatura vazia">@include('layouts._icone', ['nome' => 'projetos', 'tamanho' => 40])</span>@endif
                        </span>
                        <span class="ficha-corpo">
                            <small class="ficha-codigo">{{ $projeto->codigo }}</small>
                            <strong>{{ $projeto->nome }}</strong>
                            <span class="chip-fase">{{ $projeto->fase_atual }} · {{ $projeto->nomeDaFase() }}</span>
                            <span class="trilha-fases" aria-hidden="true">@for ($i = 0; $i <= \App\Models\Projeto::FASE_MAXIMA; $i++)<i @class(['feito' => $i <= $projeto->fase_atual])></i>@endfor</span>
                            <small>{{ $projeto->responsavel?->name ?? 'Sem responsável' }}</small>
                        </span>
                    </a>
                </li>
            @empty
                <li class="vazio">Nenhum projeto cadastrado.</li>
            @endforelse
        </ul>
    </div>

    @can('projetos.criar')
        <x-modal id="novo-projeto" titulo="Novo projeto" :abrir="$errors->any() && old('_modal') === 'novo-projeto'">
            @include('_erros_modal', ['id' => 'novo-projeto'])
            @include('projetos._form', ['projeto' => new \App\Models\Projeto, 'usuarios' => $usuarios, 'modal' => 'novo-projeto'])
        </x-modal>
    @endcan
@endsection
@push('scripts')
    <script src="{{ \App\Support\Assets::url('js/lista-projetos.js') }}" defer></script>
@endpush
