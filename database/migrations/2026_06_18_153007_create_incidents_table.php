<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('incidents', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->enum('type_incident', ['piece_manquante', 'qr_suspect', 'fraude_suspectee', 'substitution_identite', 'autre']);
            $table->foreignUuid('dossier_fret_id')->nullable()->constrained('dossiers_fret');
            $table->foreignUuid('acces_id')->nullable()->constrained('acces');
            $table->uuid('scan_id')->nullable(); // created later, so no foreign constraint right now or we do it later. Wait, we can't do it before scans table. We will just use uuid.
            $table->enum('statut', ['ouvert', 'assigne', 'en_cours', 'resolu', 'clos'])->default('ouvert');
            $table->foreignUuid('assigne_a_user_id')->nullable()->constrained('users');
            $table->text('resolution_commentaire')->nullable();
            $table->dateTime('resolved_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('incidents');
    }
};
