<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\KnowledgeArticle;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KnowledgeArticleController extends Controller
{
    public function index(Request $request): View
    {
        $search = $request->string('q')->toString();
        $articles = KnowledgeArticle::with('category')
            ->when($search, fn ($q) => $q->where(fn ($w) => $w
                ->where('title', 'like', "%{$search}%")
                ->orWhere('question', 'like', "%{$search}%")
                ->orWhere('keywords', 'like', "%{$search}%")))
            ->when($request->filled('category'), fn ($q) => $q->where('category_id', $request->query('category')))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('admin.articles.index', [
            'articles' => $articles,
            'categories' => Category::orderBy('name')->get(),
            'search' => $search,
        ]);
    }

    public function create(): View
    {
        return view('admin.articles.form', [
            'article' => new KnowledgeArticle(['is_active' => true]),
            'categories' => Category::orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $article = KnowledgeArticle::create($data);
        AuditLogger::log('article.created', 'Membuat FAQ '.$article->title.'.', $article);

        return redirect()->route('admin.articles.index')->with('success', 'FAQ/knowledge base berhasil dibuat.');
    }

    public function edit(KnowledgeArticle $article): View
    {
        return view('admin.articles.form', [
            'article' => $article,
            'categories' => Category::orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, KnowledgeArticle $article): RedirectResponse
    {
        $article->update($this->validated($request));
        AuditLogger::log('article.updated', 'Memperbarui FAQ '.$article->title.'.', $article);

        return redirect()->route('admin.articles.index')->with('success', 'FAQ berhasil diperbarui.');
    }

    public function destroy(KnowledgeArticle $article): RedirectResponse
    {
        AuditLogger::log('article.deleted', 'Menghapus FAQ '.$article->title.'.');
        $article->delete();

        return redirect()->route('admin.articles.index')->with('success', 'FAQ berhasil dihapus.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'category_id' => ['nullable', 'exists:categories,id'],
            'title' => ['required', 'string', 'max:180'],
            'question' => ['required', 'string', 'max:1000'],
            'answer' => ['required', 'string', 'max:10000'],
            'keywords' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }
}
