<?php

namespace App\Http\Controllers;

use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Models\TicketAttachment;
use App\Models\TicketReply;
use App\Models\TicketStatusHistory;
use App\Support\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

class TicketReplyController extends Controller
{
    public function store(Request $request, Ticket $ticket): RedirectResponse
    {
        $user = $request->user();

        $this->authorize('reply', $ticket);

        if ($request->boolean('is_internal')) {
            $this->authorize('addInternalNote', $ticket);
        }

        $canManage = $user->canManageTickets();

        if ($ticket->isClosed()) {
            return back()->with('error', __('This ticket is closed. Reopen it before adding a reply.'));
        }

        $validated = $request->validate([
            'body' => ['required', 'string', 'max:5000'],
            'is_internal' => ['nullable', 'boolean'],
            'attachments' => ['nullable', 'array', 'max:5'],
            'attachments.*' => [
                'file',
                'max:10240',
                'mimes:jpg,jpeg,png,gif,webp,pdf,txt,log,csv,doc,docx,xls,xlsx,zip',
            ],
        ]);

        $internal = $canManage && $request->boolean('is_internal');

        $reply = DB::transaction(function () use ($request, $ticket, $user, $validated, $internal, $canManage): TicketReply {
            $reply = TicketReply::query()->create([
                'ticket_id' => $ticket->id,
                'user_id' => $user->id,
                'body' => $validated['body'],
                'is_internal' => $internal,
            ]);

            foreach ($request->file('attachments') ?? [] as $file) {
                /** @var UploadedFile $file */
                TicketAttachment::query()->create([
                    'ticket_id' => $ticket->id,
                    'ticket_reply_id' => $reply->id,
                    'uploaded_by' => $user->id,
                    'file_name' => $file->getClientOriginalName(),
                    'file_path' => $file->store('attachments/'.$ticket->id, 'public'),
                    'mime_type' => $file->getClientMimeType(),
                    'file_size' => $file->getSize(),
                ]);
            }

            $changes = ['last_reply_at' => now()];

            if ($canManage && ! $internal && $ticket->first_response_at === null) {
                $changes['first_response_at'] = now();
            }

            $previous = $ticket->status;

            // A staff reply picks the ticket up; a requester reply restarts a pending ticket.
            if (($canManage && $previous === TicketStatus::Open) || (! $canManage && $previous === TicketStatus::Pending)) {
                $changes['status'] = TicketStatus::InProgress;

                TicketStatusHistory::query()->create([
                    'ticket_id' => $ticket->id,
                    'changed_by' => $user->id,
                    'from_status' => $previous,
                    'to_status' => TicketStatus::InProgress,
                    'note' => $canManage ? __('Reply from support.') : __('Requester replied.'),
                ]);
            }

            $ticket->forceFill($changes)->save();

            return $reply;
        });

        AuditLogger::record('ticket.replied', $ticket, $internal
            ? __(':name added an internal note to :ref.', ['name' => $user->name, 'ref' => $ticket->reference])
            : __(':name replied to :ref.', ['name' => $user->name, 'ref' => $ticket->reference]), [
                'reply_id' => $reply->id,
                'internal' => $internal,
            ]);

        return back()->with('success', $internal ? __('Internal note added.') : __('Reply sent.'));
    }
}
