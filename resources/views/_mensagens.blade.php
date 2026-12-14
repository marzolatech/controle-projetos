@if (session('status'))
    <p class="aviso" role="status">{{ session('status') }}</p>
@endif
@if (session('avisos'))
    <div class="atencao" role="status">
        <strong>Liberada com avisos (segmentos em modo aviso):</strong>
        <ul>@foreach (session('avisos') as $aviso)<li>{{ $aviso }}</li>@endforeach</ul>
    </div>
@endif
@if ($errors->any() && ! old('_modal'))
    <div class="erro" role="alert">
        @foreach ($errors->all() as $erro)<div>{{ $erro }}</div>@endforeach
    </div>
@endif
