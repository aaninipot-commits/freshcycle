@if ($errors->any() && old('_modal') === $modal)
    <div class="alert-error">@foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>
@endif
