<?php

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RequiresPhpExtension;
use PHPUnit\Framework\Attributes\RequiresSetting;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Translation\Loader\FileLoader;
use Xinax\LaravelGettext\Config\ConfigManager;
use Xinax\LaravelGettext\FileLoader\Cache\ApcuFileCacheLoader;
use Xinax\LaravelGettext\FileSystem;
use Xinax\LaravelGettext\Storages\MemoryStorage;
use Xinax\LaravelGettext\Testing\Adapter\TestAdapter;
use Xinax\LaravelGettext\Translators\Symfony;

#[RequiresPhpExtension('apcu')]
#[RequiresSetting('apc.enable_cli', '1')]
class ApcuFileCacheLoaderTest extends TestCase
{
    private string              $file;
    private FileLoader          $underlyingLoader;
    private ApcuFileCacheLoader $loader;

    protected function setUp(): void
    {
        apcu_clear_cache();

        $this->file = tempnam(sys_get_temp_dir(), 'apcu');
        $this->writeFile('first');

        $this->underlyingLoader = new class extends FileLoader {
            public int $loadsCount = 0;

            protected function loadResource(string $resource): array
            {
                $this->loadsCount++;

                return ['message' => file_get_contents($resource)];
            }
        };
        $this->loader = new ApcuFileCacheLoader($this->underlyingLoader);
    }

    protected function tearDown(): void
    {
        unlink($this->file);
    }

    public function testFileIsParsedOnce(): void
    {
        $this->assertSame('first', $this->loadMessage());
        $this->assertSame('first', $this->loadMessage());
        $this->assertSame(1, $this->underlyingLoader->loadsCount);
    }

    public function testChangedFileIsParsedAgain(): void
    {
        $this->loadMessage();
        $this->writeFile('second version');

        $this->assertSame('second version', $this->loadMessage());
        $this->assertSame('second version', $this->loadMessage());
        $this->assertSame(2, $this->underlyingLoader->loadsCount);
    }

    public function testMessagesSurviveLossOfAnyCacheEntry(): void
    {
        $this->loadMessage();
        $keys = array_column(apcu_cache_info()['cache_list'], 'info');
        $this->assertNotEmpty($keys);

        foreach ($keys as $key) {
            $this->loadMessage();
            apcu_delete($key);

            $this->assertSame('first', $this->loadMessage(), "Lost entry: {$key}");
        }
    }

    #[DataProvider('cacheSettings')]
    public function testCacheIsUsedOnlyWhenEnabledInConfig(array $settings, bool $isCached): void
    {
        $config = ConfigManager::create([
            ...include __DIR__ . '/../config/config_fr.php',
            ...$settings,
        ])->get();
        $translator = new Symfony(
            $config,
            new TestAdapter(),
            new FileSystem($config, __DIR__ . '/..', __DIR__ . '/../storage'),
            new MemoryStorage($config)
        );

        $translation = $translator->setLocale('fr_FR')->translate('Controller string');

        $this->assertSame('Chaine de caractère du controlleur', $translation);
        $this->assertSame($isCached, apcu_cache_info(true)['num_entries'] > 0);
    }

    public static function cacheSettings(): array
    {
        return [
            'not configured' => [[], false],
            'disabled'       => [['apcu-cache' => false], false],
            'enabled'        => [['apcu-cache' => true], true],
        ];
    }

    private function loadMessage(): string
    {
        return $this->loader->load($this->file, 'fr_FR')->get('message');
    }

    private function writeFile(string $content): void
    {
        file_put_contents($this->file, $content);
        clearstatcache();
    }
}
