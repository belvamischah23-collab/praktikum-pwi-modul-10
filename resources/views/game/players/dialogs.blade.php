
@php
    $reopen = is_string(old('dialog')) ? old('dialog') : '';
@endphp

<div id="player-dialogs" data-reopen="{{ $reopen }}">

    {{-- ADD PLAYER --}}

    <dialog id="add-player" class="player-dialog" aria-labelledby="add-title">

        <header class="dialog-header">
            <div>
                <p class="eyebrow">NEW ACCOUNT</p>
                <h2 id="add-title">Add Player</h2>
            </div>

            <button type="button" class="dialog-close" data-close-dialog aria-label="Tutup">×</button>
        </header>

        <form method="POST"
              action="{{ route('game.players.store') }}"
              class="dialog-form">

            @csrf

            <input type="hidden" name="dialog" value="add-player">

            <div class="form-group">

                <label for="new-username">Username</label>

                <input id="new-username"
                       name="username"
                       type="text"
                       minlength="3"
                       maxlength="20"
                       pattern="[A-Za-z0-9_]+"
                       value="{{ $reopen === 'add-player' && is_string(old('username')) ? old('username') : '' }}"
                       placeholder="Masukkan username"
                       autocomplete="off"
                       required>

                <small class="field-hint">3–20 karakter: huruf, angka, dan underscore.</small>

            </div>

            <div class="form-group">

                <label for="new-password">Password awal</label>

                <input id="new-password"
                       name="password"
                       type="password"
                       minlength="8"
                       maxlength="72"
                       autocomplete="new-password"
                       required>

            </div>

            <div class="form-group">

                <label for="confirm-password">Konfirmasi password</label>

                <input id="confirm-password"
                       name="password_confirmation"
                       type="password"
                       minlength="8"
                       maxlength="72"
                       autocomplete="new-password"
                       required>

                <small class="field-hint">
                    Password tidak dapat dilihat atau diubah oleh admin setelah akun dibuat.
                </small>

            </div>

            <footer class="dialog-footer">
                <button type="button" class="button-secondary" data-close-dialog>Cancel</button>
                <button type="submit">Create Player</button>
            </footer>

        </form>

    </dialog>

    @foreach ($players as $player)

        @php
            $state = $player->effectiveStatus($at);

            $statusLabel = match ($state) {
                'active' => 'Active',
                'temporary' => 'Temporary Ban',
                'permanent' => 'Permanent Ban',
                default => 'Unknown',
            };
        @endphp

        {{-- PLAYER DETAIL --}}

        <dialog id="detail-{{ $player->id }}" class="player-dialog"
                aria-labelledby="detail-title-{{ $player->id }}">

            <header class="dialog-header">
                <div>
                    <p class="eyebrow">ACCOUNT INFORMATION</p>
                    <h2 id="detail-title-{{ $player->id }}">Player Details</h2>
                </div>

                <button type="button" class="dialog-close" data-close-dialog aria-label="Tutup">×</button>
            </header>

            <div class="detail-profile">

                <span class="player-avatar avatar-large">
                    {{ strtoupper(substr($player->username, 0, 1)) }}
                </span>

                <div>
                    <strong>{{ $player->username }}</strong>
                    <small class="player-id">Player #{{ $player->id }}</small>
                </div>

                <span class="status {{ $state }}">{{ $statusLabel }}</span>

            </div>

            <dl class="detail-list">

                <dt>Player ID</dt>
                <dd>#{{ $player->id }}</dd>

                <dt>Username</dt>
                <dd>{{ $player->username }}</dd>

                <dt>Account status</dt>
                <dd>{{ $statusLabel }}</dd>

                <dt>Registered at</dt>
                <dd>{{ $player->created_at?->timezone('Asia/Jakarta')->format('d M Y, H:i') ?? '—' }}</dd>

                <dt>Last login</dt>
                <dd>{{ $player->last_login_at?->timezone('Asia/Jakarta')->format('d M Y, H:i') ?? 'Belum login' }}</dd>

                <dt>Updated at</dt>
                <dd>{{ $player->updated_at?->timezone('Asia/Jakarta')->format('d M Y, H:i') ?? '—' }}</dd>

                @if (in_array($state, ['temporary', 'permanent'], true))

                    <dt>Banned at</dt>
                    <dd>{{ $player->banned_at?->timezone('Asia/Jakarta')->format('d M Y, H:i') ?? '—' }}</dd>

                    <dt>Ban ends at</dt>
                    <dd>{{ $player->banned_until?->timezone('Asia/Jakarta')->format('d M Y, H:i') ?? 'Permanen' }}</dd>

                    <dt>Ban reason</dt>
                    <dd>{{ $player->ban_reason ?? 'Tidak tersedia' }}</dd>

                @endif

            </dl>

            <p class="field-hint">Password akun bersifat rahasia. Seluruh waktu dalam WIB.</p>

            <footer class="dialog-footer">
                <button type="button" class="button-secondary" data-close-dialog>Close</button>
            </footer>

        </dialog>

        {{-- EDIT PLAYER --}}

        <dialog id="edit-{{ $player->id }}" class="player-dialog"
                aria-labelledby="edit-title-{{ $player->id }}">

            <header class="dialog-header">
                <div>
                    <p class="eyebrow">ACCOUNT SETTINGS</p>
                    <h2 id="edit-title-{{ $player->id }}">Edit Player</h2>
                </div>

                <button type="button" class="dialog-close" data-close-dialog aria-label="Tutup">×</button>
            </header>

            <form method="POST"
                  action="{{ route('game.players.update', $player) }}"
                  class="dialog-form">

                @csrf
                @method('PATCH')

                <input type="hidden" name="dialog" value="edit-{{ $player->id }}">

                <div class="form-group">

                    <label for="username-{{ $player->id }}">Username</label>

                    <input id="username-{{ $player->id }}"
                           type="text"
                           name="username"
                           minlength="3"
                           maxlength="20"
                           pattern="[A-Za-z0-9_]+"
                           value="{{ $reopen === 'edit-'.$player->id && is_string(old('username')) ? old('username') : $player->username }}"
                           required>

                </div>

                <p class="field-hint">
                    Admin hanya dapat memperbarui username, bukan password pemain.
                </p>

                <footer class="dialog-footer">
                    <button type="button" class="button-secondary" data-close-dialog>Cancel</button>
                    <button type="submit">Save Changes</button>
                </footer>

            </form>

        </dialog>

        {{-- BAN PLAYER --}}

        @if ($state === 'active' || $reopen === 'ban-'.$player->id)

            <dialog id="ban-{{ $player->id }}" class="player-dialog"
                    aria-labelledby="ban-title-{{ $player->id }}">

                <header class="dialog-header">

                    <div>
                        <p class="eyebrow">ACCOUNT RESTRICTION</p>
                        <h2 id="ban-title-{{ $player->id }}">Ban Player</h2>
                    </div>

                    <button type="button" class="dialog-close" data-close-dialog aria-label="Tutup">×</button>

                </header>

                <p class="dialog-description">
                    Blokir akun <strong>{{ $player->username }}</strong>.
                </p>

                @php
                    $retryBan = $reopen === 'ban-'.$player->id;

                    $oldType = $retryBan ? old('ban_type', 'temporary') : 'temporary';

                    $oldMode = $retryBan ? old('duration_mode', 'preset') : 'preset';

                    $oldReason = $retryBan && is_string(old('ban_reason'))
                        ? old('ban_reason') : '';
                @endphp

                <form method="POST"
                      action="{{ route('game.players.ban', $player) }}"
                      class="dialog-form"
                      data-ban-form>

                    @csrf
                    @method('PATCH')

                    <input type="hidden" name="dialog" value="ban-{{ $player->id }}">

                    <div class="form-group">

                        <label for="ban-type-{{ $player->id }}">Jenis pemblokiran</label>

                        <select id="ban-type-{{ $player->id }}" name="ban_type" data-ban-type required>

                            <option value="temporary" @selected($oldType === 'temporary')>
                                Temporary Ban
                            </option>

                            <option value="permanent" @selected($oldType === 'permanent')>
                                Permanent Ban
                            </option>

                        </select>

                    </div>

                    <div class="ban-duration" data-temporary>

                        <div class="form-group">

                            <label for="duration-{{ $player->id }}">Metode durasi</label>

                            <select id="duration-{{ $player->id }}" name="duration_mode" data-duration-mode>

                                <option value="preset" @selected($oldMode === 'preset')>
                                    Pilihan cepat
                                </option>

                                <option value="custom" @selected($oldMode === 'custom')>
                                    Durasi custom
                                </option>

                                <option value="datetime" @selected($oldMode === 'datetime')>
                                    Tanggal dan jam
                                </option>

                            </select>

                        </div>

                        <div class="form-group" data-duration-field="preset">

                            <label for="preset-{{ $player->id }}">Durasi ban</label>

                            <select id="preset-{{ $player->id }}" name="preset_days">

                                @foreach ([1, 3, 7, 30] as $days)
                                    <option value="{{ $days }}"
                                        @selected((string) ($retryBan && is_scalar(old('preset_days')) ? old('preset_days') : 7) === (string) $days)>
                                        {{ $days }} hari
                                    </option>
                                @endforeach

                            </select>

                        </div>

                        <div class="form-group" data-duration-field="custom" hidden>

                            <label for="custom-{{ $player->id }}">Jumlah hari</label>

                            <input id="custom-{{ $player->id }}"
                                   name="custom_days"
                                   type="number"
                                   min="1"
                                   max="3650"
                                   value="{{ $retryBan && is_scalar(old('custom_days')) ? old('custom_days') : '' }}"
                                   placeholder="Contoh: 14">

                        </div>

                        <div class="form-group" data-duration-field="datetime" hidden>

                            <label for="ends-at-{{ $player->id }}">Ban berakhir (WIB)</label>

                            <input id="ends-at-{{ $player->id }}"
                                   name="ends_at"
                                   type="datetime-local"
                                   value="{{ $retryBan && is_string(old('ends_at')) ? old('ends_at') : '' }}">

                        </div>

                        <small class="field-hint">
                            Akun otomatis aktif kembali setelah durasi ban habis.
                        </small>

                    </div>

                    <div class="form-group">

                        <label for="reason-{{ $player->id }}">Alasan pemblokiran</label>

                        <textarea id="reason-{{ $player->id }}"
                                  name="ban_reason"
                                  rows="4"
                                  maxlength="500"
                                  placeholder="Jelaskan pelanggaran pemain..."
                                  required>{{ $oldReason }}</textarea>

                        <small class="field-hint">Wajib diisi. Maksimal 500 karakter.</small>

                    </div>

                    <footer class="dialog-footer">
                        <button type="button" class="button-secondary" data-close-dialog>Cancel</button>
                        <button type="submit" class="button-danger">Confirm Ban</button>
                    </footer>

                </form>

            </dialog>

        @endif

        {{-- UNBAN PLAYER --}}

        @if (in_array($state, ['temporary', 'permanent'], true))

            <dialog id="unban-{{ $player->id }}" class="player-dialog"
                    aria-labelledby="unban-title-{{ $player->id }}">

                <header class="dialog-header">
                    <h2 id="unban-title-{{ $player->id }}">Unban Player</h2>

                    <button type="button" class="dialog-close" data-close-dialog aria-label="Tutup">×</button>
                </header>

                <p class="dialog-description">
                    Aktifkan kembali akun <strong>{{ $player->username }}</strong>?
                </p>

                <form method="POST"
                      action="{{ route('game.players.unban', $player) }}"
                      class="dialog-form">

                    @csrf
                    @method('PATCH')

                    <footer class="dialog-footer">
                        <button type="button" class="button-secondary" data-close-dialog>Cancel</button>
                        <button type="submit" class="button-success">Confirm Unban</button>
                    </footer>

                </form>

            </dialog>

        @endif

        {{-- DELETE PLAYER --}}

        <dialog id="delete-{{ $player->id }}" class="player-dialog"
                aria-labelledby="delete-title-{{ $player->id }}">

            <header class="dialog-header">
                <div>
                    <p class="eyebrow red">DANGER ZONE</p>
                    <h2 id="delete-title-{{ $player->id }}">Delete Player</h2>
                </div>

                <button type="button" class="dialog-close" data-close-dialog aria-label="Tutup">×</button>
            </header>

            <div class="alert-error">
                Akun <strong>{{ $player->username }}</strong> akan dihapus permanen.
                Tindakan ini tidak dapat dibatalkan.
            </div>

            <form method="POST"
                  action="{{ route('game.players.destroy', $player) }}"
                  class="dialog-form">

                @csrf
                @method('DELETE')

                <input type="hidden" name="dialog" value="delete-{{ $player->id }}">

                <div class="form-group">

                    <label for="delete-confirm-{{ $player->id }}">
                        Ketik username {{ $player->username }} untuk konfirmasi.
                    </label>

                    <input id="delete-confirm-{{ $player->id }}"
                           type="text"
                           name="confirm_username"
                           autocomplete="off"
                           maxlength="20"
                           required>

                </div>

                <footer class="dialog-footer">
                    <button type="button" class="button-secondary" data-close-dialog>Cancel</button>
                    <button type="submit" class="button-danger">Delete Permanently</button>
                </footer>

            </form>

        </dialog>

    @endforeach

</div>