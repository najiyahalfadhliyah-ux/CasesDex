<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Info kasus nyata dari sumber publik. Hanya teks: bukan barang bukti terunggah (tabel evidence) dan bukan akun petugas.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cases', function (Blueprint $table) {
            $table->text('evidence_notes')->nullable()->after('suspected_motive');
            $table->text('investigators')->nullable()->after('evidence_notes');
            $table->text('sources')->nullable()->after('investigators'); // satu URL per baris
        });
    }

    public function down(): void
    {
        Schema::table('cases', function (Blueprint $table) {
            $table->dropColumn(['evidence_notes', 'investigators', 'sources']);
        });
    }
};
