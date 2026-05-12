<?php

namespace App\Console\Commands;

use App\Models\Tag;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

class ClearTagCache extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'tags:clear-cache
                            {--all : Clear all cache, not just tags}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Clear tag-related caches';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        if ($this->option('all')) {
            $this->info('Clearing all application cache...');
            Cache::flush();
            $this->info('✓ All cache cleared successfully!');
        } else {
            $this->info('Clearing tag-related caches...');
            Tag::clearCache();
            $this->info('✓ Tag cache cleared successfully!');
        }

        // Show current statistics
        $this->newLine();
        $this->info('Current Tag Statistics:');
        $stats = Tag::getStatistics();
        
        $this->table(
            ['Metric', 'Count'],
            [
                ['Total Tags', $stats['total']],
                ['Active Tags', $stats['active']],
                ['Inactive Tags', $stats['inactive']],
            ]
        );

        return self::SUCCESS;
    }
}

