<?php

namespace Raschgroup\SeoSuite;

final class TransientCache
{
    private const REGISTRY_OPTION = 'rsosesu_transient_cache_keys';
    private const KEY_PREFIX = 'rsosesu_cache_';

    private int $defaultLifetime;

    public function __construct(int $defaultLifetime = 3600)
    {
        $this->defaultLifetime = max(1, $defaultLifetime);
    }

    public function get(string $key, callable $callback)
    {
        $transientKey = self::KEY_PREFIX . md5($key);
        $cached = get_transient($transientKey);
        if (is_array($cached) && array_key_exists('value', $cached)) {
            return $cached['value'];
        }

        $item = new CacheItem($this->defaultLifetime);
        $value = $callback($item);
        set_transient($transientKey, array('value' => $value), $item->lifetime());
        $this->registerKey($transientKey);
        return $value;
    }

    public function delete(string $key): bool
    {
        $transientKey = self::KEY_PREFIX . md5($key);
        $deleted = delete_transient($transientKey);
        $keys = $this->registeredKeys();
        unset($keys[$transientKey]);
        update_option(self::REGISTRY_OPTION, array_keys($keys), false);
        return $deleted;
    }

    public function clear(): bool
    {
        foreach (array_keys($this->registeredKeys()) as $transientKey) {
            delete_transient($transientKey);
        }
        delete_option(self::REGISTRY_OPTION);
        return true;
    }

    private function registerKey(string $transientKey): void
    {
        $keys = $this->registeredKeys();
        $keys[$transientKey] = true;
        update_option(self::REGISTRY_OPTION, array_keys($keys), false);
    }

    /** @return array<string, bool> */
    private function registeredKeys(): array
    {
        $stored = get_option(self::REGISTRY_OPTION, array());
        if (!is_array($stored)) {
            return array();
        }
        return array_fill_keys(array_filter($stored, 'is_string'), true);
    }
}
