<?php

namespace App\Console\Commands;

use App\Models\Message;
use App\Services\AttachmentService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class ProcessExistingAttachments extends Command
{
    protected $signature = 'attachments:process-existing {--conversation_id=} {--limit=100}';
    protected $description = 'Process existing message attachments and download them from Chatwoot';

    public function handle()
    {
        $conversationId = $this->option('conversation_id');
        $limit = (int) $this->option('limit');

        $this->info('Processing existing attachments...');
        $this->line('');

        // Build query
        $query = Message::whereNotNull('attachments')
            ->whereDoesntHave('messageAttachments')
            ->with('conversation');

        if ($conversationId) {
            $query->where('conversation_id', $conversationId);
            $this->info("Filtering by conversation: {$conversationId}");
        }

        if ($limit > 0) {
            $query->limit($limit);
            $this->info("Limit: {$limit} messages");
        }

        $messages = $query->get();

        if ($messages->isEmpty()) {
            $this->warn('No messages with unprocessed attachments found.');
            return 0;
        }

        $this->info("Found {$messages->count()} messages with unprocessed attachments");
        $this->line('');

        $attachmentService = app(AttachmentService::class);
        $processed = 0;
        $failed = 0;
        $skipped = 0;

        $progressBar = $this->output->createProgressBar($messages->count());
        $progressBar->start();

        foreach ($messages as $message) {
            try {
                $attachmentsData = $message->attachments;

                // Skip if no attachments or not an array
                if (empty($attachmentsData) || !is_array($attachmentsData)) {
                    $skipped++;
                    $progressBar->advance();
                    continue;
                }

                // Process attachments
                $created = $attachmentService->processMessageAttachments($message, $attachmentsData);

                if (count($created) > 0) {
                    $processed++;
                    Log::info('Processed existing attachments', [
                        'message_id' => $message->id,
                        'attachments_count' => count($created)
                    ]);
                } else {
                    $skipped++;
                }

            } catch (\Exception $e) {
                $failed++;
                Log::error('Failed to process existing attachments', [
                    'message_id' => $message->id,
                    'error' => $e->getMessage()
                ]);
            }

            $progressBar->advance();
        }

        $progressBar->finish();
        $this->line('');
        $this->line('');

        // Summary
        $this->info('=== Processing Complete ===');
        $this->table(
            ['Status', 'Count'],
            [
                ['Processed', $processed],
                ['Skipped', $skipped],
                ['Failed', $failed],
                ['Total', $messages->count()]
            ]
        );

        if ($failed > 0) {
            $this->warn("Check logs for failed attachments: tail -f storage/logs/laravel.log | grep 'Failed to process'");
        }

        return 0;
    }
}

