<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\Permission;
use App\Http\Controllers\Api\V1\Resources\TicketResource;
use App\Http\Controllers\Api\V1\Resources\TicketReplyResource;
use App\Http\Requests\Api\V1\StoreTicketReplyRequest;
use App\Http\Requests\Api\V1\StoreTicketRequest;
use App\Models\Ticket;
use App\Models\TicketReply;
use App\Support\TicketWorkflow;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Resources\Json\JsonResource;

class TicketApiController extends ApiController
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Ticket::class);

        $tickets = Ticket::query()
            ->visibleTo($request->user())
            ->with(['requester', 'agent', 'department', 'category'])
            ->latest('created_at')
            ->paginate($this->perPage($request));

        return TicketResource::collection($tickets);
    }

    public function store(StoreTicketRequest $request): JsonResponse
    {
        // The workflow owns creation: it stamps the requester from the token,
        // derives the department from the category and starts the SLA clocks.
        $ticket = TicketWorkflow::create($request->user(), $request->validated());

        $ticket->load(['requester', 'agent', 'department', 'category']);

        return (new TicketResource($ticket))->response()->setStatusCode(201);
    }

    public function show(Request $request, Ticket $ticket): JsonResource
    {
        $this->authorize('view', $ticket);

        $ticket->load(['requester', 'agent', 'department', 'category', 'latestReply']);

        return new TicketResource($ticket);
    }

    public function replies(Request $request, Ticket $ticket): AnonymousResourceCollection
    {
        $this->authorize('view', $ticket);

        $replies = TicketReply::query()
            ->where('ticket_id', $ticket->getKey())
            ->when(
                ! $request->user()->hasPermission(Permission::AddInternalNotes),
                fn ($query) => $query->public(),
            )
            ->with('author')
            ->latest('created_at')
            ->paginate($this->perPage($request));

        return TicketReplyResource::collection($replies);
    }

    public function storeReply(StoreTicketReplyRequest $request, Ticket $ticket): JsonResponse
    {
        $this->authorize('reply', $ticket);

        if ($request->boolean('is_internal')) {
            $this->authorize('addInternalNote', $ticket);
        }

        if ($ticket->isClosed()) {
            return response()->json([
                'message' => __('This ticket is closed. Reopen it before adding a reply.'),
            ], 422);
        }

        // The workflow downgrades the internal flag for requesters and updates
        // the status, SLA clocks and audit trail.
        $reply = TicketWorkflow::reply(
            $ticket,
            $request->user(),
            $request->string('body')->toString(),
            $request->boolean('is_internal'),
        );

        $reply->load('author');

        return (new TicketReplyResource($reply))->response()->setStatusCode(201);
    }
}
