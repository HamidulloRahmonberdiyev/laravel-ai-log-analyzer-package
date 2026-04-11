<?php

declare(strict_types=1);

namespace Hamidullo\AILogAnalyzer\Contracts\AI;

use Hamidullo\AILogAnalyzer\Config\PackageConfig;
use Hamidullo\AILogAnalyzer\Contracts\AIProvider;

interface AIProviderFactoryInterface
{
    public function create(PackageConfig $config): AIProvider;
}
