<?php

namespace App\Controllers\Admin;

use App\Models\BookingItemModel;
use App\Models\TicketCategoryModel;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RedirectResponse;

/**
 * Kategori tiket: harga, kuota, periode, batas pembelian (FR-018 s.d. FR-025).
 */
class TicketController extends AdminBaseController
{
    public function create(int $eventId): RedirectResponse
    {
        $this->findEventOr404($eventId);
        if (! $this->validate($this->rules())) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors())->with('ticket_form', 'new');
        }

        $data             = $this->payload();
        $data['event_id'] = $eventId;
        $id               = (new TicketCategoryModel())->insert($data);
        $this->audit('ticket.created', "Kategori tiket #{$id} {$data['ticket_name']} untuk acara #{$eventId}");

        return redirect()->to(site_url("admin/events/{$eventId}"))->with('success', 'Kategori tiket ditambahkan.');
    }

    public function update(int $id): RedirectResponse
    {
        $ticket = $this->findTicket($id);
        if (! $this->validate($this->rules())) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors())->with('ticket_form', (string) $id);
        }

        $data = $this->payload();
        $used = (int) $ticket['reserved_qty'] + (int) $ticket['sold_qty'];
        if ((int) $data['quota'] < $used) {
            return redirect()->back()->withInput()->with('error', "Kuota tidak boleh lebih kecil dari tiket yang sudah dipesan/terjual ({$used}).");
        }

        // Kuota diubah secara kondisional agar aman terhadap pemesanan bersamaan.
        $db = db_connect();
        $db->table('ticket_categories')
            ->set(array_merge($data, ['updated_at' => date('Y-m-d H:i:s')]))
            ->where('id', $id)
            ->where('(reserved_qty + sold_qty) <=', (int) $data['quota'])
            ->update();
        if ($db->affectedRows() !== 1) {
            return redirect()->back()->withInput()->with('error', 'Kuota bertabrakan dengan pemesanan terbaru. Silakan coba lagi.');
        }
        $this->audit('ticket.updated', "Kategori tiket #{$id} diperbarui");

        return redirect()->to(site_url("admin/events/{$ticket['event_id']}"))->with('success', 'Kategori tiket diperbarui.');
    }

    public function delete(int $id): RedirectResponse
    {
        $ticket = $this->findTicket($id);
        $model  = new TicketCategoryModel();
        if ((new BookingItemModel())->where('ticket_category_id', $id)->countAllResults() > 0) {
            $model->update($id, ['status' => 'inactive']);
            $msg = 'Kategori sudah memiliki transaksi sehingga dinonaktifkan (tidak dihapus).';
        } else {
            $model->delete($id);
            $msg = 'Kategori tiket dihapus.';
        }
        $this->audit('ticket.deleted', "Kategori tiket #{$id}: {$msg}");

        return redirect()->to(site_url("admin/events/{$ticket['event_id']}"))->with('success', $msg);
    }

    private function findTicket(int $id): array
    {
        $ticket = (new TicketCategoryModel())->find($id);
        if ($ticket === null) {
            throw PageNotFoundException::forPageNotFound();
        }
        $this->findEventOr404((int) $ticket['event_id']);

        return $ticket;
    }

    private function rules(): array
    {
        return [
            'ticket_name'   => 'required|max_length[100]',
            'description'   => 'permit_empty|max_length[255]',
            'price'         => 'required|decimal|greater_than_equal_to[0]',
            'quota'         => 'required|is_natural_no_zero|less_than_equal_to[1000000]',
            'max_per_order' => 'required|is_natural_no_zero|less_than_equal_to[100]',
            'sale_start'    => 'required|valid_date',
            'sale_end'      => 'required|valid_date',
            'status'        => 'required|in_list[active,inactive]',
        ];
    }

    private function payload(): array
    {
        $data = $this->only(['ticket_name', 'description', 'price', 'quota', 'max_per_order', 'sale_start', 'sale_end', 'status']);
        $data['sale_start'] = date('Y-m-d H:i:s', strtotime($data['sale_start']));
        $data['sale_end']   = date('Y-m-d H:i:s', strtotime($data['sale_end']));
        if ($data['sale_end'] < $data['sale_start']) {
            [$data['sale_start'], $data['sale_end']] = [$data['sale_end'], $data['sale_start']];
        }

        return $data;
    }
}
