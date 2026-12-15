@props(['metadata' => null, 'title' => 'Metadata'])

@if (! empty($metadata))
    <div class="card">
        <h2 class="mb-3 font-semibold">{{ $title }}</h2>
        <dl class="dl">
            @foreach ($metadata as $key => $value)
                @php
                    $display = match (true) {
                        $value === null => 'null',
                        is_bool($value) => $value ? 'true' : 'false',
                        is_scalar($value) => (string) $value,
                        default => json_encode($value, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT),
                    };
                @endphp
                <dt>{{ $key }}</dt>
                <dd>@if (is_array($value))<pre class="whitespace-pre-wrap text-xs">{{ $display }}</pre>@else{{ $display }}@endif</dd>
            @endforeach
        </dl>
    </div>
@endif
