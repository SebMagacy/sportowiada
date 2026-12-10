<?php

namespace Tests\Feature;

use App\Filament\Actions\ContextHelpAction;
use App\Filament\Resources\Disciplines\Pages\ListDisciplines;
use App\Filament\Resources\Leagues\Pages\ListLeagues;
use App\Filament\Resources\Roles\Pages\ListRoles;
use App\Filament\Resources\Seasons\Pages\ListSeasons;
use Filament\Facades\Filament;
use Guava\FilamentKnowledgeBase\Actions\HelpAction;
use Guava\FilamentKnowledgeBase\KnowledgeBaseRegistry;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Finder\SplFileInfo;
use Tests\TestCase;

class ContextHelpActionTest extends TestCase
{
    use LazilyRefreshDatabase;

    private ?string $temporaryHelpDocsPath = null;

    private ?string $originalHelpDocsPath = null;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('panel');
    }

    protected function tearDown(): void
    {
        if ($this->temporaryHelpDocsPath !== null) {
            app(KnowledgeBaseRegistry::class)->docsPath('pomoc', (string) $this->originalHelpDocsPath);
            app()->setLocale(config('app.locale'));
            Model::clearBootedModels();
            File::deleteDirectory($this->temporaryHelpDocsPath);
        }

        parent::tearDown();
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

    /**
     * @param  class-string  $page
     */
    #[DataProvider('listPagesWithoutArticles')]
    public function test_list_page_registers_hidden_help_without_article(string $page): void
    {
        $this->actingAs($this->createPanelAdministrator());

        Livewire::test($page)
            ->assertActionExists('help')
            ->assertActionHidden('help');
    }

    /**
     * @return array<string, array{0: class-string}>
     */
    public static function listPagesWithoutArticles(): array
    {
        return [
            'disciplines' => [ListDisciplines::class],
            'leagues' => [ListLeagues::class],
            'seasons' => [ListSeasons::class],
            'roles' => [ListRoles::class],
        ];
    }

    public function test_article_missing_only_in_current_language_builds_hidden_help_action(): void
    {
        $this->temporaryHelpDocsPath = sys_get_temp_dir().DIRECTORY_SEPARATOR.'sportowiada-help-'.Str::random(8);
        File::ensureDirectoryExists($this->temporaryHelpDocsPath.DIRECTORY_SEPARATOR.'pl');
        File::ensureDirectoryExists($this->temporaryHelpDocsPath.DIRECTORY_SEPARATOR.'en');
        File::put(
            $this->temporaryHelpDocsPath.DIRECTORY_SEPARATOR.'en'.DIRECTORY_SEPARATOR.'czesciowy-artykul.md',
            "---\ntitle: Partial article\n---\n\nContent.\n",
        );

        $registry = app(KnowledgeBaseRegistry::class);
        $this->originalHelpDocsPath = $registry->getDocsPaths()->get('pomoc');
        $this->assertNotNull($this->originalHelpDocsPath);
        $registry->docsPath('pomoc', $this->temporaryHelpDocsPath);

        $this->useHelpLocale('en');
        $this->assertInstanceOf(HelpAction::class, ContextHelpAction::make('czesciowy-artykul'));

        $this->useHelpLocale('pl');
        $action = ContextHelpAction::make('czesciowy-artykul');

        $this->assertNotInstanceOf(HelpAction::class, $action);
        $this->assertSame('help', $action->getName());
        $this->assertTrue($action->isHidden());
    }

    /**
     * Sets the panel language and reboots the Sushi model, which loads articles of one language per boot.
     */
    private function useHelpLocale(string $locale): void
    {
        app()->setLocale($locale);
        Model::clearBootedModels();
    }
}
