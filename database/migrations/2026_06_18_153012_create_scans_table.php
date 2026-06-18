<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('scans', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('acces_id')->nullable()->constrained('acces')->nullOnDelete();
            $table->foreignUuid('terminal_id')->constrained('terminaux');
            $table->enum('resultat', ['autorise', 'refuse', 'alerte']);
            $table->text('motif_refus')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });
        
        // Add foreign key to incidents table for scan_id now that scans exists
        Schema::table('incidents', function (Blueprint $table) {
            $table->foreign('scan_id')->references('id')->on('scans');
        });
    }

    public function down(): void
    {
        Schema::table('incidents', function (Blueprint $table) {
            $table->dropForeign(['scan_id']);
        });
        Schema::dropIfExists('scans');
    }
};
