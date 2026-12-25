<?php

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Translation\Exception\InvalidResourceException;
use Symfony\Component\Translation\Loader\PoFileLoader;
use Xinax\LaravelGettext\FileLoader\MoFileLoader;

class MoFileLoaderTest extends TestCase
{
    private string $moFile;

    protected function setUp(): void
    {
        $this->moFile = tempnam(sys_get_temp_dir(), 'mo');
    }

    protected function tearDown(): void
    {
        unlink($this->moFile);
    }

    public function testMoFileHasSameMessagesAsPoFile(): void
    {
        $path = __DIR__ . '/../resources/lang/i18n/fr_FR/LC_MESSAGES/messages';

        $moMessages = (new MoFileLoader())->load("{$path}.mo", 'fr_FR')->all('messages');
        $poMessages = (new PoFileLoader())->load("{$path}.po", 'fr_FR')->all('messages');

        $this->assertCount(10, $moMessages);
        $this->assertEquals($poMessages, $moMessages);
    }

    /**
     * @param string $longFormat pack() format of an unsigned long: V - little endian, N - big endian
     */
    #[DataProvider('byteOrders')]
    public function testLoadsMessagesInBothByteOrders(string $longFormat): void
    {
        file_put_contents($this->moFile, $this->makeMoContent(
            [
                ''              => "Plural-Forms: nplurals=2;\n",
                'untranslated'  => '',
                "apple\0apples" => "pomme\0pommes",
                "menu\x04open"  => 'Ouvrir',
                'last'          => 'dernière',
            ],
            $longFormat
        ));

        $this->assertSame(
            [
                'apple'        => 'pomme',
                'apples'       => 'pomme|pommes',
                "menu\x04open" => 'Ouvrir',
                'last'         => 'dernière',
            ],
            (new MoFileLoader())->load($this->moFile, 'fr_FR')->all('messages')
        );
    }

    public static function byteOrders(): array
    {
        return [
            'little endian' => ['V'],
            'big endian'    => ['N'],
        ];
    }

    #[DataProvider('invalidContents')]
    public function testInvalidFileIsRejected(string $content): void
    {
        file_put_contents($this->moFile, $content);

        $this->expectException(InvalidResourceException::class);

        (new MoFileLoader())->load($this->moFile, 'fr_FR');
    }

    public static function invalidContents(): array
    {
        return [
            'shorter than header' => [pack('V', 0x950412de)],
            'wrong magic'         => [str_repeat('x', 100)],
        ];
    }

    private function makeMoContent(array $messages, string $longFormat): string
    {
        $count = count($messages);
        $offsetId = 28;
        $offsetTranslated = $offsetId + $count * 8;
        $offsetData = $offsetTranslated + $count * 8;

        $idTable = '';
        $translatedTable = '';
        $data = '';

        foreach ($messages as $id => $translated) {
            $idTable .= pack("{$longFormat}2", strlen($id), $offsetData + strlen($data));
            $data .= "{$id}\0";

            $translatedTable .= pack("{$longFormat}2", strlen($translated), $offsetData + strlen($data));
            $data .= "{$translated}\0";
        }

        $header = pack("{$longFormat}7", 0x950412de, 0, $count, $offsetId, $offsetTranslated, 0, $offsetData);

        return $header . $idTable . $translatedTable . $data;
    }
}
