<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dossiers_fret', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('reference_metier')->unique();
            $table->enum('type_operation', ['import', 'export', 'transit']);
            $table->enum('statut', ['brouillon', 'soumis', 'en_attente', 'a_completer', 'valide', 'rejete', 'en_litige', 'cloture'])->default('brouillon');
            $table->text('motif_rejet')->nullable();
            
            $table->foreignUuid('chauffeur_id')->nullable()->constrained('chauffeurs');
            $table->foreignUuid('vehicule_id')->nullable()->constrained('vehicules');
            $table->foreignUuid('transporteur_id')->nullable()->constrained('transporteurs');
            
            $table->foreignUuid('created_by')->constrained('users');
            
            $table->timestamps();
            $table->softDeletes();
            
            $table->index('statut');
            $table->index('type_operation');
            $table->index('transporteur_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dossiers_fret');
    }
};
