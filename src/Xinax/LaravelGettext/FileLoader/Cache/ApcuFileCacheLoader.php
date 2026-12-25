<?php
/** @noinspection PhpComposerExtensionStubsInspection */

namespace Xinax\LaravelGettext\FileLoader\Cache;

use Symfony\Component\Translation\Exception\InvalidResourceException;
use Symfony\Component\Translation\Loader\FileLoader;

class ApcuFileCacheLoader extends FileLoader
{

    public function __construct(private readonly FileLoader $underlyingFileLoader)
    {
    }

    /**
     * @param string $resource
     *
     * @return array
     *
     * @throws InvalidResourceException if stream content has an invalid format
     */
    protected function loadResource(string $resource): array
    {
        if (!extension_loaded('apcu')) {
            return $this->underlyingFileLoader->loadResource($resource);
        }

        return $this->cachedMessages($resource);
    }

    /**
     * Calculate the checksum for the file
     *
     * @param $resource
     *
     * @return string
     */
    private function checksum(string $resource): string
    {
        return filemtime($resource) . '-' . filesize($resource);
    }

    /**
     * Return the cached messages
     *
     * The checksum and the messages share one entry: APCu may evict entries or fail to store them,
     * and concurrent processes may interleave their writes, so separate entries could diverge.
     *
     * @param string $resource
     *
     * @return array
     */
    private function cachedMessages(string $resource): array
    {
        $cacheKey = $resource . '-catalogue';
        $checksum = $this->checksum($resource);
        $cached = apcu_fetch($cacheKey);

        if (is_array($cached) && ($cached['checksum'] === $checksum)) {
            return $cached['messages'];
        }

        $messages = $this->underlyingFileLoader->loadResource($resource);

        apcu_store($cacheKey, ['checksum' => $checksum, 'messages' => $messages]);

        return $messages;
    }
}
