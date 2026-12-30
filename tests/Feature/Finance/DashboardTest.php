<?php

namespace Tests\Feature\Finance;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_totals_include_all_matching_rows_before_table_pagination(): void
    {
        $user = User::factory()->create();
        $income = $this->category($user, 'Receita');
        $expenses = $this->category($user, 'Operação');

        $this->transaction($user, $income, 'income', 1_200_000, '2026-12-01', 'Projeto Alfa');
        $this->transaction($user, $income, 'income', 300_000, '2026-12-18', 'Projeto Beta');
        $this->transaction($user, $expenses, 'expense', 450_000, '2026-12-29', 'Licença');
        $this->transaction($user, $expenses, 'expense', 50_000, '2026-12-31', 'Transporte');
        $this->transaction($user, $income, 'income', 750_000, '2026-11-30', 'Fora do período');

        $this->actingAs($user)
            ->getJson('/api/v1/dashboard?from=2026-12-01&to=2026-12-31&per_page=2')
            ->assertOk()
            ->assertJsonPath('data.summary.income_cents', 1_500_000)
            ->assertJsonPath('data.summary.expense_cents', 500_000)
            ->assertJsonPath('data.summary.net_cents', 1_000_000)
            ->assertJsonPath('data.monthly.0.month', '2026-12');

        $this->actingAs($user)
            ->getJson('/api/v1/transactions?from=2026-12-01&to=2026-12-31&per_page=2')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.total', 4)
            ->assertJsonPath('meta.current_page', 1);
    }

    public function test_date_boundaries_are_inclusive_and_empty_months_have_zero_totals(): void
    {
        $user = User::factory()->create();
        $income = $this->category($user, 'Receita');

        $this->transaction($user, $income, 'income', 12_000, '2026-12-01', 'Primeiro dia');
        $this->transaction($user, $income, 'income', 3_000, '2026-12-31', 'Último dia');
        $this->transaction($user, $income, 'income', 90_000, '2027-01-01', 'Dia seguinte');

        $this->actingAs($user)
            ->getJson('/api/v1/dashboard?from=2026-12-01&to=2026-12-31')
            ->assertOk()
            ->assertJsonPath('data.summary.income_cents', 15_000)
            ->assertJsonPath('data.monthly.0.month', '2026-12');

        $this->getJson('/api/v1/dashboard?from=2026-11-01&to=2026-11-30')
            ->assertOk()
            ->assertJsonPath('data.summary.income_cents', 0)
            ->assertJsonPath('data.summary.expense_cents', 0)
            ->assertJsonPath('data.summary.net_cents', 0)
            ->assertJsonPath('data.monthly.0.income_cents', 0)
            ->assertJsonPath('data.monthly.0.expense_cents', 0);
    }

    public function test_monthly_series_fills_gaps_across_december_and_january(): void
    {
        $user = User::factory()->create();
        $income = $this->category($user, 'Receita');

        $this->transaction($user, $income, 'income', 1_000, '2026-12-31', 'Dezembro');
        $this->transaction($user, $income, 'income', 2_000, '2027-02-01', 'Fevereiro');

        $this->actingAs($user)
            ->getJson('/api/v1/dashboard?from=2026-12-01&to=2027-02-28')
            ->assertOk()
            ->assertJsonPath('data.monthly.0.month', '2026-12')
            ->assertJsonPath('data.monthly.1.month', '2027-01')
            ->assertJsonPath('data.monthly.1.income_cents', 0)
            ->assertJsonPath('data.monthly.2.month', '2027-02');
    }

    public function test_filters_are_shared_by_dashboard_and_paginated_transactions(): void
    {
        $user = User::factory()->create();
        $income = $this->category($user, 'Serviços');
        $operations = $this->category($user, 'Operação');
        $travel = $this->category($user, 'Deslocamento');

        $this->transaction($user, $income, 'income', 100_000, '2026-12-10', 'Consultoria');
        $this->transaction($user, $operations, 'expense', 30_000, '2026-12-11', 'Licença anual');
        $this->transaction($user, $travel, 'expense', 20_000, '2026-12-12', 'Corrida');

        $filters = '?from=2026-12-01&to=2026-12-31&category_id='.$operations.'&type=expense&q=licença';

        $this->actingAs($user)
            ->getJson('/api/v1/dashboard'.$filters)
            ->assertOk()
            ->assertJsonPath('data.summary.income_cents', 0)
            ->assertJsonPath('data.summary.expense_cents', 30_000)
            ->assertJsonPath('data.expenses_by_category.0.name', 'Operação');

        $this->getJson('/api/v1/transactions'.$filters)
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.description', 'Licença anual');
    }

    public function test_a_user_only_sees_their_categories_and_transactions(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $ownCategory = $this->category($owner, 'Minha categoria');
        $otherCategory = $this->category($other, 'Outra categoria');

        $this->transaction($owner, $ownCategory, 'income', 10_000, '2026-12-10', 'Minha receita');
        $this->transaction($other, $otherCategory, 'income', 900_000, '2026-12-10', 'Receita alheia');

        $this->actingAs($owner)
            ->getJson('/api/v1/categories')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Minha categoria');

        $this->getJson('/api/v1/dashboard?from=2026-12-01&to=2026-12-31')
            ->assertOk()
            ->assertJsonPath('data.summary.income_cents', 10_000);

        $this->getJson('/api/v1/transactions?from=2026-12-01&to=2026-12-31')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.description', 'Minha receita');
    }

    public function test_api_requires_a_session_and_rejects_another_users_category(): void
    {
        $this->getJson('/api/v1/dashboard')->assertUnauthorized();

        $owner = User::factory()->create();
        $other = User::factory()->create();
        $foreignCategory = $this->category($other, 'Categoria privada');

        $this->actingAs($owner)
            ->postJson('/api/v1/transactions', [
                'category_id' => $foreignCategory,
                'type' => 'expense',
                'description' => 'Tentativa inválida',
                'amount_cents' => 1_000,
                'occurred_on' => '2026-12-10',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('category_id');
    }

    public function test_transaction_can_be_created_updated_and_deleted_with_validation(): void
    {
        $user = User::factory()->create();
        $category = $this->category($user, 'Operação');

        $created = $this->actingAs($user)
            ->postJson('/api/v1/transactions', [
                'category_id' => $category,
                'type' => 'expense',
                'description' => 'Licença mensal',
                'amount_cents' => 25_000,
                'occurred_on' => '2026-12-10',
            ])
            ->assertCreated()
            ->assertJsonPath('data.amount_cents', 25_000)
            ->assertJsonPath('data.description', 'Licença mensal');

        $id = $created->json('data.id');

        $this->patchJson('/api/v1/transactions/'.$id, [
            'category_id' => $category,
            'type' => 'expense',
            'description' => 'Licença anual',
            'amount_cents' => 30_000,
            'occurred_on' => '2026-12-11',
        ])
            ->assertOk()
            ->assertJsonPath('data.amount_cents', 30_000)
            ->assertJsonPath('data.description', 'Licença anual');

        $this->postJson('/api/v1/transactions', [
            'category_id' => $category,
            'type' => 'expense',
            'description' => 'Valor zero',
            'amount_cents' => 0,
            'occurred_on' => '2026-12-10',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('amount_cents');

        $this->deleteJson('/api/v1/transactions/'.$id)->assertNoContent();
        $this->assertDatabaseMissing('transactions', ['id' => $id]);
    }

    public function test_a_user_cannot_update_another_users_transaction(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $ownerCategory = $this->category($owner, 'Minha categoria');
        $category = $this->category($other, 'Privada');
        $transaction = $this->transaction($other, $category, 'expense', 1_000, '2026-12-10', 'Privada');

        $this->actingAs($owner)
            ->getJson('/api/v1/transactions')
            ->assertOk();

        $this->patchJson('/api/v1/transactions/'.$transaction, [
            'category_id' => $ownerCategory,
            'type' => 'expense',
            'description' => 'Alteração',
            'amount_cents' => 2_000,
            'occurred_on' => '2026-12-11',
        ])
            ->assertNotFound();
    }

    private function category(User $user, string $name): int
    {
        return (int) DB::table('categories')->insertGetId([
            'user_id' => $user->id,
            'name' => $name,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function transaction(
        User $user,
        int $categoryId,
        string $type,
        int $amountCents,
        string $occurredOn,
        string $description,
    ): int {
        return (int) DB::table('transactions')->insertGetId([
            'user_id' => $user->id,
            'category_id' => $categoryId,
            'type' => $type,
            'description' => $description,
            'amount_cents' => $amountCents,
            'occurred_on' => $occurredOn,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
