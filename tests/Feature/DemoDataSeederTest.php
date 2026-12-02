<?php

namespace Tests\Feature;

use App\Models\Conversation;
use App\Models\Notification;
use App\Models\PasswordResetRequest;
use Database\Seeders\DemoDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DemoDataSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_seeder_adds_realistic_rows_on_top_of_the_default_seed(): void
    {
        $this->seed();
        $this->seed(DemoDataSeeder::class);

        $this->assertSame(5, Notification::where('metadata->demo', true)->count());
        $this->assertSame(4, Conversation::count());
        $this->assertSame(1, PasswordResetRequest::where('status', 'pending')->count());
    }
}
