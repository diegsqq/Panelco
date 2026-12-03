<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const FOREIGN_KEYS = ['approval_reviewed_by', 'assigned_to', 'reviewed_by'];

    private const OTHER_COLUMNS = [
        'approval_status', 'approval_reviewed_at', 'approval_review_note',
        'workflow_status', 'submitted_at', 'reviewed_at', 'review_decision_note',
    ];

    public function up(): void
    {
        foreach (self::FOREIGN_KEYS as $column) {
            if (Schema::hasColumn('documents', $column)) {
                Schema::table('documents', fn (Blueprint $table) => $table->dropConstrainedForeignId($column));
            }
        }

        $columns = array_values(array_filter(self::OTHER_COLUMNS, fn (string $column) => Schema::hasColumn('documents', $column)));
        if ($columns !== []) {
            Schema::table('documents', fn (Blueprint $table) => $table->dropColumn($columns));
        }
    }

    public function down(): void
    {
        Schema::table('documents', function (Blueprint $table) {
            foreach (['approval_status' => 'string', 'workflow_status' => 'string', 'approval_review_note' => 'text', 'review_decision_note' => 'text',
                'approval_reviewed_at' => 'timestamp', 'submitted_at' => 'timestamp', 'reviewed_at' => 'timestamp'] as $column => $type) {
                if (! Schema::hasColumn('documents', $column)) {
                    $table->{$type}($column)->nullable();
                }
            }
            foreach (self::FOREIGN_KEYS as $column) {
                if (! Schema::hasColumn('documents', $column)) {
                    $table->foreignId($column)->nullable()->constrained('users')->nullOnDelete();
                }
            }
        });
    }
};
