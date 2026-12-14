@extends('layouts.base')
@section('titulo', 'Verificação em dois fatores')
@section('conteudo')
    @if ($errors->any())
        <p class="erro" role="alert">{{ $errors->first() }}</p>
    @endif
    <form method="POST" action="{{ route('two-factor.login.store') }}">
        @csrf
        <label for="code">Código do aplicativo autenticador</label>
        <input id="code" name="code" type="text" inputmode="numeric" autocomplete="one-time-code" autofocus>
        <label for="recovery_code">Ou um código de recuperação</label>
        <input id="recovery_code" name="recovery_code" type="text" autocomplete="off">
        @if (\App\Models\DispositivoConfiavel::habilitado())
            <label class="opcao"><input type="checkbox" name="confiar_dispositivo" value="1">
                Confiar neste dispositivo por {{ config('seguranca.dispositivo_confiavel_dias') }} dias</label>
            <p><small>Neste navegador, o código do aplicativo não será pedido de novo até lá (a senha continua obrigatória). Não marque em computador compartilhado ou público. Não vale quando você usa um código de recuperação.</small></p>
        @endif
        <button type="submit">Verificar</button>
    </form>
@endsection
