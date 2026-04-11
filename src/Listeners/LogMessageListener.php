<?php

declare(strict_types=1);

namespace Hamidullo\AILogAnalyzer\Listeners;

use Hamidullo\AILogAnalyzer\AIManager;
use Illuminate\Log\Events\MessageLogged;

final class LogMessageListener
{
    public function __construct(
        private readonly AIManager $manager,
    ) {
    }

    public function handle(MessageLogged $event): void
    {
        $this->manager->handleMessageLogged($event);
    }
}
