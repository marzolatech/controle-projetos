@extends('layouts.app')
@section('titulo', 'Dados da empresa')
@section('conteudo')
    @include('_mensagens')
    <p>Empresa: <strong>{{ $empresa->nome }}</strong>@if ($empresa->cnpj) · CNPJ {{ $empresa->cnpj }}@endif</p>
    <h2>Logo</h2>
    @if ($empresa->logo_path)
        <p><img class="logo-previa" src="{{ route('empresa.logo') }}?v={{ md5($empresa->logo_path) }}" alt="Logo atual"></p>
    @else
        <p>Nenhum logo enviado. O nome da empresa aparece no topo.</p>
    @endif
    @can('configuracoes.alterar')
        <form method="POST" action="{{ route('configuracoes.empresa.update') }}" enctype="multipart/form-data" class="formulario">
            @csrf
            <label for="logo">Enviar novo logo (JPG, PNG ou WEBP, até 2 MB; SVG não é aceito)</label>
            <input id="logo" name="logo" type="file" accept="image/jpeg,image/png,image/webp">
            @if ($empresa->logo_path)
                <label class="opcao"><input type="checkbox" name="remover_logo" value="1"> Remover o logo atual</label>
            @endif
            <label for="senha_atual">Sua senha (para confirmar a alteração)</label>
            <input id="senha_atual" name="senha_atual" type="password" autocomplete="current-password" required>
            <button type="submit">Salvar logo</button>
        </form>
    @endcan
@endsection
