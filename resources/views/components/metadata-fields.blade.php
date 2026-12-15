{{-- Pares clave/valor para `metadata` (máx. 50; clave ≤ 40, valor ≤ 500). --}}
<fieldset data-metadata>
    <legend class="label">Metadata <span class="font-normal text-gray-500">(opcional, máx. 50 pares)</span></legend>
    <x-field-error name="metadata" />

    <div data-metadata-rows class="mt-2 space-y-2">
        @foreach (old('metadata', []) as $i => $row)
            <x-metadata-row :index="$i" :row="is_array($row) ? $row : []" />
        @endforeach
    </div>

    <button type="button" data-metadata-add class="mt-2 inline-flex min-h-[2.75rem] items-center text-sm link sm:min-h-0">+ Agregar campo</button>

    <template data-metadata-template>
        <x-metadata-row index="__INDEX__" :row="[]" />
    </template>
</fieldset>
