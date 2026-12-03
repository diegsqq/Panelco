<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('documents', 'department_id')) {
            Schema::table('documents', function (Blueprint $table) {
                if (Schema::hasIndex('documents', ['department_id'])) {
                    $table->dropIndex(['department_id']);
                }
                $table->dropConstrainedForeignId('department_id');
            });
        }

        if (Schema::hasColumn('documents', 'suggested_department_id')) {
            Schema::table('documents', fn (Blueprint $table) => $table->dropConstrainedForeignId('suggested_department_id'));
        }

        foreach (['suggested_department_reason', 'department_classification_confidence'] as $column) {
            if (Schema::hasColumn('documents', $column)) {
                Schema::table('documents', fn (Blueprint $table) => $table->dropColumn($column));
            }
        }

        if (Schema::hasColumn('users', 'department_id')) {
            Schema::table('users', fn (Blueprint $table) => $table->dropConstrainedForeignId('department_id'));
        }

        Schema::dropIfExists('department_user');
        Schema::dropIfExists('departments');
    }

    public function down(): void
    {
        if (! Schema::hasTable('departments')) {
            Schema::create('departments', function (Blueprint $table) {
                $table->id();
                $table->string('name')->nullable();
                $table->text('description')->nullable();
                $table->text('keywords')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('department_user')) {
            Schema::create('department_user', function (Blueprint $table) {
                $table->id();
                $table->foreignId('department_id')->nullable()->constrained('departments')->cascadeOnDelete();
                $table->foreignId('user_id')->nullable()->constrained('users')->cascadeOnDelete();
                $table->timestamps();
            });
        }

        if (! Schema::hasColumn('users', 'department_id')) {
            Schema::table('users', fn (Blueprint $table) => $table->foreignId('department_id')->nullable()->constrained('departments')->nullOnDelete());
        }

        Schema::table('documents', function (Blueprint $table) {
            if (! Schema::hasColumn('documents', 'department_id')) {
                $table->foreignId('department_id')->nullable()->index()->constrained('departments')->nullOnDelete();
            }
            if (! Schema::hasColumn('documents', 'suggested_department_id')) {
                $table->foreignId('suggested_department_id')->nullable()->constrained('departments')->nullOnDelete();
            }
            if (! Schema::hasColumn('documents', 'suggested_department_reason')) {
                $table->text('suggested_department_reason')->nullable();
            }
            if (! Schema::hasColumn('documents', 'department_classification_confidence')) {
                $table->decimal('department_classification_confidence', 5, 4)->nullable();
            }
        });
    }
};
