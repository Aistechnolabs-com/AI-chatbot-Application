<?php

namespace App\Console\Commands;

use App\Models\Conversation;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class FixLidPhoneNumbers extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'whatsapp:fix-lid-phones 
                            {--dry-run : Run without making changes}
                            {--conversation= : Fix a specific conversation ID}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Fix WhatsApp conversations that have LID phone numbers instead of actual phone numbers';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $isDryRun = $this->option('dry-run');
        $conversationId = $this->option('conversation');

        if ($isDryRun) {
            $this->warn('🔍 DRY RUN MODE - No changes will be made');
        }

        if ($conversationId) {
            return $this->fixSingleConversation($conversationId, $isDryRun);
        }

        $this->info('🔄 Finding WhatsApp Direct conversations with LID phone numbers...');

        // Find conversations where contact_phone contains @lid or looks like a LID
        $conversations = Conversation::where('integration_source', 'whatsapp_direct')
            ->where(function($query) {
                $query->where('contact_phone', 'like', '%@lid%')
                      ->orWhere('remote_jid', 'like', '%@lid%')
                      ->orWhereRaw('LENGTH(contact_phone) >= 14');
            })
            ->get();

        $this->info(sprintf('Found %d conversations with LID identifiers', $conversations->count()));

        if ($conversations->isEmpty()) {
            $this->info('✅ No conversations need fixing!');
            return Command::SUCCESS;
        }

        $fixed = 0;
        $skipped = 0;
        $errors = 0;

        $progressBar = $this->output->createProgressBar($conversations->count());
        $progressBar->start();

        foreach ($conversations as $conversation) {
            try {
                $progressBar->advance();

                $result = $this->fixConversation($conversation, $isDryRun);
                
                if ($result === 'fixed') {
                    $fixed++;
                } elseif ($result === 'skipped') {
                    $skipped++;
                }

            } catch (\Exception $e) {
                $this->line('');
                $this->error(sprintf('❌ Error processing conversation %d: %s', $conversation->id, $e->getMessage()));
                Log::error('Failed to fix LID phone number', [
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

    private function fixSingleConversation($conversationId, $isDryRun)
    {
        $conversation = Conversation::find($conversationId);

        if (!$conversation) {
            $this->error("Conversation {$conversationId} not found!");
            return Command::FAILURE;
        }

        $this->info("Fixing conversation {$conversationId}...");
        $this->line('');
        $this->info("Before:");
        $this->line("  Contact Phone: {$conversation->contact_phone}");
        $this->line("  Remote JID: {$conversation->remote_jid}");
        $this->line("  Display ID: {$conversation->display_id}");
        $this->line('');

        $result = $this->fixConversation($conversation, $isDryRun);

        if ($result === 'fixed' && !$isDryRun) {
            $conversation->refresh();
            $this->info("After:");
            $this->line("  Contact Phone: {$conversation->contact_phone}");
            $this->line("  Remote JID: {$conversation->remote_jid}");
            $this->line("  Display ID: {$conversation->display_id}");
            $this->line('');
            $this->info('✅ Conversation fixed!');
        } elseif ($result === 'fixed' && $isDryRun) {
            $this->warn('Would fix this conversation (dry-run mode)');
        } else {
            $this->info('⏭️  No changes needed');
        }

        return Command::SUCCESS;
    }

    private function fixConversation(Conversation $conversation, $isDryRun): string
    {
        // Check if contact_phone contains LID or other WhatsApp suffixes
        $contactPhone = $conversation->contact_phone;
        $remoteJid = $conversation->remote_jid;
        $displayId = $conversation->display_id;

        // Clean the phone number
        $cleanContactPhone = $this->cleanPhoneNumber($contactPhone);
        
        // If contact_phone looks like a LID (contains @lid or is not numeric after cleaning)
        $needsFix = false;
        $correctPhone = null;

        // Check if contact_phone is a LID or has WhatsApp suffixes
        if (str_contains($contactPhone ?? '', '@lid') || 
            str_contains($contactPhone ?? '', '@s.whatsapp.net') ||
            str_contains($contactPhone ?? '', '@g.us')) {
            $needsFix = true;
            
            // Try to get correct phone from display_id first
            if (!empty($displayId) && $this->isValidPhone($displayId)) {
                $correctPhone = $displayId;
            } else {
                // Try to extract from messages
                $correctPhone = $this->getPhoneFromMessages($conversation);
            }
        }
        
        // Also check if contact_phone is very long (likely a LID stored as phone)
        if (!$needsFix && strlen($contactPhone ?? '') >= 14) {
            // This is likely a LID stored as phone number
            $needsFix = true;
            
            // Check if display_id has a valid phone
            if (!empty($displayId) && $displayId !== $contactPhone && $this->isValidPhone($displayId)) {
                $correctPhone = $displayId;
            } else {
                // Try to extract from messages
                $correctPhone = $this->getPhoneFromMessages($conversation);
            }
        }

        if (!$needsFix) {
            return 'skipped';
        }

        if (!$correctPhone) {
            Log::warning('Could not determine correct phone number', [
                'conversation_id' => $conversation->id,
                'contact_phone' => $contactPhone,
                'remote_jid' => $remoteJid,
                'display_id' => $displayId
            ]);
            return 'skipped';
        }

        // Apply fix
        if (!$isDryRun) {
            $conversation->contact_phone = $correctPhone;
            $conversation->save();

            Log::info('Fixed LID phone number', [
                'conversation_id' => $conversation->id,
                'old_phone' => $contactPhone,
                'new_phone' => $correctPhone
            ]);
        }

        return 'fixed';
    }

    private function cleanPhoneNumber(?string $phone): string
    {
        if (empty($phone)) {
            return '';
        }

        return str_replace(['@s.whatsapp.net', '@g.us', '@lid'], '', $phone);
    }

    private function isValidPhone(?string $phone): bool
    {
        if (empty($phone)) {
            return false;
        }

        // Clean and check if it's numeric and reasonable length (7-15 digits)
        $clean = preg_replace('/[^0-9]/', '', $phone);
        return strlen($clean) >= 7 && strlen($clean) <= 15;
    }

    private function getPhoneFromMessages(Conversation $conversation): ?string
    {
        // Try to get phone from latest message's raw payload
        $message = $conversation->messages()
            ->whereNotNull('raw_payload')
            ->orderBy('created_at', 'desc')
            ->first();

        if (!$message || !$message->raw_payload) {
            return null;
        }

        $payload = is_array($message->raw_payload) 
            ? $message->raw_payload 
            : json_decode($message->raw_payload, true);

        // Check for remoteJidAlt (contains actual phone for @lid conversations)
        $remoteJidAlt = $payload['key']['remoteJidAlt'] ?? null;
        if ($remoteJidAlt) {
            $phone = $this->cleanPhoneNumber($remoteJidAlt);
            if ($this->isValidPhone($phone)) {
                return $phone;
            }
        }

        return null;
    }
}

