{{-- Dipakai create dan edit. Di create, $user tidak ada, jadi pakai ?? '' --}}
@php($isSelf = isset($user) && $user->id === auth()->id())

<x-input name="name" label="Nama" :value="$user->name ?? ''" required maxlength="255" />
<div class="mb-3">
    <label for="username" class="form-label">Username</label>
    <input type="text" id="username" name="username" value="{{ old('username', $user->username ?? '') }}"
           class="form-control @error('username') is-invalid @enderror"
           required minlength="3" maxlength="30" pattern="[a-z0-9._]+" autocomplete="off" autocapitalize="none" spellcheck="false">
    @error('username')<div class="invalid-feedback">{{ $message }}</div>@enderror
    <div class="form-text">Dipakai untuk login. 3 sampai 30 karakter: huruf kecil, angka, titik, atau garis bawah.</div>
</div>

<div class="mb-3">
    <label for="email" class="form-label">Email <span class="text-muted fw-normal">(opsional)</span></label>
    <input type="email" id="email" name="email" value="{{ old('email', $user->email ?? '') }}"
           class="form-control @error('email') is-invalid @enderror" maxlength="255">
    @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>

<div class="mb-3">
    <label for="role" class="form-label">Peran</label>
    <select id="role" name="role" class="form-select @error('role') is-invalid @enderror" required @disabled($isSelf)>
        <option value="">Pilih peran</option>
        <option value="master" @selected(old('role', $user->role ?? '') === 'master')>Master</option>
        <option value="admin" @selected(old('role', $user->role ?? '') === 'admin')>Admin</option>
    </select>
    {{-- Select yang disabled tidak terkirim, jadi peran akun sendiri dikirim lewat input tersembunyi --}}
    @if ($isSelf)
        <input type="hidden" name="role" value="{{ $user->role }}">
        <div class="form-text">Anda tidak bisa mengubah peran akun Anda sendiri.</div>
    @endif
    @error('role')<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>

<div class="mb-3">
    <label for="password" class="form-label">Password</label>
    <input type="password" id="password" name="password" autocomplete="new-password"
           class="form-control @error('password') is-invalid @enderror"
           @if (! isset($user)) required @endif>
    @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
    <div class="form-text">
        {{ isset($user) ? 'Kosongkan kalau tidak ingin mengubah password.' : 'Minimal 8 karakter.' }}
    </div>
</div>

<div class="form-check mb-3">
    {{-- Akun sendiri selalu aktif. Untuk akun lain, 0 dikirim kalau checkbox tidak dicentang --}}
    <input type="hidden" name="is_active" value="{{ $isSelf ? 1 : 0 }}">
    <input class="form-check-input" type="checkbox" id="is_active" name="is_active" value="1"
           @checked(old('is_active', $user->is_active ?? true)) @disabled($isSelf)>
    <label class="form-check-label" for="is_active">Aktif (bisa login)</label>
    @if ($isSelf)
        <div class="form-text">Anda tidak bisa menonaktifkan akun Anda sendiri.</div>
    @endif
</div>

<div class="d-flex gap-2">
    <button type="submit" class="btn btn-primary">Simpan</button>
    <a href="{{ route('users.index') }}" class="btn btn-outline-secondary">Batal</a>
</div>
