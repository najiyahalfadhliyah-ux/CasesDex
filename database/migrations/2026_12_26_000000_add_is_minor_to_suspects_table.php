<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('suspects', function (Blueprint $table) {
            $table->boolean('is_minor')->default(false)->after('name'); // true = nama disembunyikan di halaman publik
        });
    }

    public function down(): void
    {
        Schema::table('suspects', function (Blueprint $table) {
            $table->dropColumn('is_minor');
        });
    }
};
