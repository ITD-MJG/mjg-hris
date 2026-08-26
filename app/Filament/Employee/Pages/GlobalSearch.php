<?php

namespace App\Filament\Employee\Pages;

use App\Services\SearchService;
use BackedEnum;
use Filament\Pages\Page;

class GlobalSearch extends Page
{
    protected string $view = 'filament.pages.global-search';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-magnifying-glass';

    protected static ?string $title = 'Search';

    public string $term = '';

    public array $results = ['employees' => [], 'documents' => []];

    public function search(): void
    {
        $this->results = app(SearchService::class)->search(auth()->user(), $this->term);
    }
}
