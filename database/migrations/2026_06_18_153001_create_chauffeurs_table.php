<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('chauffeurs', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('transporteur_id')->constrained('transporteurs');
            $table->string('nom');
            $table->string('prenom');
            $table->string('numero_piece_identite');
            $table->string('numero_permis');
            $table->date('date_expiration_permis');
            $table->enum('statut', ['actif', 'suspendu', 'revoque'])->default('actif');
            $table->enum('niveau_verification', ['non_verifie', 'en_cours', 'verifie'])->default('non_verifie');
            $table->integer('score_conformite')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chauffeurs');
    }
};
