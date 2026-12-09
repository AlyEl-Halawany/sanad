<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateKbArticleRequest;
use App\Models\KbArticle;
use App\Models\KbCategory;
use App\Services\Knowledge\KnowledgeIndexer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KnowledgeBaseController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));

        $articles = KbArticle::query()
            ->with(['category', 'author'])
            ->when($search !== '', fn ($query) => $query->where(function ($inner) use ($search) {
                $inner->where('title', 'like', "%{$search}%")->orWhere('body', 'like', "%{$search}%");
            }))
            ->orderBy('title')
            ->paginate(20)
            ->withQueryString();

        return view('kb.index', [
            'articles' => $articles,
            'search' => $search,
            'categories' => KbCategory::query()->orderBy('sort_order')->get(),
            'stats' => [
                'articles' => KbArticle::query()->count(),
                'published' => KbArticle::query()->where('status', 'published')->count(),
                'chunks' => (int) KbArticle::query()->sum('chunk_count'),
                'indexed' => KbArticle::query()->whereNotNull('indexed_at')->count(),
            ],
        ]);
    }

    public function show(KbArticle $article): View
    {
        $this->authorize('view', $article);

        $article->load(['category', 'author', 'chunks']);

        return view('kb.show', ['article' => $article]);
    }

    public function edit(KbArticle $article): View
    {
        $this->authorize('update', $article);

        return view('kb.edit', ['article' => $article]);
    }

    public function update(UpdateKbArticleRequest $request, KbArticle $article, KnowledgeIndexer $indexer): RedirectResponse
    {
        $this->authorize('update', $article);

        $article->fill($request->validated());

        if ($article->status === 'published' && $article->published_at === null) {
            $article->published_at = now();
        }

        $article->save();

        $chunks = $indexer->index($article);

        return redirect()
            ->route('kb.show', $article)
            ->with('status', __('kb.reindexed', ['count' => $chunks]));
    }

    public function reindex(KbArticle $article, KnowledgeIndexer $indexer): RedirectResponse
    {
        $this->authorize('update', $article);

        $chunks = $indexer->index($article);

        return back()->with('status', __('kb.reindexed', ['count' => $chunks]));
    }
}
