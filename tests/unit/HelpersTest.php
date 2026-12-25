<?php

use Xinax\LaravelGettext\LaravelGettext;
use Xinax\LaravelGettext\Testing\BaseTestCase;
use Xinax\LaravelGettext\Translators\TranslatorInterface;

class HelpersTest extends BaseTestCase
{
    public function testEmptyTranslationFallsBackToMessageWithArguments(): void
    {
        $translator = $this->createStub(TranslatorInterface::class);
        $translator->method('translate')->willReturn('');
        $this->app->instance(LaravelGettext::class, new LaravelGettext($translator));

        $this->assertSame('Hello Ann', _i('Hello {name}', ['name' => 'Ann']));
        $this->assertSame('Total 5', _i('Total %s', 5));
        $this->assertSame('Sale 10%', _i('Sale 10%'));
    }

    public function testPluralWithoutArguments(): void
    {
        $this->assertSame('one', _n('one', 'many', 1));
        $this->assertSame('20% off', _n('10% off', '20% off', 2));
    }

    public function testPluralWithArguments(): void
    {
        $this->assertSame('2 items in box', _n('%d item in %s', '%d items in %s', 2, 2, 'box'));
        $this->assertSame('1 item in box', _n('%d item in %s', '%d items in %s', 1, [1, 'box']));
    }

    public function testInlinePluralWithoutArguments(): void
    {
        $this->assertSame('one', _s('one|many', 1));
        $this->assertSame('2 items', _s('%count% item|%count% items', 2));
    }

    public function testInlinePluralWithArguments(): void
    {
        $this->assertSame('two items', _s('%s item|%s items', 2, 'two'));
        $this->assertSame('a and b', _s('%s or %s|%s and %s', 2, 'a', 'b'));
        $this->assertSame('a and b', _s('%s or %s|%s and %s', 2, ['a', 'b']));
    }
}
