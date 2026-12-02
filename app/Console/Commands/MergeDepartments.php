<?php

namespace App\Console\Commands;

use App\Models\AuditLog;
use App\Models\Department;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Merge a duplicate department into the one to keep: moves users, memberships
 * and documents (including AI suggestions), then deletes the duplicate.
 * Dry run unless --force is passed.
 */
class MergeDepartments extends Command
{
    protected $signature = 'departments:merge {from : ID of the duplicate to remove} {into : ID of the department to keep} {--force : Apply the merge (default is a dry run)}';

    protected $description = 'Merge a duplicate department into another and delete the duplicate';

    public function handle(): int
    {
        $from = Department::find($this->argument('from'));
        $into = Department::find($this->argument('into'));

        if (! $from || ! $into || $from->is($into)) {
            $this->error('Give two different, existing department IDs.');

            return self::FAILURE;
        }

        $counts = [
            'users (primary department)' => DB::table('users')->where('department_id', $from->id)->count(),
            'department memberships' => DB::table('department_user')->where('department_id', $from->id)->count(),
            'documents' => DB::table('documents')->where('department_id', $from->id)->count(),
            'documents (AI suggestion)' => DB::table('documents')->where('suggested_department_id', $from->id)->count(),
        ];

        $this->info("Merge \"{$from->name}\" (#{$from->id}) into \"{$into->name}\" (#{$into->id})");
        $this->table(['Moves', 'Rows'], collect($counts)->map(fn ($n, $k) => [$k, $n])->values());

        if (! $this->option('force')) {
            $this->warn('Dry run. Nothing changed. Add --force to apply.');

            return self::SUCCESS;
        }

        DB::transaction(function () use ($from, $into): void {
            DB::table('users')->where('department_id', $from->id)->update(['department_id' => $into->id]);
            DB::table('documents')->where('department_id', $from->id)->update(['department_id' => $into->id]);
            DB::table('documents')->where('suggested_department_id', $from->id)->update(['suggested_department_id' => $into->id]);

            // Drop memberships the user already has in the kept department, then move the rest.
            $already = DB::table('department_user')->where('department_id', $into->id)->pluck('user_id');
            DB::table('department_user')->where('department_id', $from->id)->whereIn('user_id', $already)->delete();
            DB::table('department_user')->where('department_id', $from->id)->update(['department_id' => $into->id]);

            AuditLog::create([
                'user_id' => null,
                'action' => 'department.merged',
                'entity_type' => Department::class,
                'entity_id' => $into->id,
                'metadata' => ['merged_from' => $from->name, 'merged_from_id' => $from->id, 'into' => $into->name],
            ]);

            // Keep the duplicate's description and keywords if the kept department has none.
            $into->fill([
                'description' => $into->description ?: $from->description,
                'keywords' => $into->keywords ?: $from->keywords,
            ])->save();

            $from->delete();
        });

        $this->info('Merged.');

        return self::SUCCESS;
    }
}
