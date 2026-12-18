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
