<?php

namespace App\Http\Controllers\Admin;

use App\Core\Embed\Contracts\EmbeddableForm;
use App\Core\Embed\EmbedPreviewToken;
use App\Core\Embed\Middleware\ApplyEmbedFrameAncestors;
use App\Core\Forms\FormRegistry;
use App\Http\Controllers\Controller;
use App\Services\Admin\FormHubSettingsService;
use App\Support\Theme\EmbedTheme;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Sample host page for the embed preview (#1008).
 * Nothing on this page is saved. The framed form is a separate preview URL.
 */
class AdminFormEmbedPreviewController extends Controller
{
    public function __construct(
        private readonly FormHubSettingsService $settings,
    ) {}

    public function show(Request $request, FormRegistry $registry, string $form): View
    {
        $definition = $registry->find($form);
        abort_if($definition === null || ! $definition->embeddable, 404);

        $embed = $this->settings->embedForm($form);
        abort_unless($embed instanceof Model && $embed instanceof EmbeddableForm, 404);

        $request->attributes->set(ApplyEmbedFrameAncestors::REQUEST_KEY, ["'self'"]);

        $skin = $embed->embedSkin();
        $requestedSkin = $request->query('theme_skin');
        if (is_string($requestedSkin) && EmbedTheme::hasSkin($requestedSkin)) {
            $skin = $requestedSkin;
        }

        $mode = $embed->embedMode();
        $requestedMode = $request->query('theme_mode', $request->query('theme'));
        if (is_string($requestedMode) && EmbedTheme::hasMode($requestedMode)) {
            $mode = $requestedMode;
        }

        $confirmation = $this->text($request, 'confirmation_text', $embed->confirmation_text, 2000);
        $consent = $this->text($request, 'consent_text', $embed->consent_text, 5000);

        $token = EmbedPreviewToken::mint($embed->getPublicKey());
        $iframeSrc = route('embed.forms.preview', ['publicKey' => $embed->getPublicKey()]).'?'.http_build_query([
            'preview_token' => $token,
            'theme_skin' => $skin,
            'theme_mode' => $mode,
            'theme' => $mode,
            'confirmation_text' => $confirmation,
            'consent_text' => $consent,
        ]);

        return view('admin.forms.embed-preview', [
            'form' => $definition,
            'embedForm' => $embed,
            'iframeSrc' => $iframeSrc,
            'themeSkin' => $skin,
            'themeMode' => $mode,
        ]);
    }

    private function text(Request $request, string $key, ?string $saved, int $max): ?string
    {
        $value = $request->query($key);
        if (! is_string($value) || trim($value) === '') {
            return $saved;
        }

        return mb_substr(trim($value), 0, $max);
    }
}
