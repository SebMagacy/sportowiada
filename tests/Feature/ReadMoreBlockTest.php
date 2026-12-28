<?php

namespace Tests\Feature;

use App\Filament\RichContent\ReadMoreBlock;
use Filament\Forms\Components\RichEditor\RichContentRenderer;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ReadMoreBlockTest extends TestCase
{
    private const SEPARATOR = '<div data-type="customBlock" data-config="null" data-id="read_more"></div>';

    /**
     * @return array<string, array{string, int}>
     */
    public static function separatorCounts(): array
    {
        return [
            'no separator' => ['<p>Treść</p>', 0],
            'one separator' => ['<p>Wstęp</p>'.self::SEPARATOR.'<p>Reszta</p>', 1],
            'two separators' => ['<p>A</p>'.self::SEPARATOR.'<p>B</p>'.self::SEPARATOR, 2],
            'other custom block' => ['<div data-type="customBlock" data-config="null" data-id="other"></div>', 0],
        ];
    }

    #[DataProvider('separatorCounts')]
    public function test_counts_separators(string $content, int $expected): void
    {
        $this->assertSame($expected, ReadMoreBlock::countIn($content));
    }

    public function test_intro_is_content_before_first_separator(): void
    {
        $this->assertSame('<p>Wstęp</p>', ReadMoreBlock::introFrom('<p>Wstęp</p>'.self::SEPARATOR.'<p>Reszta</p>'));
        $this->assertNull(ReadMoreBlock::introFrom('<p>Treść</p>'));
    }

    public function test_separator_alone_is_empty_content(): void
    {
        $this->assertTrue(ReadMoreBlock::isEmpty(self::SEPARATOR));
        $this->assertTrue(ReadMoreBlock::isEmpty('<p></p>'));
        $this->assertFalse(ReadMoreBlock::isEmpty('<p>Treść</p>'.self::SEPARATOR));
    }

    public function test_separator_is_absent_from_rendered_article(): void
    {
        $html = RichContentRenderer::make('<p>Wstęp</p>'.self::SEPARATOR.'<p>Reszta</p>')
            ->customBlocks([ReadMoreBlock::class])
            ->toHtml();

        $this->assertSame('<p>Wstęp</p><p>Reszta</p>', $html);
    }
}
