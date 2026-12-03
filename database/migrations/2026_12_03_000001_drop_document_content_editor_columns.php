<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const TEXT_COLUMNS = ['content', 'content_header', 'content_footer'];

    private const OTHER_COLUMNS = ['content_updated_at', 'page_paper', 'page_orientation', 'page_margins'];

    public function up(): void
    {
        // In-app edits were baked into DOCX versions by a build that still had the
        // command; dropping un-baked edits here would lose them for good.
        $textColumns = array_values(array_filter(self::TEXT_COLUMNS, fn (string $column) => Schema::hasColumn('documents', $column)));
        if ($textColumns !== []) {
            $hasEdits = DB::table('documents')->where(function ($query) use ($textColumns) {
                foreach ($textColumns as $column) {
                    $query->orWhere(fn ($q) => $q->whereNotNull($column)->where($column, '!=', ''));
                }
            })->exists();

            if ($hasEdits) {
                throw new RuntimeException('Documents still hold in-app edited content. Run smartdocs:bake-edited-content from a build before this migration.');
            }
        }

        if (Schema::hasColumn('documents', 'content_updated_by')) {
            Schema::table('documents', fn (Blueprint $table) => $table->dropConstrainedForeignId('content_updated_by'));
        }

        $columns = array_values(array_filter(
            [...self::TEXT_COLUMNS, ...self::OTHER_COLUMNS],
            fn (string $column) => Schema::hasColumn('documents', $column)
        ));
        if ($columns !== []) {
            Schema::table('documents', fn (Blueprint $table) => $table->dropColumn($columns));
        }
    }

    public function down(): void
    {
        Schema::table('documents', function (Blueprint $table) {
            foreach (['content' => 'longText', 'content_header' => 'text', 'content_footer' => 'text', 'content_updated_at' => 'timestamp'] as $column => $type) {
                if (! Schema::hasColumn('documents', $column)) {
                    $table->{$type}($column)->nullable();
                }
            }
            if (! Schema::hasColumn('documents', 'content_updated_by')) {
                $table->foreignId('content_updated_by')->nullable()->constrained('users')->nullOnDelete();
            }
            foreach (['page_paper', 'page_orientation', 'page_margins'] as $column) {
                if (! Schema::hasColumn('documents', $column)) {
                    $table->string($column, 16)->nullable();
                }
            }
        });
    }
};
