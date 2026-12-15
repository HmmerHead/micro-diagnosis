<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('doctors', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->timestamps();
        });

        Schema::table('pacients', function (Blueprint $table): void {
            $table->foreignId('doctor_id')->nullable()->constrained()->nullOnDelete();
        });

        DB::table('doctors')->insertUsing(
            ['user_id', 'created_at', 'updated_at'],
            DB::table('users')->select('id')->selectRaw('CURRENT_TIMESTAMP, CURRENT_TIMESTAMP'),
        );
    }

    public function down(): void
    {
        Schema::table('pacients', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('doctor_id');
        });

        Schema::dropIfExists('doctors');
    }
};
