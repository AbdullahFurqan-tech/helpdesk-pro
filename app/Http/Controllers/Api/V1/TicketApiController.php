<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Api\V1\Resources\CategoryResource;
use App\Http\Controllers\Api\V1\Resources\DepartmentResource;
use App\Http\Controllers\Api\V1\Resources\TicketResource;
use App\Http\Controllers\Api\V1\Resources\TicketReplyResource;
use App\Http\Requests\Api\V1\StoreTicketReplyRequest;
use App\Http\Requests\Api\V1\StoreTicketRequest;
use App\Models\Category;
use App\Models\Department;
use App\Models\Ticket;
use App\Models\TicketReply;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Http\Resources\Json\ResourceCollection;

class TicketApiController extends ApiController
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Ticket::class);

        $tickets = Ticket::query()
            ->visibleTo($request->user())
            ->with(['requester', 'agent', 'department', 'category'])
            ->latest('created_at')
            ->paginate($request->integer('per_page', 25));

        return TicketResource::collection($tickets);
    }

    public function store(StoreTicketRequest $request): JsonResource
    {
        $this->authorize('create', Ticket::class);

        $ticket = Ticket::create($request->validated());

        $ticket->load(['requester', 'agent', 'department', 'category']);

        return new TicketResource($ticket);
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
            ->when($request->user()->hasPermission(Permission::AddInternalNotes), fn ($q) => $q)
            ->when(! $request->user()->hasPermission(Permission::AddInternalNotes), fn ($q) => $q->public())
            ->with('author')
            ->latest('created_at')
            ->paginate($request->integer('per_page', 25));

        return TicketReplyResource::collection($replies);
    }

    public function storeReply(StoreTicketReplyRequest $request, Ticket $ticket): JsonResource
    {
        $this->authorize('view', $ticket);
        $this->authorize('reply', $ticket);

        if ($request->boolean('is_internal')) {
            $this->authorize('addInternalNote', $ticket);
        }

        if ($ticket->isClosed()) {
            return response()->json([
                'message' => __('This ticket is closed. Reopen it before adding a reply.'),
            ], 422);
        }

        $reply = TicketReply::create([
            'ticket_id' => $ticket->getKey(),
            'user_id' => $request->user()->id,
            'body' => $request->string('body')->toString(),
            'is_internal' => $request->boolean('is_internal'),
        ]);

        $reply->load('author');

        return new TicketReplyResource($reply);
    }
}
