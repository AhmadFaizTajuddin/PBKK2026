<?php

namespace App\Controllers\Admin;

use App\Models\BookingModel;
use App\Models\CheckInModel;
use App\Models\EventCategoryModel;
use App\Models\EventModel;
use App\Models\EventOfficerModel;
use App\Models\TicketCategoryModel;
use App\Models\UserModel;
use App\Services\BookingService;
use CodeIgniter\HTTP\RedirectResponse;

class EventController extends AdminBaseController
{
    public function index(): string
    {
        $status = (string) $this->request->getGet('status');
        $model  = (new EventModel())->withDetails()->scopeFor($this->user);
        if (in_array($status, ['draft', 'pending', 'published', 'archived', 'cancelled'], true)) {
            $model->where('events.status', $status);
        }

        return $this->render('admin/events/index', [
            'title'  => 'Data Acara',
            'events' => $model->orderBy('events.event_date', 'DESC')->findAll(),
            'status' => $status,
        ]);
    }

    public function new(): string
    {
        return $this->form(['status' => 'draft', 'organizer_id' => $this->user['id']]);
    }

    public function create(): RedirectResponse
    {
        if (! $this->validate($this->rules(true))) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $model = new EventModel();
        $data  = $this->payload();
        $data['slug']   = $model->uniqueSlug($data['event_name']);
        $data['status'] = $this->allowedStatus((string) $this->request->getPost('status'));
        if ($poster = $this->storePoster()) {
            $data['poster'] = $poster;
        }
        $id = $model->insert($data);
        $this->audit('event.created', "Acara #{$id} {$data['event_name']} dibuat");

        return redirect()->to(site_url("admin/events/{$id}"))->with('success', 'Acara berhasil ditambahkan. Lanjutkan dengan menambah kategori tiket.');
    }

    public function show(int $id): string
    {
        $event   = $this->findEventOr404($id);
        $tickets = (new TicketCategoryModel())->where('event_id', $id)->orderBy('price')->findAll();
        foreach ($tickets as &$t) {
            $t['available'] = BookingService::available($t);
            $t['state']     = BookingService::saleState($t);
        }
        unset($t);

        $officers = db_connect()->table('event_officers eo')->select('eo.*, u.name, u.email')
            ->join('users u', 'u.id = eo.officer_id')->where('eo.event_id', $id)->get()->getResultArray();

        return $this->render('admin/events/show', [
            'title'       => $event['event_name'],
            'event'       => $event,
            'tickets'     => $tickets,
            'officers'    => $officers,
            'allOfficers' => (new UserModel())->byRole('officer'),
            'bookings'    => (new BookingModel())->where('event_id', $id)->where('status', 'paid')->countAllResults(),
            'revenue'     => (float) ((new BookingModel())->selectSum('total_amount')->where('event_id', $id)->where('status', 'paid')->first()['total_amount'] ?? 0),
            'checkins'    => (new CheckInModel())->where('event_id', $id)->where('status', 'success')->countAllResults(),
        ]);
    }

    public function edit(int $id): string
    {
        return $this->form($this->findEventOr404($id));
    }

    public function update(int $id): RedirectResponse
    {
        $event = $this->findEventOr404($id);
        if (! $this->validate($this->rules(false))) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $model = new EventModel();
        $data  = $this->payload();
        if ($data['event_name'] !== $event['event_name']) {
            $data['slug'] = $model->uniqueSlug($data['event_name'], $id);
        }
        $data['status'] = $this->allowedStatus((string) $this->request->getPost('status'), $event['status']);
        if ($poster = $this->storePoster()) {
            $data['poster'] = $poster;
            $this->deletePoster($event['poster']);
        }
        $model->update($id, $data);
        $this->audit('event.updated', "Acara #{$id} diperbarui");

        return redirect()->to(site_url("admin/events/{$id}"))->with('success', 'Acara diperbarui.');
    }

    /**
     * Hapus/arsipkan acara (FR-010). Acara yang sudah memiliki transaksi hanya diarsipkan.
     */
    public function delete(int $id): RedirectResponse
    {
        $event = $this->findEventOr404($id);
        $model = new EventModel();
        if ((new BookingModel())->where('event_id', $id)->countAllResults() > 0) {
            $model->update($id, ['status' => 'archived']);
            $this->audit('event.archived', "Acara #{$id} diarsipkan");

            return redirect()->to(site_url('admin/events'))->with('success', 'Acara memiliki transaksi sehingga diarsipkan (tidak dihapus).');
        }

        $model->delete($id);
        $this->audit('event.deleted', "Acara #{$id} {$event['event_name']} dihapus");

        return redirect()->to(site_url('admin/events'))->with('success', 'Acara dihapus.');
    }

