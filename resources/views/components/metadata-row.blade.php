@props(['index', 'row' => []])

{{-- Móvil: clave + quitar en la primera línea, valor debajo. sm+: todo en una fila. --}}
<div data-metadata-row class="rounded-lg bg-gray-50 p-2 sm:bg-transparent sm:p-0">
    <div class="grid grid-cols-[1fr_auto] gap-2 sm:grid-cols-[minmax(0,1fr)_minmax(0,2fr)_auto]">
        <input name="metadata[{{ $index }}][key]" value="{{ $row['key'] ?? '' }}" maxlength="40" placeholder="clave"
               aria-label="Clave" class="input mt-0 min-w-0">
        <button type="button" data-metadata-remove aria-label="Quitar campo"
                class="inline-flex h-11 w-11 items-center justify-center rounded-lg text-red-600 hover:bg-red-50 sm:order-3 sm:h-auto sm:w-10">✕</button>
        <input name="metadata[{{ $index }}][value]" value="{{ $row['value'] ?? '' }}" maxlength="500" placeholder="valor"
               aria-label="Valor" class="input col-span-2 mt-0 min-w-0 sm:order-2 sm:col-span-1">
    </div>
    @if (is_int($index))
        <x-field-error :name="'metadata.' . $index . '.key'" />
        <x-field-error :name="'metadata.' . $index . '.value'" />
    @endif
</div>
