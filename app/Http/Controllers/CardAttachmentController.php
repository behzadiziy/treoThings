<?php

namespace App\Http\Controllers;

use App\Models\CardAttachment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

class CardAttachmentController extends Controller
{
    public function show(Request $request, CardAttachment $attachment)
    {
        $board = $attachment->card->column->board;
        Gate::authorize('show', $board);

        if ($attachment->type === 'link' && filled($attachment->url)) {
            return redirect()->away($attachment->url);
        }

        if (blank($attachment->path) || ! Storage::disk('local')->exists($attachment->path)) {
            abort(404);
        }

        $safeInlineImage = in_array($attachment->mime_type, [
            'image/png',
            'image/jpeg',
            'image/gif',
            'image/webp',
        ], true);

        if ($safeInlineImage) {
            return Storage::disk('local')->response(
                $attachment->path,
                $attachment->name,
                ['X-Content-Type-Options' => 'nosniff'],
            );
        }

        return Storage::disk('local')->download(
            $attachment->path,
            $attachment->name,
            ['X-Content-Type-Options' => 'nosniff'],
        );
    }
}
