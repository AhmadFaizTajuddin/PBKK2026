<?php

namespace App\Controllers\Admin;

use App\Services\TicketService;

class ETicketController extends AdminBaseController
{
    public function index(): string
    {
        $f     = ['status' => (string) $this->request->getGet('status'), 'event_id' => (int) $this->request->getGet('event_id')];
        $query = (new TicketService())->query();
        if (($ids = $this->eventIds()) !== null) {
            $query->whereIn('e_tickets.event_id', $ids ?: [0]);
        }
        if (in_array($f['status'], ['valid', 'used', 'cancelled'], true)) {
            $query->where('e_tickets.status', $f['status']);
        }
        if ($f['event_id']) {
            $query->where('e_tickets.event_id', $f['event_id']);
        }

        return $this->render('admin/etickets/index', [
            'title'   => 'Data E-Ticket',
            'tickets' => $query->orderBy('e_tickets.id', 'DESC')->limit(3000)->get()->getResultArray(),
            'events'  => $this->eventOptions(),
            'filters' => $f,
        ]);
    }
}
