<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('users')->where('role', 'document_manager')->update(['role' => 'employee']);

        Schema::dropIfExists('category_user');

        if (Schema::hasColumn('document_categories', 'access_level')) {
            Schema::table('document_categories', function (Blueprint $table) {
                if (Schema::hasIndex('document_categories', ['access_level'])) {
                    $table->dropIndex(['access_level']);
                }
                $table->dropColumn('access_level');
            });
        }

        if (Schema::hasColumn('document_categories', 'created_by')) {
            Schema::table('document_categories', function (Blueprint $table) {
                if (Schema::hasIndex('document_categories', ['created_by'])) {
                    $table->dropIndex(['created_by']);
                }
                $table->dropConstrainedForeignId('created_by');
            });
        }
    }

    // Roles are not restored: former document managers stay employees.
    public function down(): void
    {
        Schema::table('document_categories', function (Blueprint $table) {
            if (! Schema::hasColumn('document_categories', 'access_level')) {
                $table->string('access_level')->nullable();
            }
            if (! Schema::hasColumn('document_categories', 'created_by')) {
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            }
        });

        if (! Schema::hasTable('category_user')) {
            Schema::create('category_user', function (Blueprint $table) {
                $table->id();
                $table->foreignId('category_id')->nullable()->constrained('document_categories')->cascadeOnDelete();
                $table->foreignId('user_id')->nullable()->constrained('users')->cascadeOnDelete();
                $table->timestamps();
            });
        }
    }
};
