<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Finance\DashboardFiltersRequest;
use App\Queries\TransactionQuery;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;

class DashboardController extends Controller
{
    public function show(DashboardFiltersRequest $request, TransactionQuery $transactions): JsonResponse
    {
        $filters = $request->validated();
        $query = $transactions->forUser($request->user(), $filters);

        $totals = (clone $query)
            ->reorder()
            ->selectRaw(
                "COALESCE(SUM(CASE WHEN type = 'income' THEN amount_cents ELSE 0 END), 0) AS income_cents, ".
                "COALESCE(SUM(CASE WHEN type = 'expense' THEN amount_cents ELSE 0 END), 0) AS expense_cents",
            )
            ->first();

        $income = (int) $totals->income_cents;
        $expense = (int) $totals->expense_cents;

        $monthlyRows = (clone $query)
            ->reorder()
            ->selectRaw(
                "to_char(occurred_on, 'YYYY-MM') AS month, ".
                "COALESCE(SUM(CASE WHEN type = 'income' THEN amount_cents ELSE 0 END), 0) AS income_cents, ".
                "COALESCE(SUM(CASE WHEN type = 'expense' THEN amount_cents ELSE 0 END), 0) AS expense_cents",
            )
            ->groupByRaw("to_char(occurred_on, 'YYYY-MM')")
            ->orderBy('month')
            ->get()
            ->keyBy('month');

        $monthly = [];
        $month = CarbonImmutable::parse($filters['from'])->startOfMonth();
        $lastMonth = CarbonImmutable::parse($filters['to'])->startOfMonth();

        while ($month <= $lastMonth) {
            $key = $month->format('Y-m');
            $row = $monthlyRows->get($key);

            $monthly[] = [
                'month' => $key,
                'income_cents' => (int) ($row->income_cents ?? 0),
                'expense_cents' => (int) ($row->expense_cents ?? 0),
            ];

            $month = $month->addMonth();
        }

        $expenseCategories = (clone $query)
            ->reorder()
            ->join('categories', 'categories.id', '=', 'transactions.category_id')
            ->where('transactions.type', 'expense')
            ->select('categories.id', 'categories.name')
            ->selectRaw('SUM(transactions.amount_cents) AS amount_cents')
            ->groupBy('categories.id', 'categories.name')
            ->orderByDesc('amount_cents')
            ->get()
            ->map(fn ($category): array => [
                'id' => (int) $category->id,
                'name' => $category->name,
                'amount_cents' => (int) $category->amount_cents,
                'percentage' => $expense > 0 ? round(((int) $category->amount_cents / $expense) * 100, 1) : 0,
            ])
            ->values();

        return response()->json([
            'data' => [
                'summary' => [
                    'income_cents' => $income,
                    'expense_cents' => $expense,
                    'net_cents' => $income - $expense,
                ],
                'monthly' => $monthly,
                'expenses_by_category' => $expenseCategories,
            ],
        ]);
    }
}
