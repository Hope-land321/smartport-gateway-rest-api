<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transporteurs', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('raison_sociale');
            $table->string('numero_agrement')->unique();
            $table->string('contact_email');
            $table->string('contact_telephone');
            $table->enum('statut', ['actif', 'suspendu', 'revoque', 'sous_surveillance'])->default('actif');
            $table->enum('niveau_verification', ['non_verifie', 'en_cours', 'verifie'])->default('non_verifie');
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transporteurs');
    }
};
