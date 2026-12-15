<x-layouts.guest title="Status lupa password">
    @if ($resetRequest->isPending())
        <meta http-equiv="refresh" content="10">
    @endif

    <h1 class="mb-2 text-lg font-semibold">Status reset password</h1>
    <p class="mb-4 text-sm text-gray-600">Akun: <strong>{{ $resetRequest->user->username }}</strong></p>

    @if (session('error'))
        <x-alert type="error" class="mb-4">{{ session('error') }}</x-alert>
    @endif

    @if ($resetRequest->isPending())
        <x-alert type="warning" class="mb-4">
            Menunggu persetujuan Owner. Halaman ini memeriksa otomatis setiap 10 detik. Jangan tutup browser sampai Owner menyetujui.
        </x-alert>
        <p class="mb-4 text-xs text-gray-600">Berlaku sampai {{ dt($resetRequest->expires_at, 'H:i') }} WIB.</p>
        <a href="{{ route('password.forgot.status') }}" class="btn-secondary w-full">Periksa status sekarang</a>
    @elseif ($resetRequest->isApproved())
        <x-alert type="success" class="mb-4">
            Disetujui oleh Owner. Silakan buat password baru sebelum {{ dt($resetRequest->expires_at, 'H:i') }} WIB.
        </x-alert>
        <form method="POST" action="{{ route('password.forgot.complete') }}" class="space-y-4" data-once>
            @csrf
            <x-field label="Password baru" name="password" hint="Minimal 8 karakter.">
                <input id="password" name="password" type="password" required minlength="8" autofocus autocomplete="new-password"
                       class="input @error('password') input-invalid @enderror">
            </x-field>
            <x-field label="Ulangi password baru" name="password_confirmation">
                <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password" class="input">
            </x-field>
            <button type="submit" class="btn-primary w-full">Simpan password baru</button>
        </form>
    @elseif ($resetRequest->status === 'rejected')
        <x-alert type="error" class="mb-4">
            Permintaan ditolak oleh Owner.
            @if ($resetRequest->review_notes) Alasan: {{ $resetRequest->review_notes }} @endif
        </x-alert>
        <a href="{{ route('password.forgot') }}" class="btn-secondary w-full">Ajukan ulang</a>
    @else
        <x-alert type="info" class="mb-4">
            Permintaan sudah {{ strtolower($resetRequest->statusLabel()) }}.
        </x-alert>
        <a href="{{ route('password.forgot') }}" class="btn-secondary w-full">Ajukan permintaan baru</a>
    @endif

    <div class="mt-4 text-center">
        <a href="{{ route('login') }}" class="text-sm text-gray-700 underline">Kembali ke halaman masuk</a>
    </div>
</x-layouts.guest>
