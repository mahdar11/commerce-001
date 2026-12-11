<?php

declare(strict_types=1);

namespace Modules\Cms\Infrastructure\Queries;

use Modules\Cms\Infrastructure\Models\Page;
use Modules\Cms\Infrastructure\Services\MarkdownRenderer;

final class PageQuery
{
    public function __construct(private readonly MarkdownRenderer $markdown) {}

    /** @return list<array{id: int, slug: string, title: string, is_published: bool, required: bool, placeholders: int, updated_at: string}> */
    public function all(): array
    {
        return array_values(Page::query()->orderBy('title')->get()->map(fn (Page $page) => [
            'id' => $page->id,
            'slug' => $page->slug,
            'title' => $page->title,
            'is_published' => $page->is_published,
            'required' => $page->isRequired(),
            'placeholders' => Page::placeholdersIn($page->body),
            'updated_at' => $page->updated_at->toIso8601String(),
        ])->all());
    }

    /** @return array{id: int, slug: string, title: string, body: string, meta_title: string|null, meta_description: string|null, is_published: bool, required: bool} */
    public function forEdit(Page $page): array
    {
        return [
            'id' => $page->id,
            'slug' => $page->slug,
            'title' => $page->title,
            'body' => $page->body,
            'meta_title' => $page->meta_title,
            'meta_description' => $page->meta_description,
            'is_published' => $page->is_published,
            'required' => $page->isRequired(),
        ];
    }

    /** @return array{slug: string, title: string, body_html: string, meta_title: string|null, meta_description: string|null, updated_at: string}|null */
    public function published(string $slug): ?array
    {
        $page = Page::query()->where('slug', $slug)->where('is_published', true)->first();

        return $page === null ? null : [
            'slug' => $page->slug,
            'title' => $page->title,
            'body_html' => $this->markdown->toHtml($page->body),
            'meta_title' => $page->meta_title,
            'meta_description' => $page->meta_description,
            'updated_at' => $page->updated_at->toIso8601String(),
        ];
    }
}
