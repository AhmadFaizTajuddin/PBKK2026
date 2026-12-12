<?php

namespace App\Controllers;

use App\Models\EventCategoryModel;
use App\Models\EventModel;
use App\Models\TicketCategoryModel;
use App\Services\BookingService;
use CodeIgniter\Exceptions\PageNotFoundException;

class EventController extends BaseController
{
    /** Daftar acara dengan pencarian dan filter (FR-016, FR-017). */
    public function index(): string
    {
        $q        = trim((string) $this->request->getGet('q'));
        $category = (string) $this->request->getGet('category');
        $city     = trim((string) $this->request->getGet('city'));
        $from     = (string) $this->request->getGet('from');
        $to       = (string) $this->request->getGet('to');
        $sort     = (string) $this->request->getGet('sort');

        $model = (new EventModel())->publicListing();
        if ($q !== '') {
            $model->groupStart()->like('events.event_name', $q)->orLike('events.venue', $q)->orLike('events.description', $q)->groupEnd();
        }
        if ($category !== '') {
            $model->where('event_categories.slug', $category);
        }
        if ($city !== '') {
            $model->groupStart()->like('events.city', $city)->orLike('events.address', $city)->groupEnd();
        }
        if ($from !== '' && strtotime($from)) {
            $model->where('events.event_date >=', date('Y-m-d', strtotime($from)));
        }
        if ($to !== '' && strtotime($to)) {
            $model->where('events.event_date <=', date('Y-m-d', strtotime($to)));
        }
        match ($sort) {
            'price_asc'  => $model->orderBy('min_price', 'ASC'),
            'price_desc' => $model->orderBy('min_price', 'DESC'),
            'newest'     => $model->orderBy('events.created_at', 'DESC'),
            default      => $model->orderBy('events.event_date', 'ASC'),
        };

        return $this->render('public/events', [
            'title'      => 'Jelajahi Acara',
            'events'     => $model->paginate(12),
            'pager'      => $model->pager,
            'categories' => (new EventCategoryModel())->orderBy('category_name')->findAll(),
            'filters'    => compact('q', 'category', 'city', 'from', 'to', 'sort'),
        ]);
    }

    /** Detail acara (FR-026). */
    public function show(string $slug): string
    {
        (new BookingService())->expireOverdue();

        $event = (new EventModel())->findPublishedBySlug($slug);
        if ($event === null) {
            throw PageNotFoundException::forPageNotFound('Acara tidak ditemukan.');
        }

        $tickets = (new TicketCategoryModel())->where('event_id', $event['id'])->where('status', 'active')->orderBy('price')->findAll();
        foreach ($tickets as &$t) {
            $t['available'] = BookingService::available($t);
            $t['state']     = BookingService::saleState($t);
        }
        unset($t);

        return $this->render('public/event_detail', [
            'title'   => $event['event_name'],
            'event'   => $event,
            'tickets' => $tickets,
            'isPast'  => $event['event_date'] < date('Y-m-d'),
        ]);
    }
}
