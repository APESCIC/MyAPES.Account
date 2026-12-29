<?php

namespace Plugins\KnowledgeBase\Support;

use App\Core\Extensions\Plugins\PluginEnablement;
use Throwable;

final class KnowledgeBaseState
{
    public function __construct(private readonly PluginEnablement $enablement) {}

    public function enabled(): bool
    {
        try {
            return $this->enablement->isEnabled('apes-cic', 'knowledge-base');
        } catch (Throwable) {
            return false;
        }
    }
}
