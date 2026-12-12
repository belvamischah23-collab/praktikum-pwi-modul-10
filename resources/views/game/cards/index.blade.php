@extends('game.layouts.portal')

@section('title', 'Cards')
@section('breadcrumb', 'MediClash / Cards')

@section('content')
    <section class="intro">
        <p class="eyebrow">CARD MASTER DATA</p>
        <h1>Master Data Kartu</h1>
        <p>Kelola daftar kartu, damage, efek, batas pemakaian per battle, dan cost energi untuk Unity.</p>
    </section>

    <details class="drawer">
        <summary>+ Tambah Kartu Baru</summary>
        <div class="panel-body">
            <form method="POST" action="{{ route('game.cards.store') }}" class="form-grid">
                @csrf
                <div class="form-group">
                    <label>Card Code</label>
                    <input type="text" name="card_code" required placeholder="card_paracetamol">
                </div>
                <div class="form-group">
                    <label>Nama Kartu</label>
                    <input type="text" name="name" required placeholder="Paracetamol Blast">
                </div>
                <div class="form-group">
                    <label>Tipe</label>
                    <select name="type">
                        @foreach (['attack', 'heal', 'defense', 'buff', 'debuff'] as $cardType)
                            <option value="{{ $cardType }}">{{ $cardType }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group">
                    <label>Damage</label>
                    <input type="number" name="damage" value="0" min="0" required>
                </div>
                <div class="form-group">
                    <label>Energy Cost</label>
                    <input type="number" name="energy_cost" value="1" min="0" required>
                </div>
                <div class="form-group">
                    <label>Max Pakai / Battle</label>
                    <input type="number" name="max_uses_per_battle" min="1" placeholder="Kosong = unlimited">
                </div>
                <div class="form-group">
                    <label>Effect Type</label>
                    <input type="text" name="effect_type" placeholder="burn / heal / shield">
                </div>
                <div class="form-group">
                    <label>Effect Value</label>
                    <input type="number" name="effect_value" placeholder="5">
                </div>
                <div class="form-group">
                    <label>Status Aktif</label>
                    <select name="is_active">
                        <option value="1">Aktif</option>
                        <option value="0">Nonaktif</option>
                    </select>
                </div>
                <div class="form-group full">
                    <label>Deskripsi Efek</label>
                    <input type="text" name="effect_description" placeholder="Memberikan 5 damage bakar selama 2 turn">
                </div>
                <div class="form-group full">
                    <label>Deskripsi Kartu</label>
                    <textarea name="description" rows="2"></textarea>
                </div>
                <div class="full">
                    <button type="submit">Simpan Kartu</button>
                </div>
            </form>
        </div>
    </details>

    <section class="panel">
        <div class="panel-heading">
            <div>
                <h2>Daftar Kartu</h2>
                <p>{{ $cards->total() }} kartu terdaftar</p>
            </div>
            <form method="GET" action="{{ route('game.cards.index') }}" class="search">
                <select name="type" style="width: 160px;">
                    <option value="">Semua Tipe</option>
                    @foreach (['attack', 'heal', 'defense', 'buff', 'debuff'] as $cardType)
                        <option value="{{ $cardType }}" @selected($type === $cardType)>{{ ucfirst($cardType) }}</option>
                    @endforeach
                </select>
                <button type="submit">Filter</button>
                @if ($type)
                    <a class="reset" href="{{ route('game.cards.index') }}">Reset</a>
                @endif
            </form>
        </div>

        <div class="table-scroll">
            <table>
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Nama</th>
                        <th>Tipe</th>
                        <th>Damage / Cost</th>
                        <th>Efek</th>
                        <th>Max Pakai</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($cards as $card)
                        <tr>
                            <td class="muted"><code>{{ $card->card_code }}</code></td>
                            <td class="username">{{ $card->name }}</td>
                            <td><span class="badge">{{ $card->type }}</span></td>
                            <td>{{ $card->damage }} DMG · {{ $card->energy_cost }} Cost</td>
                            <td class="muted">
                                {{ $card->effect_type ? $card->effect_type . ' (' . ($card->effect_value ?? 0) . ')' : '-' }}
                            </td>
                            <td class="muted">{{ $card->max_uses_per_battle ?? 'Unlimited' }}</td>
                            <td>
                                <span class="status {{ $card->is_active ? 'active' : 'unknown' }}">
                                    {{ $card->is_active ? 'active' : 'off' }}
                                </span>
                            </td>
                            <td>
                                <div class="inline-actions">
                                    <form method="POST" action="{{ route('game.cards.destroy', $card) }}"
                                          onsubmit="return confirm('Hapus kartu {{ $card->name }}?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn-danger btn-sm">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        <tr>
                            <td colspan="8" style="padding: 8px 20px; background: #131722;">
                                <details>
                                    <summary style="cursor: pointer; color: var(--accent); font-size: 12px;">Edit {{ $card->name }}</summary>
                                    <form method="POST" action="{{ route('game.cards.update', $card) }}" class="form-grid" style="margin-top: 12px;">
                                        @csrf
                                        @method('PUT')
                                        <div class="form-group">
                                            <label>Card Code</label>
                                            <input type="text" name="card_code" value="{{ $card->card_code }}" required>
                                        </div>
                                        <div class="form-group">
                                            <label>Nama</label>
                                            <input type="text" name="name" value="{{ $card->name }}" required>
                                        </div>
                                        <div class="form-group">
                                            <label>Tipe</label>
                                            <select name="type">
                                                @foreach (['attack', 'heal', 'defense', 'buff', 'debuff'] as $cardType)
                                                    <option value="{{ $cardType }}" @selected($card->type === $cardType)>{{ $cardType }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="form-group">
                                            <label>Damage</label>
                                            <input type="number" name="damage" value="{{ $card->damage }}" min="0" required>
                                        </div>
                                        <div class="form-group">
                                            <label>Energy Cost</label>
                                            <input type="number" name="energy_cost" value="{{ $card->energy_cost }}" min="0" required>
                                        </div>
                                        <div class="form-group">
                                            <label>Max Pakai</label>
                                            <input type="number" name="max_uses_per_battle" value="{{ $card->max_uses_per_battle }}" min="1">
                                        </div>
                                        <div class="form-group">
                                            <label>Effect Type</label>
                                            <input type="text" name="effect_type" value="{{ $card->effect_type }}">
                                        </div>
                                        <div class="form-group">
                                            <label>Effect Value</label>
                                            <input type="number" name="effect_value" value="{{ $card->effect_value }}">
                                        </div>
                                        <div class="form-group">
                                            <label>Aktif</label>
                                            <select name="is_active">
                                                <option value="1" @selected($card->is_active)>Aktif</option>
                                                <option value="0" @selected(! $card->is_active)>Nonaktif</option>
                                            </select>
                                        </div>
                                        <div class="form-group full">
                                            <label>Deskripsi Efek</label>
                                            <input type="text" name="effect_description" value="{{ $card->effect_description }}">
                                        </div>
                                        <div class="full">
                                            <button type="submit" class="btn-sm">Update Kartu</button>
                                        </div>
                                    </form>
                                </details>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="empty">Belum ada data kartu.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <footer class="panel-footer">
            <span>Menampilkan {{ $cards->firstItem() ?? 0 }}–{{ $cards->lastItem() ?? 0 }} dari {{ $cards->total() }} kartu</span>
            @if ($cards->hasPages())
                <nav class="pagination">
                    @if ($cards->previousPageUrl())
                        <a href="{{ $cards->previousPageUrl() }}">Sebelumnya</a>
                    @else
                        <span class="inactive">Sebelumnya</span>
                    @endif
                    <span>{{ $cards->currentPage() }} / {{ $cards->lastPage() }}</span>
                    @if ($cards->nextPageUrl())
                        <a href="{{ $cards->nextPageUrl() }}">Berikutnya</a>
                    @else
                        <span class="inactive">Berikutnya</span>
                    @endif
                </nav>
            @endif
        </footer>
    </section>
@endsection
