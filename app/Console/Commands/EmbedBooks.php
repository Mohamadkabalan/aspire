<?php

namespace App\Console\Commands;

use App\Models\Book;
use App\Services\AiService;
use Illuminate\Console\Command;

class EmbedBooks extends Command
{
    protected $signature = 'books:embed {--force : Re-embed books whose text has not changed}';

    protected $description = 'Compute or refresh the embeddings used by semantic book search';

    public function handle(AiService $ai): int
    {
        if (! $ai->isConfigured()) {
            $this->error('OPENAI_API_KEY is not set.');

            return self::FAILURE;
        }

        $embedded = $skipped = 0;
        Book::active()->chunkById(50, function ($books) use ($ai, &$embedded, &$skipped) {
            foreach ($books as $book) {
                $ai->embedBook($book, (bool) $this->option('force')) ? $embedded++ : $skipped++;
            }
        });

        $this->info("Embedded {$embedded} book(s); {$skipped} unchanged or failed.");

        return self::SUCCESS;
    }
}
