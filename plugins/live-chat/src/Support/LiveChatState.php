<?php

namespace Plugins\LiveChat\Support;

use App\Core\Extensions\Plugins\PluginEnablement;
use Throwable;

final class LiveChatState
{
    public function __construct(private readonly PluginEnablement $enablement) {}

    public function enabled(): bool
    {
        try {
            return $this->enablement->isEnabled('apes-cic', 'live-chat');
        } catch (Throwable) {
            return false;
        }
    }
}
