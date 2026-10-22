<?php

namespace Raschgroup\SeoSuite;

final class CacheItem
{
    private int $lifetime;

    public function __construct(int $defaultLifetime = 3600)
    {
        $this->lifetime = max(1, $defaultLifetime);
    }

    public function expiresAfter(?int $time): self
    {
        $this->lifetime = max(1, (int)$time);
        return $this;
    }

    public function lifetime(): int
    {
        return $this->lifetime;
    }
}
