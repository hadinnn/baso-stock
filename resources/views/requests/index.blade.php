@php($isOwner = auth()->user()->isOwner())
<x-layouts.app :title="$isOwner ? 'Persetujuan' : 'Permintaan saya'">
    <x-page-header
        :title="$isOwner ? 'Persetujuan' : 'Permintaan saya'"
        :subtitle="$isOwner ? 'Permintaan lupa password dan perubahan transaksi dari pegawai.' : 'Status pengajuan edit atau hapus transaksi ke Owner.'"
    />

    <form method="GET" class="mb-4 flex flex-wrap items-center gap-2">
        @foreach (['pending' => 'Menunggu', 'approved' => 'Disetujui', 'rejected' => 'Ditolak', 'all' => 'Semua'] as $key => $label)
            <a href="{{ route('requests.index', ['status' => $key]) }}"
               class="{{ $status === $key ? 'btn-primary btn-sm' : 'btn-secondary btn-sm' }}">
                {{ $label }}
            </a>
        @endforeach
    </form>

    @if ($isOwner && ($passwordRequests ?? collect())->isNotEmpty())
        <section class="mb-8">
            <h2 class="mb-2 text-base font-semibold">Permintaan lupa password</h2>
            <div class="table-wrap">
                <table class="rtable">
                    <thead>
                        <tr><th>Waktu</th><th>Pengguna</th><th>Peran</th><th>Cabang</th><th>Status</th><th></th></tr>
                    </thead>
                    <tbody>
                        @foreach ($passwordRequests as $pr)
                            <tr>
                                <td data-label="Waktu" class="whitespace-nowrap">{{ dt($pr->created_at) }}</td>
                                <td data-label="Pengguna" class="font-medium">{{ $pr->user->name }} <span class="text-gray-600">({{ $pr->user->username }})</span></td>
                                <td data-label="Peran">{{ $pr->user->roleLabel() }}</td>
                                <td data-label="Cabang">{{ $pr->branch?->name ?? 'Semua cabang' }}</td>
                                <td data-label="Status">
                                    <span class="{{ match ($pr->statusLabel()) { 'Disetujui', 'Selesai' => 'tag-in', 'Ditolak' => 'tag-out', default => 'tag-warn' } }}">
                                        {{ $pr->statusLabel() }}
                                    </span>
                                </td>
                                <td data-label="" class="md:text-right">
                                    @if ($pr->isPending())
                                        <div class="flex flex-wrap justify-end gap-2">
                                            <form method="POST" action="{{ route('requests.password.approve', $pr) }}" data-once>
                                                @csrf
                                                <button type="submit" class="btn-primary btn-sm">Izinkan reset</button>
                                            </form>
                                            <button type="button" class="btn-danger btn-sm" data-dialog-open="reject-pwd-{{ $pr->id }}">Tolak</button>
                                        </div>
                                        <x-confirm id="reject-pwd-{{ $pr->id }}" title="Tolak permintaan reset?" :action="route('requests.password.reject', $pr)" confirm="Tolak" :reason="true">
                                            Permintaan lupa password untuk {{ $pr->user->name }} akan ditolak.
                                        </x-confirm>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif

    @if ($isOwner)
        <h2 class="mb-2 text-base font-semibold">Permintaan edit / hapus transaksi</h2>
    @endif

    @if ($requests->isEmpty())
        <x-empty title="Tidak ada permintaan" text="Belum ada permintaan izin pada status ini." />
    @else
        <div class="table-wrap">
            <table class="rtable">
                <thead>
                    <tr>
                        <th>Waktu</th><th>Transaksi</th><th>Aksi</th>
                        @if ($isOwner)<th>Pemohon</th><th>Cabang</th>@endif
                        <th>Alasan</th><th>Status</th><th></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($requests as $req)
                        <tr>
                            <td data-label="Waktu" class="whitespace-nowrap">{{ dt($req->created_at) }}</td>
                            <td data-label="Transaksi" class="font-medium">{{ $req->transaction_no }}</td>
                            <td data-label="Aksi">
                                <span class="{{ $req->action === 'delete' ? 'tag-out' : 'tag-warn' }}">{{ $req->actionLabel() }}</span>
                            </td>
                            @if ($isOwner)
                                <td data-label="Pemohon">{{ $req->requester->name }}</td>
                                <td data-label="Cabang">{{ $req->branch->name }}</td>
                            @endif
                            <td data-label="Alasan" class="max-w-xs truncate">{{ $req->reason }}</td>
                            <td data-label="Status">
                                <span class="{{ match ($req->status) { 'approved' => 'tag-in', 'rejected' => 'tag-out', default => 'tag-warn' } }}">
                                    {{ $req->statusLabel() }}
                                </span>
                            </td>
                            <td data-label="" class="md:text-right">
                                <a href="{{ route('requests.show', $req) }}" class="btn-secondary btn-sm">
                                    {{ $isOwner && $req->isPending() ? 'Tinjau' : 'Detail' }}
                                </a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        {{ $requests->links() }}
    @endif
</x-layouts.app>
