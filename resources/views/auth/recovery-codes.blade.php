<x-layouts.app title="Kode pemulihan Owner">
    <x-page-header title="Kode pemulihan Owner" subtitle="Cadangan sekali pakai untuk mereset password Owner tanpa perlu menghubungi developer." />

    @if ($newCodes)
        <section class="card card-body mb-6 max-w-xl border-amber-700 bg-amber-50">
            <h2 class="font-semibold text-amber-900">Simpan kode ini sekarang (hanya tampil sekali)</h2>
            <p class="mt-1 text-sm text-amber-900">Catat atau simpan di tempat aman. Setiap kode hanya dapat dipakai satu kali pada halaman Lupa Password → Pemulihan Owner.</p>
            <div class="mt-4 grid grid-cols-2 gap-2 sm:grid-cols-3">
                @foreach ($newCodes as $code)
                    <code class="select-all rounded border border-amber-700 bg-white px-3 py-2 text-center font-mono text-sm font-semibold text-gray-900">{{ $code }}</code>
                @endforeach
            </div>
        </section>
    @endif

    <section class="card card-body mb-6 max-w-xl text-sm">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <p class="text-gray-600">Sisa kode pemulihan aktif</p>
                <p class="mt-1 text-2xl font-semibold tabular-nums {{ $remaining === 0 ? 'text-red-700' : 'text-gray-900' }}">{{ $remaining }} <span class="text-sm font-normal text-gray-600">kode</span></p>
            </div>
            @if ($lastGenerated)
                <p class="text-xs text-gray-600">Terakhir dibuat {{ dt($lastGenerated) }} WIB</p>
            @endif
        </div>
        @if ($remaining === 0)
            <x-alert type="warning" class="mt-4">Anda belum memiliki kode pemulihan aktif. Buat sekarang agar dapat memulihkan akun secara mandiri bila lupa password.</x-alert>
        @endif
    </section>

    <form method="POST" action="{{ route('owner.recovery-codes.store') }}" class="card card-body max-w-xl space-y-4" data-once>
        @csrf
        <h2 class="font-semibold">{{ $remaining > 0 ? 'Buat ulang kode pemulihan' : 'Buat kode pemulihan' }}</h2>
        <p class="text-sm text-gray-600">Membuat kode baru akan menonaktifkan semua kode pemulihan lama.</p>
        <x-field label="Konfirmasi password saat ini" name="current_password">
            <input id="current_password" name="current_password" type="password" required autocomplete="current-password"
                   class="input @error('current_password') input-invalid @enderror">
        </x-field>
        <button type="submit" class="btn-primary">Buat 6 kode pemulihan baru</button>
    </form>
</x-layouts.app>
