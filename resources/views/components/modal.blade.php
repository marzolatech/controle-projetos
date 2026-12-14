@props(['id', 'titulo', 'abrir' => false])
@push('modais')
<dialog class="modal" id="{{ $id }}" aria-labelledby="{{ $id }}-titulo" @if ($abrir) data-abrir @endif>
    <div class="modal-cabecalho">
        <h2 id="{{ $id }}-titulo">{{ $titulo }}</h2>
        <button type="button" class="botao-icone" data-fechar-modal aria-label="Fechar">@include('layouts._icone', ['nome' => 'fechar'])</button>
    </div>
    <div class="modal-corpo">{{ $slot }}</div>
</dialog>
@endpush
