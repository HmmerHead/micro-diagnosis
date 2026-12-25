<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pacient_tipos', function (Blueprint $table): void {
            $table->id();
            $table->string('code')->unique();
            $table->string('label');
            $table->unsignedSmallInteger('position');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('pacient_tipo_opcoes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('pacient_tipo_id')->constrained('pacient_tipos')->restrictOnDelete();
            $table->string('code');
            $table->string('label');
            $table->unsignedSmallInteger('position');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['pacient_tipo_id', 'code']);
        });

        $now = now();
        $tipos = [
            [
                'code' => 'tipo_a',
                'label' => 'Flora',
                'opcoes' => [
                    ['code' => '1', 'label' => '1'],
                    ['code' => '2', 'label' => '2'],
                    ['code' => '3', 'label' => '3'],
                ],
            ],
            [
                'code' => 'tipo_b',
                'label' => 'Candidiase',
                'opcoes' => [
                    ['code' => 'sim', 'label' => 'Sim'],
                    ['code' => 'nao', 'label' => 'Não'],
                ],
            ],
            [
                'code' => 'tipo_c',
                'label' => 'Célula',
                'opcoes' => [
                    ['code' => 'superficial', 'label' => 'Superficial'],
                    ['code' => 'intermediaria', 'label' => 'Intermediária'],
                    ['code' => 'profunda', 'label' => 'Profunda'],
                ],
            ],
        ];

        foreach ($tipos as $tipoPosition => $tipo) {
            $tipoId = DB::table('pacient_tipos')->insertGetId([
                'code' => $tipo['code'],
                'label' => $tipo['label'],
                'position' => $tipoPosition + 1,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            foreach ($tipo['opcoes'] as $opcaoPosition => $opcao) {
                DB::table('pacient_tipo_opcoes')->insert([
                    'pacient_tipo_id' => $tipoId,
                    'code' => $opcao['code'],
                    'label' => $opcao['label'],
                    'position' => $opcaoPosition + 1,
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        Schema::create('pacient_tipo_avaliacoes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('pacient_id')->constrained('pacients')->cascadeOnDelete();
            $table->timestamps();
        });

        Schema::create('pacient_tipo_revisoes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('avaliacao_id')
                ->constrained('pacient_tipo_avaliacoes')
                ->cascadeOnDelete();
            $table->foreignId('doctor_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('revision');
            $table->dateTime('evaluated_at');
            $table->text('observation')->nullable();
            $table->text('correction_reason')->nullable();
            $table->timestamps();
            $table->unique(['avaliacao_id', 'revision']);
            $table->index(['evaluated_at', 'avaliacao_id']);
        });

        Schema::create('pacient_tipo_revisao_opcoes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('revisao_id')
                ->constrained('pacient_tipo_revisoes')
                ->cascadeOnDelete();
            $table->foreignId('pacient_tipo_id')->constrained('pacient_tipos')->restrictOnDelete();
            $table->foreignId('pacient_tipo_opcao_id')
                ->constrained('pacient_tipo_opcoes')
                ->restrictOnDelete();
            $table->string('tipo_code');
            $table->string('tipo_label');
            $table->string('opcao_code');
            $table->string('opcao_label');
            $table->unique(['revisao_id', 'pacient_tipo_id']);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pacient_tipo_revisao_opcoes');
        Schema::dropIfExists('pacient_tipo_revisoes');
        Schema::dropIfExists('pacient_tipo_avaliacoes');
        Schema::dropIfExists('pacient_tipo_opcoes');
        Schema::dropIfExists('pacient_tipos');
    }
};
