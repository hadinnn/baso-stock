@php($exists = $target->exists)
<x-layouts.app :title="$exists ? 'Kelola akun PIC' : 'Tambah akun PIC'">
    <x-page-header :title="$exists ? $target->name : 'Tambah akun PIC'" :subtitle="$exists ? 'PIC · '.$target->username : null" />

    <form method="POST" action="{{ $exists ? route('users.update', $target) : route('users.store') }}" class="card card-body max-w-xl space-y-4" data-once>
        @csrf
        @if ($exists) @method('PUT') @endif

        @unless ($exists)
            <x-field label="Username" name="username" hint="Huruf, angka, strip, garis bawah. Dipakai untuk masuk.">
                <input id="username" name="username" type="text" required minlength="3" maxlength="50" autocapitalize="none" value="{{ old('username') }}" class="input @error('username') input-invalid @enderror">
            </x-field>
        @endunless

        <x-field label="Nama lengkap" name="name">
            <input id="name" name="name" type="text" required maxlength="100" value="{{ old('name', $target->name) }}" class="input @error('name') input-invalid @enderror">
        </x-field>
        <x-field label="Email (opsional)" name="email">
            <input id="email" name="email" type="email" maxlength="150" value="{{ old('email', $target->email) }}" class="input @error('email') input-invalid @enderror">
        </x-field>

        <x-field label="Cabang" name="branch_id">
            <select id="branch_id" name="branch_id" required class="input @error('branch_id') input-invalid @enderror">
                <option value="">Pilih cabang</option>
                @foreach ($branches as $branch)
                    <option value="{{ $branch->id }}" @selected(old('branch_id', $target->branch_id) == $branch->id)>{{ $branch->name }}</option>
                @endforeach
            </select>
        </x-field>

        <div class="flex flex-col-reverse gap-2 sm:flex-row">
            <a href="{{ route('users.index') }}" class="btn-secondary">Kembali</a>
            <button type="submit" class="btn-primary">{{ $exists ? 'Simpan' : 'Buat akun' }}</button>
        </div>
    </form>

    @if ($exists)
        <section class="card card-body mt-6 max-w-xl">
            <h2 class="mb-3 font-semibold">Tindakan akun</h2>
            <div class="flex flex-wrap gap-2">
                @if ($target->isLocked())
                    <form method="POST" action="{{ route('users.unlock', $target) }}">@csrf<button class="btn-secondary">Buka kunci</button></form>
                @endif
                <button type="button" class="btn-secondary" data-dialog-open="reset-dialog">Reset password</button>
                <button type="button" class="btn-secondary" data-dialog-open="logout-dialog">Paksa keluar</button>
                <button type="button" class="btn-danger" data-dialog-open="toggle-dialog">{{ $target->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button>
            </div>
        </section>

        <x-confirm id="reset-dialog" title="Reset password?" :action="route('users.reset', $target)" confirm="Reset password">
            Password sementara baru dibuat dan ditampilkan sekali. Semua sesi pengguna diakhiri.
        </x-confirm>
        <x-confirm id="logout-dialog" title="Paksa keluar?" :action="route('users.force-logout', $target)" confirm="Paksa keluar">
            Semua sesi aktif {{ $target->name }} diakhiri.
        </x-confirm>
        <x-confirm id="toggle-dialog" :title="$target->is_active ? 'Nonaktifkan akun?' : 'Aktifkan akun?'" :action="route('users.toggle', $target)" method="PATCH" :confirm="$target->is_active ? 'Nonaktifkan' : 'Aktifkan'">
            Akun tidak dihapus; riwayat tetap tersimpan.
        </x-confirm>
    @endif
</x-layouts.app>
