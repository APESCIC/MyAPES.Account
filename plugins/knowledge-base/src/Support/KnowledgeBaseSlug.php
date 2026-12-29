<?php

namespace Plugins\KnowledgeBase\Support;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

final class KnowledgeBaseSlug
{
    public static function unique(Builder $query, string $source, int $limit): string
    {
        $base = Str::limit(Str::slug($source), $limit, '') ?: 'item';
        $base = rtrim($base, '-');
        $slug = $base;
        $suffix = 2;

        while ((clone $query)->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$suffix++;
        }

        return $slug;
    }
}
