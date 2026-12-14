<?php

namespace App\Http\Controllers\Api\Hr;

use App\Http\Controllers\Api\ApiController;
use App\Http\Requests\TicketReplyRequest;
use App\Http\Requests\TicketRequest;
use App\Models\Ticket;
use App\Models\TicketReply;
use App\Services\Hr\TicketService;
use Illuminate\Http\Request;

final class TicketController extends ApiController
{
    public function __construct(private readonly TicketService $service) {}

    /**
     * Groups visible tickets into active, closed, and cancelled lists.
     */
    public function index()
    {
        return $this->respond($this->service->index());
    }

    /**
     * Loads departments for a new internal support ticket.
     */
    public function create()
    {
        return $this->respond($this->service->create());
    }

    /**
     * Opens an internal support ticket in the selected department and category.
     */
    public function store(TicketRequest $request)
    {
        return $this->respond($this->service->store($request));
    }

    /**
     * Lists support ticket categories for the selected department.
     */
    public function fetchCategory(Request $request)
    {
        return $this->respond($this->service->fetchCategory($request));
    }

    /**
     * Loads the ticket conversation with replies, participants, and the current user's context.
     */
    public function view($ticketSlug)
    {
        return $this->respond($this->service->view($ticketSlug));
    }

    /**
     * Removes the selected internal support ticket.
     */
    public function destroy(Ticket $ticket)
    {
        return $this->respond($this->service->destroy($ticket));
    }

    /**
     * Updates the ticket status and records the associated ticket activity.
     */
    public function changeStatus(Request $request)
    {
        return $this->respond($this->service->changeStatus($request));
    }

    /**
     * Adds a reply to the selected ticket and handles any submitted attachment.
     */
    public function reply(TicketReplyRequest $request, Ticket $ticket)
    {
        return $this->respond($this->service->reply($request, $ticket));
    }

    /**
     * Updates the employee assigned to handle the ticket.
     */
    public function assign(Request $request)
    {
        return $this->respond($this->service->assign($request));
    }

    /**
     * Lists tickets assigned to the current user.
     */
    public function assignedTickets()
    {
        return $this->respond($this->service->assignedTickets());
    }

    /**
     * Removes the selected reply from the ticket conversation.
     */
    public function deleteReply(Request $request, TicketReply $ticketReply)
    {
        return $this->respond($this->service->deleteReply($request, $ticketReply));
    }

    /**
     * Cancels the selected ticket.
     */
    public function cancel(Request $request)
    {
        return $this->respond($this->service->cancel($request));
    }

    /**
     * Adds participants to the support ticket conversation.
     */
    public function addMember(Request $request, Ticket $ticket)
    {
        return $this->respond($this->service->addMember($request, $ticket));
    }

    /**
     * Removes the selected participants from the ticket.
     */
    public function removeMembers(Request $request, Ticket $ticket)
    {
        return $this->respond($this->service->removeMembers($request, $ticket));
    }

    /**
     * Filters the tickets available to the current user.
     */
    public function filter(Request $request)
    {
        return $this->respond($this->service->filter($request));
    }

    /**
     * Returns the attachment stored against the ticket.
     */
    public function attachment(Ticket $ticket)
    {
        return $this->service->attachment($ticket);
    }

    /**
     * Returns the attachment stored against a ticket reply.
     */
    public function replyAttachment(TicketReply $reply)
    {
        return $this->service->replyAttachment($reply);
    }
}
