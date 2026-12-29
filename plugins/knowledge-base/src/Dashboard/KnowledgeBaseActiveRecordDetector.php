<?php

namespace Plugins\KnowledgeBase\Dashboard;

use App\Contracts\ModuleActiveRecordDetector;
use App\Modules\ModuleInstanceDefinition;

/**
 * Articles are content, not open work, so they never block switching the
 * plugin off. They are kept and return when it is switched back on.
 */
class KnowledgeBaseActiveRecordDetector implements ModuleActiveRecordDetector
{
    public function count(ModuleInstanceDefinition $instance): int
    {
        return 0;
    }
}
