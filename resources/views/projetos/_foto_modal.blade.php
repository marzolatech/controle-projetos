@php($editar = auth()->user()->can('projetos.editar'))
<x-modal id="foto-projeto" titulo="Foto do projeto">
    <div class="foto-modal" id="foto-modal" data-url-foto="{{ $projeto->fotoUrl() ?? '' }}">
        <div class="foto-visor" id="foto-visor">
            @if ($projeto->fotoUrl())
                <img src="{{ $projeto->fotoUrl() }}" alt="Foto do projeto {{ $projeto->codigo }}">
            @else
                <div class="foto-vazia-grande" role="img" aria-label="Projeto sem foto">@include('layouts._icone', ['nome' => 'olho', 'tamanho' => 56])</div>
                <p class="vazio">Este projeto ainda não tem foto.@if ($editar) Insira uma imagem para identificá-lo na lista e nas fichas.@endif</p>
            @endif
        </div>

        @if ($editar)
            <div class="foto-acoes" id="foto-acoes-visor">
                <button type="button" id="foto-abrir-editor">{{ $projeto->fotoUrl() ? 'Editar' : 'Inserir imagem' }}</button>
            </div>

            <div class="foto-editor" id="foto-editor" hidden>
                <div class="foto-barra">
                    <label class="botao-arquivo" for="foto-arquivo">Enviar outra imagem</label>
                    <input id="foto-arquivo" type="file" accept="image/jpeg,image/png,image/webp" class="so-leitor">
                    <button type="button" class="secundario" id="foto-girar-esq" title="Girar 90° para a esquerda">⟲ Girar</button>
                    <button type="button" class="secundario" id="foto-girar-dir" title="Girar 90° para a direita">Girar ⟳</button>
                    <button type="button" class="secundario" id="foto-espelhar" title="Espelhar na horizontal">Espelhar</button>
                    <button type="button" class="secundario" id="foto-quadrado" title="Selecionar o maior quadrado central">Quadrado</button>
                    <button type="button" class="secundario" id="foto-cortar" disabled title="Arraste sobre a imagem para escolher a área">Cortar seleção</button>
                    <button type="button" class="secundario" id="foto-restaurar">Restaurar original</button>
                </div>
                <div class="foto-tela"><canvas id="foto-canvas" width="640" height="420" aria-label="Pré-visualização da edição da foto"></canvas></div>
                <p class="vazio" id="foto-dica">Arraste sobre a imagem para escolher a área a manter e clique em “Cortar seleção”.</p>
                <div class="foto-ajustes">
                    <label for="foto-brilho">Brilho <output id="foto-brilho-valor">0</output></label>
                    <input id="foto-brilho" type="range" min="-100" max="100" value="0" step="1">
                    <label for="foto-contraste">Contraste <output id="foto-contraste-valor">0</output></label>
                    <input id="foto-contraste" type="range" min="-100" max="100" value="0" step="1">
                </div>
                <div class="foto-rodape">
                    @if ($projeto->foto_path)
                        <form method="POST" action="{{ route('projetos.foto.remover', $projeto) }}" class="linha">
                            @csrf @method('DELETE')
                            <button type="submit" class="secundario perigo">Remover foto</button>
                        </form>
                    @endif
                    <span class="espaco"></span>
                    <button type="button" class="secundario" id="foto-cancelar">Cancelar</button>
                    <button type="button" id="foto-salvar" disabled>Salvar foto</button>
                </div>
            </div>

            <form method="POST" action="{{ route('projetos.foto.salvar', $projeto) }}" enctype="multipart/form-data" id="foto-form" hidden>
                @csrf
                <input type="file" name="foto" id="foto-saida">
            </form>
        @endif
    </div>
</x-modal>
