<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('listes_surveillance', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->enum('entite_type', ['chauffeur', 'transporteur', 'vehicule']);
            $table->uuid('entite_id');
            $table->text('motif');
            $table->enum('niveau_alerte', ['faible', 'moyen', 'eleve']);
            $table->boolean('actif')->default(true);
            $table->foreignUuid('created_by')->constrained('users');
            $table->timestamps();
            
            $table->index(['entite_type', 'entite_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('listes_surveillance');
    }
};
