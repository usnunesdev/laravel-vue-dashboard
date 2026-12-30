<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Finance\DashboardFiltersRequest;
use App\Http\Requests\Finance\StoreTransactionRequest;
use App\Http\Requests\Finance\UpdateTransactionRequest;
use App\Http\Resources\TransactionResource;
use App\Queries\TransactionQuery;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class TransactionController extends Controller
{
    public function index(DashboardFiltersRequest $request, TransactionQuery $transactions): AnonymousResourceCollection
    {
        $filters = $request->validated();
        $perPage = (int) ($filters['per_page'] ?? 12);

        $results = $transactions->forUser($request->user(), $filters)
            ->orderByDesc('occurred_on')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();

        return TransactionResource::collection($results);
    }

    public function store(StoreTransactionRequest $request): TransactionResource
    {
        $transaction = $request->user()->transactions()->create($request->validated());

        return new TransactionResource($transaction->load('category'));
    }

    public function update(UpdateTransactionRequest $request, int $transaction): TransactionResource
    {
        $record = $request->user()->transactions()->whereKey($transaction)->firstOrFail();
        $this->authorize('update', $record);
        $record->update($request->validated());

        return new TransactionResource($record->load('category'));
    }

    public function destroy(Request $request, int $transaction): Response
    {
        $record = $request->user()->transactions()->whereKey($transaction)->firstOrFail();
        $this->authorize('delete', $record);
        $record->delete();

        return response()->noContent();
    }
}
