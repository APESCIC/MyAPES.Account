<?php

namespace Plugins\LiveChat\Dashboard;

use App\Contracts\ModuleActiveRecordDetector;
use App\Modules\ModuleInstanceDefinition;

/**
 * Chat transcripts are kept when the plugin is switched off and return when it is switched on.
 */
class LiveChatActiveRecordDetector implements ModuleActiveRecordDetector
{
    public function count(ModuleInstanceDefinition $instance): int
    {
        return 0;
    }
}
