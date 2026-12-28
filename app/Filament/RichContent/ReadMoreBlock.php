<?php

namespace App\Filament\RichContent;

use Filament\Forms\Components\RichEditor\RichContentCustomBlock;
use Filament\Forms\Components\RichEditor\RichContentRenderer;
use Filament\Support\Icons\Heroicon;

/**
 * "Read more" separator splitting article content into the introduction and the rest.
 */
class ReadMoreBlock extends RichContentCustomBlock
{
    public static function getId(): string
    {
        return 'read_more';
    }

    public static function getLabel(): string
    {
        return __('articles.read_more');
    }

    public static function getIcon(): Heroicon
    {
        return Heroicon::OutlinedScissors;
    }

    /**
     * The separator is invisible on the public site. The renderer calls this method
     * only for blocks registered with RichContentRenderer::customBlocks().
     *
     * @param  array<string, mixed>  $config
     * @param  array<string, mixed>  $data
     */
    public static function toHtml(array $config, array $data): string
    {
        return '';
    }

    /**
     * Number of separators anywhere in the content, also nested ones, which the article form rejects.
     */
    public static function countIn(string|array|null $content): int
    {
        return self::countInNodes(self::nodes($content));
    }

    /**
     * Content before the first top-level separator in editor format, or null without one.
     * The result must still be rendered with RichContentRenderer::toHtml() before display.
     */
    public static function introFrom(string|array|null $content): ?string
    {
        $nodes = self::nodes($content);

        foreach ($nodes as $index => $node) {
            if (self::isSeparator($node)) {
                return RichContentRenderer::make(['type' => 'doc', 'content' => array_slice($nodes, 0, $index)])->toUnsafeHtml();
            }
        }

        return null;
    }

    /**
     * True when the content has no text, separators ignored.
     */
    public static function isEmpty(string|array|null $content): bool
    {
        return trim(RichContentRenderer::make($content)->toText()) === '';
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private static function nodes(string|array|null $content): array
    {
        return RichContentRenderer::make($content)->toArray()['content'] ?? [];
    }

    /**
     * @param  array<int, array<string, mixed>>  $nodes
     */
    private static function countInNodes(array $nodes): int
    {
        $count = 0;

        foreach ($nodes as $node) {
            if (self::isSeparator($node)) {
                $count++;
            }

            $count += self::countInNodes($node['content'] ?? []);
        }

        return $count;
    }

    /**
     * @param  array<string, mixed>  $node
     */
    private static function isSeparator(array $node): bool
    {
        return ($node['type'] ?? null) === 'customBlock' && ($node['attrs']['id'] ?? null) === self::getId();
    }
}
