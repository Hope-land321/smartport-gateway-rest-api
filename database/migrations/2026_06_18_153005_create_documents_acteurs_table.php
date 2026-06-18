<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('documents_acteurs', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('entite_type');
            $table->uuid('entite_id');
            $table->string('type_document');
            $table->string('chemin_fichier');
            $table->date('date_validite')->nullable();
            $table->enum('statut', ['valide', 'expire', 'en_cours'])->default('valide');
            $table->timestamps();
            
            $table->index(['entite_type', 'entite_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('documents_acteurs');
    }
};
