<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vehicules', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('transporteur_id')->constrained('transporteurs');
            $table->string('immatriculation')->unique();
            $table->string('type_vehicule');
            $table->string('numero_carte_grise');
            $table->enum('statut', ['actif', 'suspendu', 'non_conforme'])->default('actif');
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vehicules');
    }
};
