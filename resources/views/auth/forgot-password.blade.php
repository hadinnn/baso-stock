<x-layouts.guest title="Lupa password">
    <h1 class="mb-4 text-lg font-semibold">Lupa password</h1>

    @if (session('error'))
        <x-alert type="error" class="mb-4">{{ session('error') }}</x-alert>
    @endif

    <div class="mb-4 grid grid-cols-2 gap-2" role="tablist">
        <a href="{{ route('password.forgot', ['tab' => 'user']) }}"
           class="{{ $tab === 'user' ? 'btn-primary btn-sm' : 'btn-secondary btn-sm' }}">
            Pegawai / Admin
        </a>
        <a href="{{ route('password.forgot', ['tab' => 'owner']) }}"
           class="{{ $tab === 'owner' ? 'btn-primary btn-sm' : 'btn-secondary btn-sm' }}">
            Pemulihan Owner
        </a>
    </div>

    @if ($tab === 'user')
        @if ($hasActiveRequest)
            <x-alert type="info" class="mb-4">
                Anda masih memiliki permintaan aktif di browser ini.
                <a href="{{ route('password.forgot.status') }}" class="font-medium underline">Lihat status</a>
            </x-alert>
        @endif

        <p class="mb-4 text-sm text-gray-600">
            Masukkan username Anda. Permintaan akan dikirim ke Owner; setelah disetujui, halaman ganti password langsung terbuka di browser ini.
        </p>

        <form method="POST" action="{{ route('password.forgot.store') }}" class="space-y-4" data-once>
            @csrf
            <x-field label="Username" name="username">
                <input id="username" name="username" type="text" value="{{ old('username') }}" required autofocus
                       autocapitalize="none" class="input @error('username') input-invalid @enderror">
            </x-field>
            <button type="submit" class="btn-primary w-full">Kirim permintaan ke Owner</button>
        </form>
    @else
        <p class="mb-4 text-sm text-gray-600">
            Gunakan salah satu kode pemulihan sekali pakai yang pernah Anda simpan dari menu profil Owner.
        </p>

        <form method="POST" action="{{ route('password.forgot.owner') }}" class="space-y-4" data-once>
            @csrf
            <x-field label="Username Owner" name="username">
                <input id="username" name="username" type="text" value="{{ old('username') }}" required autofocus
                       autocapitalize="none" class="input @error('username') input-invalid @enderror">
            </x-field>
            <x-field label="Kode pemulihan" name="recovery_code" hint="Contoh format: ABCD-EFGH">
                <input id="recovery_code" name="recovery_code" type="text" value="{{ old('recovery_code') }}" required
                       autocomplete="off" class="input font-mono uppercase @error('recovery_code') input-invalid @enderror">
            </x-field>
            <x-field label="Password baru" name="password" hint="Minimal 8 karakter.">
                <input id="password" name="password" type="password" required minlength="8" autocomplete="new-password"
                       class="input @error('password') input-invalid @enderror">
            </x-field>
            <x-field label="Ulangi password baru" name="password_confirmation">
                <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password" class="input">
            </x-field>
            <button type="submit" class="btn-primary w-full">Reset password Owner</button>
        </form>
    @endif

    <div class="mt-4 text-center">
        <a href="{{ route('login') }}" class="text-sm text-gray-700 underline">Kembali ke halaman masuk</a>
    </div>
</x-layouts.guest>
