@if ($errors->any() && old('_modal') === $id)
    <div class="erro" role="alert">
        @foreach ($errors->all() as $erro)<div>{{ $erro }}</div>@endforeach
    </div>
@endif
