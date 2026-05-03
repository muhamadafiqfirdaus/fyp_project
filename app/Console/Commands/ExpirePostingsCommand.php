<?php

namespace App\Console\Commands;

use App\Services\PostingExpiryService;
use Illuminate\Console\Command;

class ExpirePostingsCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'postings:expire';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Expire approved job and internship postings whose vacancy window has ended';

    /**
     * Execute the console command.
     */
    public function handle(PostingExpiryService $postingExpiryService): int
    {
        $expiredCount = $postingExpiryService->expireApprovedPostings();

        $this->info('Expired postings: '.$expiredCount);

        return self::SUCCESS;
    }
}
