<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('acces', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('dossier_fret_id')->constrained('dossiers_fret');
            $table->enum('type_acces', ['import', 'export', 'transit', 'controle_renforce']);
            $table->text('jeton_signe');
            $table->string('qr_code_path');
            $table->integer('usages_autorises');
            $table->integer('usages_consommes')->default(0);
            $table->dateTime('fenetre_horaire_debut');
            $table->dateTime('fenetre_horaire_fin');
            $table->enum('statut', ['actif', 'expire', 'revoque', 'consomme'])->default('actif');
            $table->text('revoque_motif')->nullable();
            $table->dateTime('revoque_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('acces');
    }
};
