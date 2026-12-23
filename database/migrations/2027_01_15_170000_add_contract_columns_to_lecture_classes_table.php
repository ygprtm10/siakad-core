<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Additively extend lecture_classes with contract_content and contract_document_path
     * for SIM Akademik Perkuliahan > Data Kelas > Kelas Kuliah > Kontrak Kuliah.
     *
     * SQLite and MySQL compatible with Schema::hasTable / Schema::hasColumn guards.
     */
    public function up(): void
    {
        if (! Schema::hasTable('lecture_classes')) {
            return;
        }

        Schema::table('lecture_classes', function (Blueprint $table): void {
            if (! Schema::hasColumn('lecture_classes', 'contract_content')) {
                $table->longText('contract_content')->nullable();
            }

            if (! Schema::hasColumn('lecture_classes', 'contract_document_path')) {
                $table->string('contract_document_path', 255)->nullable();
            }
        });
    }

    /**
     * Reverse the additive contract columns safely.
     */
    public function down(): void
    {
        if (! Schema::hasTable('lecture_classes')) {
            return;
        }

        Schema::table('lecture_classes', function (Blueprint $table): void {
            $columns = array_values(array_filter(
                ['contract_content', 'contract_document_path'],
                static fn (string $column): bool => Schema::hasColumn('lecture_classes', $column),
            ));

            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};
