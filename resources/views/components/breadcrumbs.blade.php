@props([
    'items' => [],
    'class' => '',
])

@if(!empty($items))
    <nav aria-label="breadcrumb" class="{{ $class }}">
        <ol class="breadcrumb m-0">
            @foreach($items as $item)
                @php
                    $isLast = $loop->last;
                    $label = $item['label'] ?? '';
                    $url = $item['url'] ?? null;
                @endphp

                @if($url && !$isLast)
                    <li class="breadcrumb-item">
                        <a href="{{ $url }}">{{ $label }}</a>
                    </li>
                @else
                    <li class="breadcrumb-item {{ $isLast ? 'active' : '' }}" @if($isLast) aria-current="page" @endif>
                        {{ $label }}
                    </li>
                @endif
            @endforeach
        </ol>
    </nav>
@endif

