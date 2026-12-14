{{-- Variaveis: $marcadas (codigos marcados), $permitidas (codigos que o usuario pode conceder), $desabilitar (bool) --}}
@foreach (\App\Support\Permissoes::areas() as $area => $dados)
    <fieldset>
        <legend>{{ $dados['rotulo'] }}</legend>
        @foreach ($dados['acoes'] as $acao => $rotulo)
            @php($codigo = $area.'.'.$acao)
            <label class="opcao">
                <input type="checkbox" name="permissoes[]" value="{{ $codigo }}"
                    @checked(in_array($codigo, old('permissoes', $marcadas), true))
                    @disabled(($desabilitar ?? false) || ! in_array($codigo, $permitidas, true))>
                {{ $rotulo }}
            </label>
        @endforeach
    </fieldset>
@endforeach
