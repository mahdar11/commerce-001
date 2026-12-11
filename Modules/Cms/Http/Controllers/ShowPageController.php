<?php

declare(strict_types=1);

namespace Modules\Cms\Http\Controllers;

use Inertia\Inertia;
use Inertia\Response;
use Modules\Cms\Infrastructure\Queries\PageQuery;

final class ShowPageController
{
    public function __invoke(string $slug, PageQuery $pages): Response
    {
        return Inertia::render('Cms/Show', ['page' => $pages->published($slug) ?? abort(404)]);
    }
}
