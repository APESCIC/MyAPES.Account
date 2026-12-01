<?php

namespace Plugins\Tickets\Embed;

use Plugins\Tickets\Models\TicketEmbedForm;

/**
 * Paste-ready embed code for website editors (#1006).
 */
final class EmbedSnippets
{
    public static function script(TicketEmbedForm $form): string
    {
        $loader = route('embed.forms.loader');
        $key = e($form->public_key);
        $theme = e(self::themeMode($form));

        return <<<HTML
<div data-myapes-form-embed data-public-key="{$key}" data-theme="{$theme}"></div>
<script src="{$loader}" async></script>
HTML;
    }

    public static function iframe(TicketEmbedForm $form): string
    {
        $src = e(route('embed.forms.show', ['publicKey' => $form->public_key]));
        $title = e(__('tickets::embed.title'));

        return <<<HTML
<iframe src="{$src}" title="{$title}" loading="lazy" style="width: 100%; min-height: 40rem; border: 0;"></iframe>
HTML;
    }

    private static function themeMode(TicketEmbedForm $form): string
    {
        if (! array_key_exists('theme_mode', $form->getAttributes())) {
            return 'match';
        }

        $mode = (string) $form->theme_mode;

        return $mode !== '' ? $mode : 'match';
    }
}
