<?php

namespace Database\Seeders;

use App\Models\Conversation;
use App\Models\Notification;
use App\Models\PasswordResetRequest;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Realistic sample alerts, chat history and reset requests for demos and
 * design reviews (audit P4-5). It only adds rows and is never run by the
 * default seeder: php artisan db:seed --class=DemoDataSeeder
 */
class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::where('email', 'admin@panelco3.local')->first();
        $manager = User::where('email', 'manager@panelco3.local')->first();
        $employee = User::where('email', 'employee@panelco3.local')->first();

        if (! $admin || ! $employee) {
            $this->command?->warn('Run the default seeder first; the demo data needs the seeded accounts.');

            return;
        }

        $alerts = [
            [$employee, 'document_processed', 'Line inspection report is ready', 'Feeder 3 line inspection, Oct 2026 can now be searched.', false],
            [$employee, 'document_failed', 'Scanned memo could not be read', 'Memo 2026-114 is a scan without text. Upload a clearer copy or a PDF with text.', false],
            [$employee, 'document_approved', 'Office order approved', 'Office Order No. 47, s. 2026 was approved by the Document Manager.', true],
            [$manager ?? $admin, 'approval_requested', 'Work order waiting for approval', 'Work Order WO-2026-0312 (pole replacement, Brgy. Poblacion) needs your review.', false],
            [$admin, 'storage_alert', 'Backup not configured', 'The encrypted local backup folder is missing. Set it up under System health.', false],
        ];
        foreach ($alerts as [$user, $type, $title, $message, $read]) {
            Notification::create([
                'user_id' => $user->id,
                'type' => $type,
                'title' => $title,
                'message' => $message,
                'metadata' => ['demo' => true],
                'is_read' => $read,
                'read_at' => $read ? now() : null,
            ]);
        }

        foreach ([
            'What corrective actions were recorded in the Feeder 3 inspection?',
            'Summarize Office Order No. 47, s. 2026',
            'Which work orders mention transformer replacement this quarter?',
            'Translate the October outage advisory to Filipino',
        ] as $title) {
            Conversation::create(['user_id' => $employee->id, 'title' => $title]);
        }

        PasswordResetRequest::create([
            'user_id' => $employee->id,
            'employee_id' => $employee->employee_id,
            'reason' => 'Forgot my password after two weeks of field work.',
            'status' => 'pending',
        ]);

        $this->command?->info('Demo alerts, chats and a reset request were added.');
    }
}
