<?php

namespace App\Queries;

use App\Models\Transaction;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class TransactionQuery
{
    public function forUser(User $user, array $filters): Builder
    {
        $query = Transaction::query()
            ->where('transactions.user_id', $user->id)
            ->with('category:id,name')
            ->whereBetween('transactions.occurred_on', [$filters['from'], $filters['to']]);

        if (! empty($filters['category_id'])) {
            $query->where('transactions.category_id', (int) $filters['category_id']);
        }

        if (! empty($filters['type'])) {
            $query->where('transactions.type', $filters['type']);
        }

        $term = trim((string) ($filters['q'] ?? ''));

        if ($term !== '') {
            $query->where(function (Builder $builder) use ($term): void {
                $builder->where('description', 'ilike', '%'.$term.'%')
                    ->orWhereHas('category', fn (Builder $category) => $category->where('name', 'ilike', '%'.$term.'%'));
            });
        }

        return $query;
    }
}
