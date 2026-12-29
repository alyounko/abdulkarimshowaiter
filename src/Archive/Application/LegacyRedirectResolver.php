<?php

declare(strict_types=1);

namespace Src\Archive\Application;

interface LegacyRedirectResolver
{
    public function resolveSlug(string $rawSlug, ?string $viewMode = null): ?string;

    public function resolvePdfReader(string $rawFile, ?string $viewMode = null): ?string;

    public function resolvePdfDownload(string $rawFile): ?string;

    public function resolveLegacyPath(string $path, ?string $viewMode = null): ?string;
}
