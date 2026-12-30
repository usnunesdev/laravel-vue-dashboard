<?php

namespace Database\Seeders;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoDashboardSeeder extends Seeder
{
    public function run(): void
    {
        $user = User::query()->updateOrCreate(
            ['email' => 'docente@example.test'],
            ['name' => 'Docente de demonstração', 'password' => Hash::make('AulaDemo!2026')],
        );

        $categories = collect(['Serviços', 'Projetos', 'Operação', 'Deslocamento'])
            ->mapWithKeys(fn (string $name) => [$name => $user->categories()->firstOrCreate(['name' => $name])]);

        $month = CarbonImmutable::now()->startOfMonth()->subMonths(11);
        $entries = [
            [$categories['Serviços'], 'income', 1_200_000, 'Contrato de suporte', 3],
            [$categories['Projetos'], 'income', 300_000, 'Implementação de módulo', 7],
            [$categories['Operação'], 'expense', 450_000, 'Licença de software', 12],
            [$categories['Deslocamento'], 'expense', 50_000, 'Visita técnica', 18],
        ];

        for ($offset = 0; $offset < 12; $offset++) {
            $currentMonth = $month->addMonths($offset);

            foreach ($entries as [$category, $type, $amount, $description, $day]) {
                $date = $currentMonth->setDay(min($day, $currentMonth->daysInMonth));
                if ($date->isAfter(CarbonImmutable::now())) {
                    $date = CarbonImmutable::now()->startOfDay();
                }

                $user->transactions()->updateOrCreate(
                    [
                        'category_id' => $category->id,
                        'description' => $description,
                        'occurred_on' => $date->toDateString(),
                    ],
                    [
                        'type' => $type,
                        'amount_cents' => $amount,
                    ],
                );
            }
        }
    }
}
