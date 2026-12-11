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

    public function index()
    {
        return $this->respond($this->service->index());
    }

    public function create()
    {
        return $this->respond($this->service->create());
    }

    public function store(TicketRequest $request)
    {
        return $this->respond($this->service->store($request));
    }

    public function fetchCategory(Request $request)
    {
        return $this->respond($this->service->fetchCategory($request));
    }

    public function view($ticketSlug)
    {
        return $this->respond($this->service->view($ticketSlug));
    }

    public function destroy(Ticket $ticket)
    {
        return $this->respond($this->service->destroy($ticket));
    }

    public function changeStatus(Request $request)
    {
        return $this->respond($this->service->changeStatus($request));
    }

    public function reply(TicketReplyRequest $request, Ticket $ticket)
    {
        return $this->respond($this->service->reply($request, $ticket));
    }

    public function assign(Request $request)
    {
        return $this->respond($this->service->assign($request));
    }

    public function assignedTickets()
    {
        return $this->respond($this->service->assignedTickets());
    }

    public function deleteReply(Request $request, TicketReply $ticketReply)
    {
        return $this->respond($this->service->deleteReply($request, $ticketReply));
    }

    public function cancel(Request $request)
    {
        return $this->respond($this->service->cancel($request));
    }

    public function addMember(Request $request, Ticket $ticket)
    {
        return $this->respond($this->service->addMember($request, $ticket));
    }

    public function removeMembers(Request $request, Ticket $ticket)
    {
        return $this->respond($this->service->removeMembers($request, $ticket));
    }

    public function filter(Request $request)
    {
        return $this->respond($this->service->filter($request));
    }

    public function attachment(Ticket $ticket)
    {
        return $this->service->attachment($ticket);
    }

    public function replyAttachment(TicketReply $reply)
    {
        return $this->service->replyAttachment($reply);
    }
}
