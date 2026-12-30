<?php

namespace Plugins\LiveChat\Support;

use App\Core\Accounts\User;
use Illuminate\Http\Request;

final class LiveChatVisitorIdentity
{
    public function signedInPublicUser(Request $request): ?User
    {
        $user = $request->user();
        if (! $user instanceof User || $user->isStaff()) {
            return null;
        }

        return $user;
    }

    /**
     * @return array{user_id: int|null, name: string|null, email: string|null}
     */
    public function resolve(Request $request, LiveChatSettings $settings, ?string $name, ?string $email): array
    {
        $signedIn = $this->signedInPublicUser($request);
        if ($signedIn !== null) {
            return [
                'user_id' => (int) $signedIn->id,
                'name' => $signedIn->name,
                'email' => $signedIn->email,
            ];
        }

        $current = $settings->current();

        return [
            'user_id' => null,
            'name' => $current->ask_name ? $name : ($name ?: null),
            'email' => $current->ask_email ? $email : ($email ?: null),
        ];
    }
}
