<?php

namespace App\Controllers\Admin;

use App\Models\EventOfficerModel;
use App\Models\UserModel;
use CodeIgniter\HTTP\RedirectResponse;

class EventOfficerController extends AdminBaseController
{
    public function create(int $eventId): RedirectResponse
    {
        $this->findEventOr404($eventId);
        $officer = (new UserModel())->findWithRole((int) $this->request->getPost('officer_id'));
        if ($officer === null || $officer['role_name'] !== 'officer') {
            return redirect()->back()->with('error', 'Petugas tidak valid.');
        }

        $model = new EventOfficerModel();
        if ($model->where('event_id', $eventId)->where('officer_id', $officer['id'])->countAllResults() === 0) {
            $model->insert(['event_id' => $eventId, 'officer_id' => $officer['id'], 'assigned_at' => date('Y-m-d H:i:s')]);
            $this->audit('event.officer_assigned', "Petugas {$officer['email']} ditugaskan ke acara #{$eventId}");
        }

        return redirect()->back()->with('success', 'Petugas ditugaskan.');
    }

    public function delete(int $eventId, int $officerId): RedirectResponse
    {
        $this->findEventOr404($eventId);
        (new EventOfficerModel())->where('event_id', $eventId)->where('officer_id', $officerId)->delete();
        $this->audit('event.officer_removed', "Petugas #{$officerId} dilepas dari acara #{$eventId}");

        return redirect()->back()->with('success', 'Penugasan petugas dihapus.');
    }
}
