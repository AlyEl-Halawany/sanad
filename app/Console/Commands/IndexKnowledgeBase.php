<?php

namespace App\Console\Commands;

use App\Models\KbArticle;
use App\Services\Knowledge\KnowledgeIndexer;
use Illuminate\Console\Command;

class IndexKnowledgeBase extends Command
{
    protected $signature = 'kb:index {--article=* : Slugs to re-index} {--drafts : Include unpublished articles}';

    protected $description = 'Chunk and embed knowledge base articles for retrieval';

    public function handle(KnowledgeIndexer $indexer): int
    {
        $query = KbArticle::query();

        $slugs = (array) $this->option('article');
        if ($slugs !== []) {
            $query->whereIn('slug', $slugs);
        } elseif (! $this->option('drafts')) {
            $query->where('status', 'published');
        }

        $articles = $query->orderBy('id')->get();
        if ($articles->isEmpty()) {
            $this->warn('No articles matched.');

            return self::SUCCESS;
        }

        $rows = [];
        foreach ($articles as $article) {
            $count = $indexer->index($article);
            $rows[] = [$article->slug, $article->locale, $count];
        }

        $this->table(['article', 'locale', 'chunks'], $rows);
        $this->info(sprintf('Indexed %d article(s).', $articles->count()));

        return self::SUCCESS;
    }
}
