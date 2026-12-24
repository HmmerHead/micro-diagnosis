<?php

namespace Database\Seeders;

use App\Modules\Pacient\Models\PacientTipo;
use App\Modules\Pacient\Models\PacientTipoOpcao;
use Illuminate\Database\Seeder;

class PacientTipoSeeder extends Seeder
{
    public function run(): void
    {
        foreach ($this->tipos() as $tipo) {
            $pacientTipo = PacientTipo::query()->updateOrCreate(
                ['code' => $tipo['code']],
                [
                    'label' => $tipo['label'],
                    'position' => $tipo['position'],
                    'is_active' => true,
                ],
            );

            foreach ($tipo['opcoes'] as $position => $opcao) {
                PacientTipoOpcao::query()->updateOrCreate(
                    [
                        'pacient_tipo_id' => $pacientTipo->id,
                        'code' => $opcao['code'],
                    ],
                    [
                        'label' => $opcao['label'],
                        'position' => $position + 1,
                        'is_active' => true,
                    ],
                );
            }
        }
    }

    /**
     * @return list<array{
     *     code: string,
     *     label: string,
     *     position: int,
     *     opcoes: list<array{code: string, label: string}>
     * }>
     */
    private function tipos(): array
    {
        return [
            [
                'code' => 'tipo_a',
                'label' => 'Tipo A',
                'position' => 1,
                'opcoes' => [
                    ['code' => '1', 'label' => '1'],
                    ['code' => '2', 'label' => '2'],
                    ['code' => '3', 'label' => '3'],
                ],
            ],
            [
                'code' => 'tipo_b',
                'label' => 'Tipo B',
                'position' => 2,
                'opcoes' => [
                    ['code' => 'sim', 'label' => 'Sim'],
                    ['code' => 'nao', 'label' => 'Não'],
                ],
            ],
            [
                'code' => 'tipo_c',
                'label' => 'Tipo C',
                'position' => 3,
                'opcoes' => [
                    ['code' => 'basico', 'label' => 'Básico'],
                    ['code' => 'simples', 'label' => 'Simples'],
                    ['code' => 'intermediario', 'label' => 'Intermediário'],
                ],
            ],
        ];
    }
}
