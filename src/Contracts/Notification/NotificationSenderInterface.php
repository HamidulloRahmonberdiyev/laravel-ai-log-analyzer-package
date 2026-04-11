<?php

declare(strict_types=1);

namespace Hamidullo\AILogAnalyzer\Contracts\Notification;

use Hamidullo\AILogAnalyzer\Config\PackageConfig;

interface NotificationSenderInterface
{
    public function send(string $body, PackageConfig $config): void;
}
