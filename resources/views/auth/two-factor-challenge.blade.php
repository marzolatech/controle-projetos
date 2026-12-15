@extends('layouts.base')
@section('titulo', 'Verificação em dois fatores')
@section('conteudo')
    @if ($errors->any())
        <p class="erro" role="alert">{{ $errors->first() }}</p>
    @endif
    <form method="POST" action="{{ route('two-factor.login.store') }}">
        @csrf
        <label for="code">Código do aplicativo autenticador</label>
        <input id="code" name="code" type="text" inputmode="numeric" autocomplete="one-time-code" maxlength="6" placeholder="000000" required autofocus>
        @if (\App\Models\DispositivoConfiavel::habilitado())
            <label class="opcao"><input type="checkbox" name="confiar_dispositivo" value="1">
                Confiar neste dispositivo por {{ config('seguranca.dispositivo_confiavel_dias') }} dias</label>
            <p><small>Neste navegador, o código do aplicativo não será pedido de novo até lá (a senha continua obrigatória). Não marque em computador compartilhado ou público.</small></p>
        @endif
        <p class="esqueci"><a href="#" data-modal="ajuda-acesso">Perdeu a senha ou o acesso ao autenticador?</a></p>
        <button type="submit">Verificar</button>
    </form>
    @include('auth._ajuda-acesso')
@endsection
