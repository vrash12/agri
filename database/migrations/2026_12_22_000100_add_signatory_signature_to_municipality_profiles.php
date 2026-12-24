<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Owner decision (December 22, 2026): each LGU may store its card signatory's signature
 * image so farmer registry cards carry it automatically. Additive: one nullable column.
 * The file itself lives on the private disk; this column holds only its generated path.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('municipality_profiles', function (Blueprint $table) {
            $table->string('signatory_signature_path')->nullable()->after('signatory_title');
        });
    }

    public function down(): void
    {
        Schema::table('municipality_profiles', function (Blueprint $table) {
            $table->dropColumn('signatory_signature_path');
        });
    }
};
