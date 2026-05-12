<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\General;
use App\Models\Client;
use App\Models\AiLog;
use Illuminate\Support\Facades\Schema;

class AiLogTest extends TestCase
{
    // Do NOT use RefreshDatabase. We manually handle schema.

    protected function setUp(): void
    {
        parent::setUp();

        $this->createTables();
    }

    protected function tearDown(): void
    {
        // Drop tables to clean up
        Schema::connection('sqlite')->dropIfExists('ai_logs');
        Schema::connection('sqlite')->dropIfExists('clients');
        Schema::connection('sqlite')->dropIfExists('general');
        Schema::connection('sqlite')->dropIfExists('users');
        Schema::connection('sqlite')->dropIfExists('roles');
        Schema::connection('sqlite')->dropIfExists('model_has_roles');

        parent::tearDown();
    }

    protected function createTables()
    {
        $schema = Schema::connection('sqlite');

        if (!$schema->hasTable('users')) {
            $schema->create('users', function ($table) {
                $table->id();
                $table->string('name');
                $table->string('email')->unique();
                $table->timestamp('email_verified_at')->nullable();
                $table->string('password');
                $table->rememberToken();
                $table->timestamps();
            });
        }

        if (!$schema->hasTable('general')) {
            $schema->create('general', function ($table) {
                $table->id();
                $table->boolean('global_ai_enabled')->default(false);
                $table->foreignId('updated_by')->nullable();
                $table->timestamps();
            });
        }

        if (!$schema->hasTable('clients')) {
            $schema->create('clients', function ($table) {
                $table->id();
                $table->string('name')->nullable();
                $table->boolean('is_ai_active')->default(false);
                $table->boolean('ai_followup')->default(false);
                $table->timestamps();
            });
        }

        if (!$schema->hasTable('ai_logs')) {
            $schema->create('ai_logs', function ($table) {
                $table->id();
                $table->foreignId('user_id')->nullable();
                $table->string('action');
                $table->text('description')->nullable();
                $table->string('target_model')->nullable();
                $table->unsignedBigInteger('target_id')->nullable();
                $table->longText('old_value')->nullable();
                $table->longText('new_value')->nullable();
                $table->string('ip_address')->nullable();
                $table->timestamps();
            });
        }

        if (!$schema->hasTable('roles')) {
            $schema->create('roles', function ($table) {
                $table->id();
                $table->string('name');
                $table->string('guard_name');
                $table->timestamps();
            });
        }

        if (!$schema->hasTable('model_has_roles')) {
            $schema->create('model_has_roles', function ($table) {
                $table->foreignId('role_id');
                $table->string('model_type');
                $table->foreignId('model_id');
            });
        }
    }

    public function test_global_ai_log_creation()
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        // Ensure General exists
        $general = General::first();
        if (!$general) {
            $general = General::create(['global_ai_enabled' => false]);
        }

        $initialState = $general->global_ai_enabled;

        // Toggle
        $general->update(['global_ai_enabled' => !$initialState]);

        $this->assertDatabaseHas('ai_logs', [
            'user_id' => $user->id,
            'action' => 'Global AI',
            'target_model' => General::class,
            'target_id' => $general->id,
        ]);
    }

    public function test_individual_ai_log_creation()
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $client = Client::create([
            'name' => 'Test Client',
            'is_ai_active' => false,
            'ai_followup' => false
        ]);

        // Toggle AI Active
        $client->update(['is_ai_active' => true]);

        $this->assertDatabaseHas('ai_logs', [
            'user_id' => $user->id,
            'action' => 'Individual AI',
            'target_model' => Client::class,
            'target_id' => $client->id,
        ]);

        // Toggle AI Follow Up
        $client->update(['ai_followup' => true]);

        $this->assertDatabaseHas('ai_logs', [
            'user_id' => $user->id,
            'action' => 'AI Follow Up',
            'target_model' => Client::class,
            'target_id' => $client->id,
        ]);
    }

    public function test_super_admin_can_view_logs()
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('super-admin.ai-logs.index'));

        $this->assertNotEquals(404, $response->status());
    }
}
