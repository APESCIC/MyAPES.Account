<?php

namespace Plugins\KnowledgeBase\Support;

use Illuminate\Http\Request;

final class HelpCentreService
{
    public const QUERY_KEY = 'service';

    public function serviceFromRequest(Request $request): ?string
    {
        $service = trim((string) $request->query(self::QUERY_KEY, ''));

        if ($service === '') {
            return null;
        }

        return in_array($service, \Plugins\KnowledgeBase\Models\KnowledgeBaseArticle::SERVICES, true)
            ? $service
            : null;
    }

    public function appendService(?string $service, array $parameters = []): array
    {
        if ($service !== null && $service !== '') {
            $parameters[self::QUERY_KEY] = $service;
        }

        return $parameters;
    }
}