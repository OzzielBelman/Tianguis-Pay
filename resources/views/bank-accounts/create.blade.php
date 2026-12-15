@extends('layouts.app')
@section('title', 'Registrar cuenta')

@section('content')
    <x-page-header title="Registrar cuenta bancaria" subtitle="POST /bank-account — Banxico la activa en hasta 5 días hábiles">
        <a href="{{ route('bank-accounts.index') }}" class="btn">Cuentas</a>
    </x-page-header>

    <form method="POST" action="{{ route('bank-accounts.store') }}" data-once class="card space-y-5">
        @csrf

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="alias" class="label">Alias *</label>
                <input id="alias" name="alias" maxlength="255" required value="{{ old('alias') }}" class="input" placeholder="Sucursal Centro">
                <x-field-error name="alias" />
            </div>
            <div>
                <label for="entity" class="label">Tipo de titular *</label>
                <select id="entity" name="entity" required class="input">
                    @foreach ($entities as $entity)
                        <option value="{{ $entity->value }}" @selected(old('entity', 'BUSINESS') === $entity->value)>{{ $entity->label() }}</option>
                    @endforeach
                </select>
                <x-field-error name="entity" />
            </div>
        </div>

        <div>
            <label for="name" class="label">Nombre completo del titular *</label>
            <input id="name" name="name" maxlength="255" required value="{{ old('name') }}" class="input" autocomplete="off">
            <p class="hint">Razón social o nombre legal, tal como aparece en el banco.</p>
            <x-field-error name="name" />
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="clabe" class="label">CLABE *</label>
                <input id="clabe" name="clabe" inputmode="numeric" maxlength="22" required value="{{ old('clabe') }}"
                       class="input font-mono" autocomplete="off" placeholder="18 dígitos">
                <p class="hint">Se valida el dígito verificador. El banco debe tener CoDi habilitado.</p>
                <x-field-error name="clabe" />
            </div>
            <div>
                <label for="tax_id" class="label">RFC</label>
                <input id="tax_id" name="tax_id" maxlength="13" value="{{ old('tax_id') }}" class="input font-mono uppercase" autocomplete="off">
                <p class="hint">Opcional. 12 caracteres (moral) o 13 (física).</p>
                <x-field-error name="tax_id" />
            </div>
        </div>

        <button type="submit" class="btn btn-primary btn-mobile-block" data-loading="Registrando…">Registrar cuenta</button>
    </form>
@endsection
