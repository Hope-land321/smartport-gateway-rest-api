<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('terminaux', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('nom');
            $table->string('identifiant_materiel')->unique();
            $table->string('ip_autorisee')->nullable();
            $table->enum('statut', ['actif', 'revoque', 'en_attente'])->default('en_attente');
            $table->dateTime('revoque_at')->nullable();
            $table->foreignUuid('created_by')->constrained('users');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('terminaux');
    }
};
