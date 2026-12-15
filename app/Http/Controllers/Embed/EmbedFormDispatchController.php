<?php

namespace App\Http\Controllers\Embed;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Plugins\Recruitment\Http\Controllers\EmbedRecruitmentController;
use Plugins\Tickets\Http\Controllers\EmbedTicketController;

/**
 * One /embed/forms route for ticket (tef_) and volunteer (ref_) keys (#1102).
 *
 * Laravel keeps a single route per method and URI, so both prefixes share
 * these actions and the public key chooses the plugin controller.
 */
class EmbedFormDispatchController extends Controller
{
    public function show(Request $request, string $publicKey): mixed
    {
        return $this->forward('show', $request, $publicKey);
    }

    public function preview(Request $request, string $publicKey): mixed
    {
        return $this->forward('preview', $request, $publicKey);
    }

    public function previewStore(Request $request, string $publicKey): mixed
    {
        return $this->forward('previewStore', $request, $publicKey);
    }

    public function mintToken(Request $request, string $publicKey): mixed
    {
        return $this->forward('mintToken', $request, $publicKey);
    }

    public function store(Request $request, string $publicKey): mixed
    {
        return $this->forward('store', $request, $publicKey);
    }

    private function forward(string $method, Request $request, string $publicKey): mixed
    {
        $controller = str_starts_with($publicKey, 'ref_')
            ? EmbedRecruitmentController::class
            : EmbedTicketController::class;

        return app()->call([app($controller), $method], [
            'request' => $request,
            'publicKey' => $publicKey,
        ]);
    }
}
