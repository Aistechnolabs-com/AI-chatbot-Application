<?php

namespace App\Console\Commands;

use App\Models\Client;
use App\Models\Conversation;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class FixWhatsAppDirectConversations extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'whatsapp:fix-direct-conversations 
                            {--dry-run : Run without making changes}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Fix WhatsApp Direct conversations by cleaning phone numbers and linking clients';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $isDryRun = $this->option('dry-run');

        if ($isDryRun) {
            $this->warn('🔍 DRY RUN MODE - No changes will be made');
        }

        $this->info('🔄 Finding WhatsApp Direct conversations...');

        // Get all WhatsApp Direct conversations
        $conversations = Conversation::where('integration_source', 'whatsapp_direct')
            ->with(['client', 'messages' => function($query) {
                $query->orderBy('created_at', 'desc')->limit(1);
            }])
            ->get();

        $this->info(sprintf('Found %d WhatsApp Direct conversations', $conversations->count()));

        $fixed = 0;
        $skipped = 0;
        $errors = 0;

        $progressBar = $this->output->createProgressBar($conversations->count());
        $progressBar->start();

        foreach ($conversations as $conversation) {
            try {
                $progressBar->advance();

                // Try to get actual phone from message raw payload (remoteJidAlt field)
                $actualPhone = null;
                $latestMessage = $conversation->messages->first(); // Already loaded via eager loading
                
                if ($latestMessage && $latestMessage->raw_payload) {
                    $payload = is_array($latestMessage->raw_payload) 
                        ? $latestMessage->raw_payload 
                        : json_decode($latestMessage->raw_payload, true);
                    
                    // Check for remoteJidAlt (contains actual phone for @lid conversations)
                    $remoteJidAlt = $payload['key']['remoteJidAlt'] ?? null;
                    if ($remoteJidAlt) {
                        $actualPhone = str_replace(['@s.whatsapp.net', '@g.us', '@lid'], '', $remoteJidAlt);
                    }
                }

                // Fallback to contact_phone or display_id
                $rawPhone = $actualPhone ?? $conversation->contact_phone ?? $conversation->display_id;
                
                if (empty($rawPhone)) {
                    $skipped++;
                    continue;
                }

                // Clean phone number (remove @lid, @s.whatsapp.net, @g.us)
                $cleanPhone = str_replace(['@s.whatsapp.net', '@g.us', '@lid'], '', $rawPhone);

                // Skip if already clean
                if ($cleanPhone === $rawPhone && $conversation->clients_id) {
                    $skipped++;
                    continue;
                }

                // Find or create client
                $client = Client::where('phone', $cleanPhone)->first();

                if (!$client) {
                    $displayName = $conversation->contact_display_name ?? 'WhatsApp Contact';
                    [$firstName, $lastName] = $this->splitName($displayName);

                    if (!$isDryRun) {
                        $client = Client::create([
                            'first_name' => $firstName,
                            'last_name' => $lastName,
                            'name' => trim($displayName ?: $firstName),
                            'phone' => $cleanPhone,
                            'status' => 'active',
                            'client_type' => 'general',
                            'contact_type' => 'lead',
                        ]);

                        $this->line('');
                        $this->info(sprintf('✅ Created client: %s (%s)', $client->name, $cleanPhone));
                    } else {
                        $this->line('');
                        $this->info(sprintf('Would create client: %s (%s)', $displayName, $cleanPhone));
                    }
                }

                // Update conversation
                if (!$isDryRun) {
                    $conversation->contact_phone = $cleanPhone;
                    $conversation->display_id = $cleanPhone;
                    if ($client) {
                        $conversation->clients_id = $client->id;
                    }
                    $conversation->save();
                }

                $fixed++;

            } catch (\Exception $e) {
                $this->line('');
                $this->error(sprintf('❌ Error processing conversation %d: %s', $conversation->id, $e->getMessage()));
                Log::error('Failed to fix WhatsApp Direct conversation', [
                    'conversation_id' => $conversation->id,
                    'error' => $e->getMessage()
                ]);
                $errors++;
            }
        }

        $progressBar->finish();
        $this->line('');
        $this->line('');

        // Summary
        $this->info('═══════════════════════════════════════════');
        $this->info('          SUMMARY');
        $this->info('═══════════════════════════════════════════');
        $this->info(sprintf('✅ Fixed: %d', $fixed));
        $this->info(sprintf('⏭️  Skipped: %d', $skipped));
        $this->info(sprintf('❌ Errors: %d', $errors));
        $this->info('═══════════════════════════════════════════');

        if ($isDryRun) {
            $this->line('');
            $this->warn('⚠️  This was a DRY RUN. Run without --dry-run to apply changes.');
        }

        return Command::SUCCESS;
    }

    private function splitName(?string $fullName): array
    {
        if (empty(trim($fullName ?? ''))) {
            return ['WhatsApp', 'Contact'];
        }

        $parts = explode(' ', trim($fullName), 2);

        return [
            $parts[0] ?? 'WhatsApp',
            $parts[1] ?? '',
        ];
    }
}

