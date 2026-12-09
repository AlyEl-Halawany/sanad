<?php

namespace App\Providers;

use App\Contracts\EmbeddingProvider;
use App\Contracts\LexicalSearcher;
use App\Contracts\ReplyDrafter;
use App\Services\Drafting\GroundedTemplateDrafter;
use App\Services\Drafting\OpenAiReplyDrafter;
use App\Services\Knowledge\EmbeddingProviderManager;
use App\Services\Retrieval\MySqlFullTextSearcher;
use App\Services\Retrieval\SqliteLexicalSearcher;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(EmbeddingProvider::class, fn ($app) => $app->make(EmbeddingProviderManager::class)->resolve());

        $this->app->bind(ReplyDrafter::class, function ($app) {
            return config('sanad.drafts.provider') === 'openai'
                ? new OpenAiReplyDrafter(
                    (string) config('sanad.embeddings.base_url'),
                    (string) config('sanad.embeddings.api_key'),
                    (string) config('sanad.drafts.model'),
                )
                : $app->make(GroundedTemplateDrafter::class);
        });

        $this->app->bind(LexicalSearcher::class, function ($app) {
            return DB::connection()->getDriverName() === 'mysql'
                ? new MySqlFullTextSearcher
                : $app->make(SqliteLexicalSearcher::class);
        });
    }

    public function boot(): void
    {
        Model::shouldBeStrict(! $this->app->isProduction());
    }
}
