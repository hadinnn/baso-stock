<?php

namespace App\Services;

use App\Models\DailyStockSummary;
use App\Models\StockAdjustment;
use App\Models\StockTransactionItem;
use App\Support\BusinessDay;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

class DailyReportService
{
    public function __construct(private readonly DailySummaryService $summaries) {}

    /**
     * @return array{date: CarbonImmutable, closed: bool, rows: Collection<int, array<string, mixed>>}
     */
    public function build(int $branchId, CarbonImmutable $date): array
    {
        $this->summaries->ensureForBranch($branchId);

        $summaries = DailyStockSummary::query()
            ->with('item.unit', 'item.category')
            ->where('branch_id', $branchId)
            ->where('summary_date', $date->toDateString())
            ->get()
            ->sortBy(fn ($s) => $s->item->category->name.'|'.$s->item->name);

        $start = $date->startOfDay();
        $end = $date->endOfDay();

        $transactionLines = StockTransactionItem::query()
            ->with(['transaction.recorder', 'movements' => fn ($q) => $q->whereIn('movement_type', ['in', 'out'])])
            ->whereHas('transaction', fn ($q) => $q->where('branch_id', $branchId)->whereBetween('transacted_at', [$start, $end]))
            ->get()
            ->sortBy(fn ($line) => $line->transaction->transacted_at)
            ->groupBy('item_id');

        $adjustments = StockAdjustment::with('actor')
            ->where('branch_id', $branchId)->whereBetween('adjusted_at', [$start, $end])
            ->orderBy('adjusted_at')->get()->groupBy('item_id');

        return [
            'date' => $date,
            'closed' => BusinessDay::isClosed($date),
            'rows' => $summaries->map(fn (DailyStockSummary $s) => [
                'summary' => $s,
                'lines' => $transactionLines->get($s->item_id, collect()),
                'adjustments' => $adjustments->get($s->item_id, collect()),
            ])->values(),
        ];
    }
}
