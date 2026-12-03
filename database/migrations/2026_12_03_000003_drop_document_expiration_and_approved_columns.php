<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('documents', 'expiration_date')) {
            Schema::table('documents', function (Blueprint $table) {
                if (Schema::hasIndex('documents', ['expiration_date'])) {
                    $table->dropIndex(['expiration_date']);
                }
                $table->dropColumn('expiration_date');
            });
        }

        if (Schema::hasColumn('documents', 'approved_by')) {
            Schema::table('documents', fn (Blueprint $table) => $table->dropConstrainedForeignId('approved_by'));
        }

        if (Schema::hasColumn('documents', 'approved_at')) {
            Schema::table('documents', fn (Blueprint $table) => $table->dropColumn('approved_at'));
        }
    }

    public function down(): void
    {
        Schema::table('documents', function (Blueprint $table) {
            if (! Schema::hasColumn('documents', 'expiration_date')) {
                $table->date('expiration_date')->nullable()->index();
            }
            if (! Schema::hasColumn('documents', 'approved_at')) {
                $table->timestamp('approved_at')->nullable();
            }
            if (! Schema::hasColumn('documents', 'approved_by')) {
                $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            }
        });
    }
};
