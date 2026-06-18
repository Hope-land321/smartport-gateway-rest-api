<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('documents', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('dossier_fret_id')->constrained('dossiers_fret');
            $table->enum('type_document', ['manifeste', 'besc', 'declaration_douaniere', 'bon_a_enlever', 'ordre_transit', 'piece_identite_chauffeur', 'permis_conduire', 'carte_grise', 'agrement_transporteur', 'autre']);
            $table->string('chemin_fichier');
            $table->date('date_validite')->nullable();
            $table->enum('statut_verification', ['en_attente', 'conforme', 'non_conforme', 'manquant', 'doublon'])->default('en_attente');
            $table->softDeletes();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('documents');
    }
};