    /** Ubah status publikasi (FR-015). */
    public function status(int $id): RedirectResponse
    {
        $event  = $this->findEventOr404($id);
        $status = $this->allowedStatus((string) $this->request->getPost('status'), $event['status']);
        if ($status === 'published' && (new TicketCategoryModel())->where('event_id', $id)->countAllResults() === 0) {
            return redirect()->back()->with('error', 'Tambahkan minimal satu kategori tiket sebelum publikasi.');
        }
        (new EventModel())->update($id, ['status' => $status]);
        $this->audit('event.status', "Acara #{$id} status {$event['status']} -> {$status}");

        $msg = $status === 'pending' ? 'Acara diajukan dan menunggu persetujuan admin.' : 'Status acara diubah menjadi ' . $status . '.';

        return redirect()->back()->with('success', $msg);
    }

    /**
     * Organizer tidak bisa langsung publish bila persetujuan admin diaktifkan.
     */
    private function allowedStatus(string $requested, string $current = 'draft'): string
    {
        $valid = ['draft', 'pending', 'published', 'archived', 'cancelled'];
        if (! in_array($requested, $valid, true)) {
            return $current;
        }
        if (! $this->isAdmin() && $requested === 'published' && config('Tiketin')->requireEventApproval && $current !== 'published') {
            return 'pending';
        }

        return $requested;
    }

    private function form(array $event): string
    {
        return $this->render('admin/events/form', [
            'title'      => isset($event['id']) ? 'Edit Acara' : 'Tambah Acara',
            'event'      => $event,
            'categories' => (new EventCategoryModel())->orderBy('category_name')->findAll(),
            'organizers' => $this->isAdmin() ? (new UserModel())->byRole('organizer') : [],
        ]);
    }

    private function rules(bool $creating): array
    {
        $rules = [
            'event_name'  => 'required|min_length[3]|max_length[200]',
            'category_id' => 'required|is_not_unique[event_categories.id]',
            'description' => 'permit_empty|max_length[20000]',
            'event_date'  => 'required|valid_date[Y-m-d]',
            'start_time'  => 'required|regex_match[/^\d{2}:\d{2}(:\d{2})?$/]',
            'end_time'    => 'permit_empty|regex_match[/^\d{2}:\d{2}(:\d{2})?$/]',
            'venue'       => 'required|max_length[150]',
            'address'     => 'required|max_length[255]',
            'city'        => 'permit_empty|max_length[100]',
            'poster'      => 'permit_empty|is_image[poster]|mime_in[poster,image/jpeg,image/png,image/webp]|max_size[poster,' . config('Tiketin')->posterMaxSizeKb . ']',
        ];
        if ($creating) {
            $rules['event_date'] .= '|after_today_or_today';
        }
        if ($this->isAdmin()) {
            $rules['organizer_id'] = 'required|is_not_unique[users.id]';
        }

        return $rules;
    }

    private function payload(): array
    {
        $data = $this->only(['event_name', 'category_id', 'description', 'event_date', 'start_time', 'end_time', 'venue', 'address', 'city']);
        $data['end_time']    = $data['end_time'] ?: null;
        $data['description'] = strip_tags((string) $data['description']);
        $data['organizer_id'] = $this->isAdmin() ? (int) $this->request->getPost('organizer_id') : (int) $this->user['id'];

        if ($data['organizer_id'] !== (int) $this->user['id']) {
            $org = (new UserModel())->findWithRole($data['organizer_id']);
            if (! $org || ! in_array($org['role_name'], ['organizer', 'admin'], true)) {
                $data['organizer_id'] = (int) $this->user['id'];
            }
        }

        return $data;
    }

    /** Upload poster: nama acak + validasi MIME, disimpan di luar direktori executable. */
    private function storePoster(): ?string
    {
        $file = $this->request->getFile('poster');
        if ($file === null || ! $file->isValid() || $file->hasMoved()) {
            return null;
        }
        $name = bin2hex(random_bytes(16)) . '.' . $file->guessExtension();
        $file->move(FCPATH . 'uploads/posters', $name);

        return $name;
    }

    private function deletePoster(?string $poster): void
    {
        if ($poster && preg_match('/^[a-f0-9]{32}\.(jpg|jpeg|png|webp)$/', $poster) && is_file(FCPATH . 'uploads/posters/' . $poster)) {
            @unlink(FCPATH . 'uploads/posters/' . $poster);
        }
    }
}
