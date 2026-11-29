<?php

namespace Plugins\Tickets\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Plugins\Tickets\GuestOpenTicketService;
use Plugins\Tickets\Models\SupportTicket;
use Plugins\Tickets\TicketsArea;

/**
 * Confirm a draft guest open-a-ticket after the holder signs in (#968).
 */
class GuestOpenTicketConfirmController extends Controller
{
    public function __invoke(
        Request $request,
        SupportTicket $ticket,
        string $token,
        GuestOpenTicketService $guestOpen,
    ): RedirectResponse {
        $user = $request->user();
        abort_unless($user !== null, 403);

        $confirmed = $guestOpen->confirmDraft($ticket, $user, $token);
        $area = TicketsArea::forModule($confirmed->sub_core_key);

        return redirect()
            ->route($area->showRouteName(), $confirmed)
            ->with('status', __('tickets::public.confirm.success', [
                'reference' => '#'.$confirmed->id,
            ]));
    }
}
