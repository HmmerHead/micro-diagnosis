<?php

namespace Database\Seeders;

use App\Models\User;
use App\Modules\Pacient\Application\PacientTipoAvaliacaoService;
use App\Modules\Pacient\Models\Pacient;
use App\Modules\Pacient\Models\PacientTipo;
use Illuminate\Database\Seeder;
use LogicException;

class PacientSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            throw new LogicException('Os pacientes de teste só podem ser criados nos ambientes local e de testes.');
        }

        $doctor = User::query()
            ->where('email', 'medico@example.com')
            ->firstOrFail()
            ->doctor()
            ->firstOrFail();
        $avaliacaoService = app(PacientTipoAvaliacaoService::class);
        $tipos = PacientTipo::query()
            ->where('is_active', true)
            ->with(['opcoes' => fn ($query) => $query->where('is_active', true)])
            ->orderBy('position')
            ->get();

        foreach ($this->names() as $name) {
            $pacient = Pacient::query()->updateOrCreate(
                [
                    'doctor_id' => $doctor->id,
                    'name' => $name,
                ],
                [
                    'age' => fake()->numberBetween(18, 90),
                    'observation' => fake()->optional(0.65)->sentence(),
                ],
            );

            if ($pacient->tipoAvaliacoes()->exists()) {
                continue;
            }

            $avaliacaoService->create($pacient, $doctor, [
                'evaluated_at' => now()->subDays(fake()->numberBetween(0, 365))->toDateString(),
                'observation' => fake()->optional(0.5)->sentence(),
                'tipos' => $tipos
                    ->map(fn (PacientTipo $tipo): array => [
                        'tipo' => $tipo->code,
                        'opcao' => fake()->randomElement($tipo->opcoes->pluck('code')->all()),
                    ])
                    ->values()
                    ->all(),
            ]);
        }
    }

    /**
     * @return list<string>
     */
    private function names(): array
    {
        return [
            'Ana Beatriz Almeida', 'Bruno Carvalho', 'Camila Duarte', 'Daniel Ferreira',
            'Eduarda Gomes', 'Felipe Henrique', 'Gabriela Inácio', 'Heitor Jardim',
            'Isabela Klein', 'João Lucas', 'Karen Lopes', 'Leonardo Martins',
            'Mariana Nogueira', 'Nicolas Oliveira', 'Olívia Pereira', 'Pedro Queiroz',
            'Rafaela Ribeiro', 'Samuel Santos', 'Tatiana Teixeira', 'Vinícius Uchoa',
            'Wesley Vasconcelos', 'Yasmin Xavier', 'André Azevedo', 'Bianca Barros',
            'Caio Campos', 'Débora Dias', 'Enzo Esteves', 'Fernanda Farias',
            'Gustavo Guimarães', 'Helena Haddad', 'Ícaro Ivo', 'Juliana Jesus',
            'Kauã Lacerda', 'Larissa Leal', 'Matheus Monteiro', 'Natália Neves',
            'Otávio Ornelas', 'Paula Pires', 'Ricardo Rocha', 'Sofia Salles',
            'Tiago Tavares', 'Úrsula Vieira', 'Vitor Vilar', 'Amanda Wanderley',
            'Breno Zamboni', 'Cecília Abranches', 'Diego Bittencourt', 'Elisa Coelho',
            'Fábio Dantas', 'Giovana Elias',
        ];
    }
}
