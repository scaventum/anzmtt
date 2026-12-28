<?php

namespace App\Repositories;

use App\Models\Page;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class PageRepository
{
  public function getPageDataBySlug(string $slug, bool $published = true): object
  {
    $page = Page::with(['conference', 'callForPapers'])->slug($slug)->when($published, function (Builder $query) {
      $query->published();
    })->first();

    $pageData = $page?->toArray() ?? [
      'title' => 'Not found',
      'blocks' => [
        [
          'type' => 'error',
          'data' => [
            'body' => 'Sorry, the page you\'re looking for doesn\'t exist or under development.',
            'background' => 'light'
          ],
        ],
      ],
    ];

    return json_decode(json_encode($pageData));
  }

  public function checkPageFoundBySlug(string $slug, bool $published = true): bool
  {
    return Page::slug($slug)->when($published, function (Builder $query) {
      $query->published();
    })->exists();
  }

  public function getNewsPages(bool $published = true): Collection
  {
    $pages = Page::news()->when($published, function (Builder $query) {
      $query->published();
    })->orderByDesc('updated_at')->get();

    return $pages;
  }

  public function getConferencesPages(bool $published = true): Collection
  {
    return Page::query()
      ->with('conference')
      ->conferences()
      ->when($published, fn(Builder $query) => $query->published())
      ->leftJoin('conferences', 'conferences.page_id', '=', 'pages.id')
      ->orderByDesc('conferences.date_from')
      ->select('pages.*')
      ->get();
  }

  public function getCallForPapersPages(bool $published = true): Collection
  {
    $pages = Page::with('callForPapers')->callForPapersPages()->when($published, function (Builder $query) {
      $query->published();
    })
      ->leftJoin('call_for_papers', 'call_for_papers.page_id', '=', 'pages.id')
      ->orderByDesc('submission_deadline')
      ->select('pages.*')
      ->get();

    return $pages;
  }
}
