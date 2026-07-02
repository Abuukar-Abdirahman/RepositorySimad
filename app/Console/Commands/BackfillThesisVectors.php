<?php

namespace App\Console\Commands;

use App\Models\Thesis;
use App\Models\ThesisVector;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

class BackfillThesisVectors extends Command
{
    protected $signature = 'theses:backfill-vectors {--all : Re-embed every thesis, even ones that already have a vector}';

    protected $description = 'Generate semantic embeddings for theses that do not have one yet (needed for meaning-based search).';

    public function handle(): int
    {
        $aiUrl = config('thesis.ai.service_url', 'http://localhost:8001');

        // Make sure the AI service is reachable before we start a long loop.
        try {
            $health = Http::timeout(10)->get("{$aiUrl}/health");
            if (! $health->ok()) {
                $this->error("AI service at {$aiUrl} is not healthy. Start the Python service first.");
                return self::FAILURE;
            }
        } catch (\Throwable $e) {
            $this->error("Cannot reach AI service at {$aiUrl}: {$e->getMessage()}");
            return self::FAILURE;
        }

        $query = Thesis::with('keywords');

        if (! $this->option('all')) {
            $query->whereDoesntHave('vector');
        }

        $total = $query->count();

        if ($total === 0) {
            $this->info('All theses already have embeddings. Nothing to do.');
            return self::SUCCESS;
        }

        $this->info("Embedding {$total} thesis/theses via {$aiUrl}/embed ...");
        $bar = $this->output->createProgressBar($total);
        $bar->start();

        $ok = 0;
        $skipped = 0;
        $failed = 0;

        $query->chunkById(50, function ($theses) use (&$ok, &$skipped, &$failed, $aiUrl, $bar) {
            foreach ($theses as $thesis) {
                $text = $this->buildText($thesis);

                if (mb_strlen(trim($text)) < 5) {
                    $skipped++;
                    $bar->advance();
                    continue;
                }

                try {
                    $response = Http::timeout(60)->post("{$aiUrl}/embed", ['text' => $text]);

                    if (! $response->ok()) {
                        $failed++;
                        $bar->advance();
                        continue;
                    }

                    $embedding = $response->json('embedding', []);

                    if (empty($embedding)) {
                        $failed++;
                        $bar->advance();
                        continue;
                    }

                    ThesisVector::updateOrCreate(
                        ['thesis_id' => $thesis->id],
                        [
                            'embedding' => $embedding,
                            'model_version' => $response->json('model_version', 'all-MiniLM-L6-v2'),
                        ]
                    );

                    $ok++;
                } catch (\Throwable $e) {
                    $failed++;
                }

                $bar->advance();
            }
        });

        $bar->finish();
        $this->newLine(2);
        $this->info("Done. Embedded: {$ok}, skipped (no text): {$skipped}, failed: {$failed}.");

        return self::SUCCESS;
    }

    /**
     * Build the text we embed: title + abstract + keywords give the richest
     * semantic signal for meaning-based search.
     */
    protected function buildText(Thesis $thesis): string
    {
        $parts = [
            $thesis->title,
            $thesis->ai_abstract ?: $thesis->abstract,
            $thesis->keywords->pluck('keyword')->implode(', '),
        ];

        return trim(implode("\n", array_filter($parts)));
    }
}
