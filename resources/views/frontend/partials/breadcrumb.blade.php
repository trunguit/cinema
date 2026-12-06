{{-- Breadcrumb: pass `$current` and optionally `$ancestors` (list of ['url' => ..., 'name' => ...]). --}}
<nav class="page-breadcrumb" aria-label="Breadcrumb">
    <ol>
        <li><a href="{{ $homeUrl }}" title="Home"><i class="fas fa-home" aria-hidden="true"></i><span class="sr-only">Home</span></a></li>
        @foreach ($ancestors ?? [] as $ancestor)
            <li><a href="{{ $ancestor['url'] }}">{{ $ancestor['name'] }}</a></li>
        @endforeach
        <li class="page-breadcrumb-current" aria-current="page">{{ $current }}</li>
    </ol>
</nav>
