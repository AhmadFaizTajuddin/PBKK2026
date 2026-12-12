<?php

namespace App\Controllers\Admin;

use App\Services\CheckInService;
use App\Services\ReportService;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Validasi QR & check-in (FR-052 s.d. FR-060).
 */
class CheckInController extends AdminBaseController
{
    public function index(): string
    {
        $events = (new \App\Models\EventModel())->select('events.id, events.event_name, events.event_date')
            ->scopeFor($this->user)->whereIn('events.status', ['published', 'archived'])
            ->orderBy('events.event_date', 'ASC')->findAll();

        $selected = (int) $this->request->getGet('event_id');
        if (! $selected) {
            foreach ($events as $e) {
                if ($e['event_date'] >= date('Y-m-d')) {
                    $selected = (int) $e['id'];
                    break;
                }
            }
        }

        return $this->render('admin/checkin/index', [
            'title'    => 'Scan Tiket',
            'events'   => $events,
            'selected' => $selected,
            'recent'   => $this->historyQuery($selected ?: null)->limit(10)->get()->getResultArray(),
        ]);
    }

    /** POST (AJAX) – validasi token QR / kode tiket. */
    public function validateTicket(): ResponseInterface
    {
        $eventId = (int) $this->request->getPost('event_id') ?: null;
        $result  = (new CheckInService())->validate((string) $this->request->getPost('token'), $this->user, $eventId);

        return $this->response->setJSON($result + ['csrf' => csrf_hash()]);
    }

    public function history(): string
    {
        $eventId = (int) $this->request->getGet('event_id') ?: null;

        return $this->render('admin/checkin/history', [
            'title'    => 'Riwayat Check-in',
            'rows'     => $this->historyQuery($eventId)->limit(3000)->get()->getResultArray(),
            'events'   => $this->eventOptions(),
            'selected' => $eventId,
        ]);
    }

    /** Rekap kehadiran (FR-060). */
    public function attendance(): string
    {
        $eventId = (int) $this->request->getGet('event_id') ?: null;
        $report  = (new ReportService())->build('attendance', $this->eventIds(), ['event_id' => $eventId]);

        return $this->render('admin/checkin/attendance', [
            'title'    => 'Rekap Kehadiran',
            'report'   => $report,
            'events'   => $this->eventOptions(),
            'selected' => $eventId,
        ]);
    }

    private function historyQuery(?int $eventId)
    {
        $q = db_connect()->table('check_ins c')
            ->select('c.*, t.ticket_code, t.attendee_name, e.event_name, u.name AS officer_name, bi.ticket_name')
            ->join('e_tickets t', 't.id = c.e_ticket_id')
            ->join('booking_items bi', 'bi.id = t.booking_item_id')
            ->join('events e', 'e.id = c.event_id')
            ->join('users u', 'u.id = c.officer_id')
            ->orderBy('c.id', 'DESC');
        if (($ids = $this->eventIds()) !== null) {
            $q->whereIn('c.event_id', $ids ?: [0]);
        }
        if ($eventId) {
            $q->where('c.event_id', $eventId);
        }

        return $q;
    }
}
