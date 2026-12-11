<!DOCTYPE html>
<html lang="id"><head><meta charset="utf-8">@include('reports.pdf.style')</head>
<body>
<h1>Laporan Stok Akhir — BASO STOCK</h1>
<p class="meta">Dicetak {{ dt($generatedAt) }} WIB</p>
<table>
    <thead><tr>@if ($showBranch)<th>Cabang</th>@endif<th>Barang</th><th>Kategori</th><th>Satuan</th><th class="num">Stok akhir</th><th class="num">Minimum</th><th>Status</th></tr></thead>
    <tbody>
    @foreach ($balances as $b)
        <tr>
            @if ($showBranch)<td>{{ $b->branch->name }}</td>@endif
            <td>{{ $b->item->name }}</td><td>{{ $b->item->category->name }}</td><td>{{ $b->item->unit->abbreviation }}</td>
            <td class="num">{{ qty($b->quantity) }}</td><td class="num">{{ qty($b->min_stock) }}</td>
            <td>{{ ! $b->is_active ? 'Nonaktif' : ($b->isLow() ? 'Di bawah minimum' : 'Aman') }}</td>
        </tr>
    @endforeach
    </tbody>
</table>
</body></html>
