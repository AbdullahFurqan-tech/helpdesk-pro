<?php

namespace App\Http\Controllers;

use App\Models\Ticket;
use App\Support\TicketAttachments;
use App\Support\TicketWorkflow;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class TicketReplyController extends Controller
{
    public function store(Request $request, Ticket $ticket): RedirectResponse
    {
        $user = $request->user();

        $this->authorize('reply', $ticket);

        if ($request->boolean('is_internal')) {
            $this->authorize('addInternalNote', $ticket);
        }

        if ($ticket->isClosed()) {
            return back()->with('error', __('This ticket is closed. Reopen it before adding a reply.'));
        }

        $validated = $request->validate(array_merge([
            'body' => ['required', 'string', 'max:5000'],
            'is_internal' => ['nullable', 'boolean'],
        ], TicketAttachments::rules()));

        // TicketWorkflow downgrades the flag for requesters, so the role can
        // never be escalated through a hand-crafted request.
        $internal = $request->boolean('is_internal');

        TicketWorkflow::reply(
            $ticket,
            $user,
            $validated['body'],
            $internal,
            $request->file('attachments') ?? [],
        );

        return back()->with('success', $internal ? __('Internal note added.') : __('Reply sent.'));
    }
}
