<?php

namespace App\Controllers;

use CodeIgniter\Controller;
use CodeIgniter\HTTP\CLIRequest;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;

/**
 * BaseController provides a convenient place for loading components
 * and performing functions that are needed by all your controllers.
 *
 * Extend this class in any new controllers:
 * ```
 *     class Home extends BaseController
 * ```
 *
 * For security, be sure to declare any new methods as protected or private.
 */
abstract class BaseController extends Controller
{
    /**
     * Be sure to declare properties for any property fetch you initialized.
     * The creation of dynamic property is deprecated in PHP 8.2.
     */

    protected ?array $user = null;

    /**
     * Render view dengan data user saat ini.
     */
    protected function render(string $view, array $data = []): string
    {
        $data['currentUser'] ??= current_user();

        return view($view, $data);
    }

    /**
     * Data hasil validasi untuk field tertentu (input sudah divalidasi di server, NFR-005).
     */
    protected function only(array $fields): array
    {
        $out = [];
        foreach ($fields as $f) {
            $v = $this->request->getPost($f);
            $out[$f] = is_string($v) ? trim($v) : $v;
        }

        return $out;
    }

    /** Label field untuk pesan validasi berbahasa Indonesia. */
    protected const FIELD_LABELS = [
        'name' => 'Nama', 'email' => 'Email', 'phone' => 'No. HP', 'password' => 'Password',
        'password_confirm' => 'Konfirmasi password', 'current_password' => 'Password saat ini',
        'event_name' => 'Nama acara', 'category_id' => 'Kategori', 'description' => 'Deskripsi',
        'event_date' => 'Tanggal acara', 'start_time' => 'Jam mulai', 'end_time' => 'Jam selesai',
        'venue' => 'Nama tempat', 'address' => 'Alamat', 'city' => 'Kota', 'poster' => 'Poster',
        'organizer_id' => 'Organizer', 'ticket_name' => 'Nama tiket', 'price' => 'Harga', 'quota' => 'Kuota',
        'max_per_order' => 'Maks. per transaksi', 'sale_start' => 'Mulai penjualan', 'sale_end' => 'Akhir penjualan',
        'status' => 'Status', 'customer_name' => 'Nama pemesan', 'customer_email' => 'Email pemesan',
        'customer_phone' => 'No. HP pemesan', 'qty' => 'Jumlah tiket', 'agree' => 'Persetujuan',
        'role_id' => 'Role', 'category_name' => 'Nama kategori', 'reason' => 'Alasan', 'event_id' => 'Acara',
    ];

    /**
     * @param array|string $rules
     */
    protected function validate($rules, array $messages = []): bool
    {
        if (is_array($rules)) {
            foreach ($rules as $field => $rule) {
                if (is_string($rule)) {
                    $rules[$field] = ['label' => static::FIELD_LABELS[$field] ?? ucfirst(str_replace('_', ' ', $field)), 'rules' => $rule];
                }
            }
        }

        return parent::validate($rules, $messages);
    }

    protected function audit(string $activity, ?string $description = null): void
    {
        (new \App\Models\ActivityLogModel())->log($activity, $description);
    }

    /**
     * @param CLIRequest|IncomingRequest $request
     *
     * @return void
     */
    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        // Load here all helpers you want to be available in your controllers that extend BaseController.
        // Caution: Do not put the this below the parent::initController() call below.
        $this->helpers = ['form', 'url', 'text', 'tiketin'];

        // Caution: Do not edit this line.
        parent::initController($request, $response, $logger);

        // Preload any models, libraries, etc, here.
        $this->user = current_user();
    }
}
