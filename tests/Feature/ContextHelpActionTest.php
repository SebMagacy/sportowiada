<?php

namespace Tests\Feature;

use App\Filament\Actions\ContextHelpAction;
use Filament\Facades\Filament;
use Guava\FilamentKnowledgeBase\Actions\HelpAction;
use Illuminate\Support\Facades\File;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Finder\SplFileInfo;
use Tests\TestCase;

class ContextHelpActionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('panel');
    }

    public function test_existing_article_builds_visible_help_action(): void
    {
        $action = ContextHelpAction::make('lista-uzytkownikow');

        $this->assertInstanceOf(HelpAction::class, $action);
        $this->assertSame('help', $action->getName());
        $this->assertFalse($action->isHidden());
    }

    #[DataProvider('unavailableArticles')]
    public function test_unavailable_article_builds_hidden_help_action(?string $article): void
    {
        $action = ContextHelpAction::make($article);

        $this->assertNotInstanceOf(HelpAction::class, $action);
        $this->assertSame('help', $action->getName());
        $this->assertTrue($action->isHidden());
    }

    /**
     * @return array<string, array{0: ?string}>
     */
    public static function unavailableArticles(): array
    {
        return [
            'missing article' => ['nieistniejacy-artykul'],
            'no article' => [null],
        ];
    }

    public function test_help_articles_exist_in_all_panel_languages(): void
    {
        $articles = fn (string $locale): array => collect(File::allFiles(base_path("docs/pomoc/{$locale}")))
            ->map(fn (SplFileInfo $file): string => $file->getRelativePathname())
            ->sort()
            ->values()
            ->all();

        $this->assertNotEmpty($articles('pl'));
        $this->assertSame($articles('pl'), $articles('en'));
        $this->assertSame($articles('pl'), $articles('de'));
    }
}
