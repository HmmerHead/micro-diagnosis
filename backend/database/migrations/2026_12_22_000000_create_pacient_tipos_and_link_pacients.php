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
            $table->string('value')->unique();
            $table->string('label');
            $table->unsignedSmallInteger('weight')->unique();
            $table->timestamps();
        });

        $now = now();

        DB::table('pacient_tipos')->insert([
            ['value' => 'um', 'label' => 'Um', 'weight' => 1, 'created_at' => $now, 'updated_at' => $now],
            ['value' => 'dois', 'label' => 'Dois', 'weight' => 2, 'created_at' => $now, 'updated_at' => $now],
            ['value' => 'tres', 'label' => 'Três', 'weight' => 3, 'created_at' => $now, 'updated_at' => $now],
            ['value' => 'quatro', 'label' => 'Quatro', 'weight' => 4, 'created_at' => $now, 'updated_at' => $now],
        ]);

        Schema::table('pacients', function (Blueprint $table): void {
            $table->foreignId('pacient_tipo_id')
                ->constrained('pacient_tipos')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('pacients', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('pacient_tipo_id');
        });

        Schema::dropIfExists('pacient_tipos');
    }
};
