@extends('game.layouts.admin')

@section('page_title', $card->exists ? 'Edit Card' : 'Add Card')

@section('content')
<section class="intro">
    <h1>{{ $card->exists ? 'Edit Card' : 'Add Card' }}</h1>
    <p><a class="detail-link" href="{{ route('game.cards.index') }}">← Card Catalog</a></p>
</section>

@if ($errors->any())
    <div class="alert-error" role="alert">
        <strong>Perubahan tidak dapat disimpan.</strong>
        <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
    </div>
@endif

<section class="panel">
    <div class="panel-heading"><div><h2>Card Information</h2><p>Data katalog untuk referensi dan integrasi Unity.</p></div></div>
    <form method="POST" action="{{ $card->exists ? route('game.cards.update', $card) : route('game.cards.store') }}" class="card-form">
        @csrf
        @if ($card->exists) @method('PATCH') @endif
        <div class="card-form-grid">
            <div class="form-group">
                <label for="card-code">Card Code</label>
                <input id="card-code" name="card_code" value="{{ $card->exists ? $card->card_code : old('card_code') }}" maxlength="60" pattern="[a-z0-9_]+" @readonly($card->exists) required>
                <small class="field-hint">Huruf kecil, angka, underscore; kode tetap setelah dibuat.</small>
            </div>
            <div class="form-group">
                <label for="name">Card Name</label>
                <input id="name" name="name" value="{{ old('name', $card->name) }}" maxlength="100" required>
            </div>
            <div class="form-group">
                <label for="type">Type</label>
                <select id="type" name="type" required>
                    @foreach ($types as $type)
                        <option value="{{ $type }}" @selected(old('type', $card->type) === $type)>{{ ucfirst($type) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="form-group">
                <label for="damage">Base Damage</label>
                <input type="number" id="damage" name="damage" min="0" max="1000" value="{{ old('damage', $card->damage) }}" required>
            </div>
            <div class="form-group">
                <label for="max-uses">Max Uses per Battle</label>
                <input type="number" id="max-uses" name="max_uses_per_battle" min="1" max="100" value="{{ old('max_uses_per_battle', $card->max_uses_per_battle) }}">
                <small class="field-hint">Kosong jika belum ditetapkan.</small>
            </div>
            <div class="form-group">
                <label for="energy-cost">Energy Cost</label>
                <input type="number" id="energy-cost" name="energy_cost" min="0" max="1000" value="{{ old('energy_cost', $card->energy_cost) }}" required>
            </div>
            <div class="form-group">
                <label for="effect-type">Effect Type</label>
                <input id="effect-type" name="effect_type" maxlength="50" value="{{ old('effect_type', $card->effect_type) }}">
            </div>
            <div class="form-group">
                <label for="effect-value">Effect Value</label>
                <input type="number" id="effect-value" name="effect_value" min="-1000" max="1000" value="{{ old('effect_value', $card->effect_value) }}">
            </div>
            <div class="form-group">
                <label for="is-active">Status</label>
                <select id="is-active" name="is_active" required>
                    <option value="1" @selected((string) old('is_active', (int) $card->is_active) === '1')>Active</option>
                    <option value="0" @selected((string) old('is_active', (int) $card->is_active) === '0')>Inactive</option>
                </select>
            </div>
        </div>
        <div class="form-group">
            <label for="effect-description">Effect Description</label>
            <textarea id="effect-description" name="effect_description" maxlength="500">{{ old('effect_description', $card->effect_description) }}</textarea>
        </div>
        <div class="form-group">
            <label for="description">Description</label>
            <textarea id="description" name="description" maxlength="1000">{{ old('description', $card->description) }}</textarea>
        </div>
        <footer class="dialog-footer">
            <a class="card-secondary" href="{{ route('game.cards.index') }}">Cancel</a>
            <button type="submit">{{ $card->exists ? 'Save Changes' : 'Create Card' }}</button>
        </footer>
    </form>
</section>

@if ($card->exists && $card->is_active)
<section class="panel card-archive">
    <div class="panel-heading"><div><h2>Deactivate Card</h2><p>Kartu tetap tersimpan dan dapat diaktifkan kembali.</p></div></div>
    <form method="POST" class="card-form" action="{{ route('game.cards.archive', $card) }}">
        @csrf @method('PATCH')
        <div class="form-group">
            <label for="confirm-code">Ketik kode kartu {{ $card->card_code }} untuk konfirmasi</label>
            <input id="confirm-code" name="confirm_code" maxlength="60" autocomplete="off" required>
        </div>
        <footer class="dialog-footer"><button class="button-danger" type="submit">Deactivate Card</button></footer>
    </form>
</section>
@endif
@endsection
