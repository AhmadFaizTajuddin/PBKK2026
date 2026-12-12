<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\EventModel;
use CodeIgniter\Exceptions\PageNotFoundException;

/**
 * Basis portal manajemen. Organizer & officer hanya mengakses acara miliknya/ditugaskan.
 */
abstract class AdminBaseController extends BaseController
{
    /** @return list<int>|null null = admin (semua acara) */
    protected function eventIds(): ?array
    {
        return (new EventModel())->accessibleIds($this->user);
    }

    protected function isAdmin(): bool
    {
        return $this->user['role_name'] === 'admin';
    }

    /** Ambil event yang boleh dikelola user, atau 404. */
    protected function findEventOr404(int $id): array
    {
        $event = (new EventModel())->withDetails()->scopeFor($this->user)->where('events.id', $id)->first();
        if ($event === null) {
            throw PageNotFoundException::forPageNotFound('Acara tidak ditemukan.');
        }

        return $event;
    }

    /** Daftar acara untuk dropdown filter. */
    protected function eventOptions(): array
    {
        return (new EventModel())->select('events.id, events.event_name, events.event_date')->scopeFor($this->user)
            ->orderBy('events.event_date', 'DESC')->findAll();
    }

    protected function render(string $view, array $data = []): string
    {
        $data['layout'] = 'layouts/admin';

        return parent::render($view, $data);
    }
}
