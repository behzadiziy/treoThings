<?php

namespace App\Http\Controllers;

use App\Models\BoardActivity;
use App\Models\BoardInvitation;
use App\Notifications\BoardSharedNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BoardInvitationController extends Controller
{
    public function show(Request $request, string $token): View
    {
        $invitation = BoardInvitation::with(['board.user', 'inviter'])
            ->where('token', $token)
            ->firstOrFail();

        $user = $request->user();
        $board = $invitation->board;
        $alreadyMember = $board->owner_id === $user->id
            || $board->users()->where('user_id', $user->id)->exists();
        $emailMismatch = $invitation->email !== null
            && strcasecmp($invitation->email, $user->email) !== 0;

        return view('invitations.show', [
            'invitation' => $invitation,
            'board' => $board,
            'isActive' => $invitation->isActive(),
            'emailMismatch' => $emailMismatch,
            'alreadyMember' => $alreadyMember,
        ]);
    }

    public function accept(Request $request, string $token): RedirectResponse
    {
        $invitation = BoardInvitation::with(['board.user', 'inviter'])
            ->where('token', $token)
            ->firstOrFail();

        $user = $request->user();
        $board = $invitation->board;

        if ($invitation->email !== null && strcasecmp($invitation->email, $user->email) !== 0) {
            abort(403, 'This invitation was issued for a different email address.');
        }

        if (! $invitation->isActive()) {
            return redirect()->route('boards.invitations.show', $token)
                ->with('error', 'This invitation link has expired or already been used.');
        }

        if ($board->owner_id !== $user->id) {
            $alreadyAttached = $board->users()->where('user_id', $user->id)->exists();
            $board->users()->syncWithoutDetaching([
                $user->id => ['permission' => $invitation->permission],
            ]);

            if (! $alreadyAttached) {
                BoardActivity::record(
                    $board,
                    null,
                    $user,
                    'member_joined',
                    "{$user->name} joined the board via invite link ({$invitation->permission})",
                );

                if ($board->user !== null) {
                    $board->user->notify(new BoardSharedNotification(
                        $board,
                        $user,
                        $invitation->permission,
                        route('boards.show', $board),
                        true,
                    ));
                }
            }
        }

        if ($invitation->email !== null && $invitation->accepted_at === null) {
            $invitation->update(['accepted_at' => now()]);
        }

        return redirect()->route('boards.show', $board);
    }
}
