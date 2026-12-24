<?php

namespace Database\Seeders;

use App\Models\User;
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
        $tipoIds = PacientTipo::query()
            ->orderBy('weight')
            ->pluck('id')
            ->all();
        $tipos = collect($tipoIds)
            ->concat(fake()->randomElements($tipoIds, 46, true))
            ->shuffle()
            ->values();

        foreach ($this->names() as $index => $name) {
            Pacient::query()->updateOrCreate(
                [
                    'doctor_id' => $doctor->id,
                    'name' => $name,
                ],
                [
                    'age' => fake()->numberBetween(18, 90),
                    'observation' => fake()->optional(0.65)->sentence(),
                    'pacient_tipo_id' => $tipos[$index],
                ],
            );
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
