<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('affectations_historique', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('dossier_fret_id')->constrained('dossiers_fret');
            $table->foreignUuid('chauffeur_id')->constrained('chauffeurs');
            $table->foreignUuid('vehicule_id')->constrained('vehicules');
            $table->timestamp('affecte_at');
            $table->foreignUuid('created_by')->constrained('users');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('affectations_historique');
    }
};
