<?php

namespace Tests\Support;

use App\Models\UserModel;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use Config\Tiketin;

/**
 * Basis test dengan database (MySQL, grup "tests") dan data fixture minimal.
 */
abstract class TiketinTestCase extends CIUnitTestCase
{
    use DatabaseTestTrait;

    protected $migrate     = true;
    protected $migrateOnce = false;
    protected $refresh     = true;
    protected $namespace   = 'App';

    protected array $users = [];
    protected int $eventId;
    protected int $otherEventId;
    protected array $tickets = [];

    protected function setUp(): void
    {
        parent::setUp();
        helper('tiketin');

        $config                       = config('Tiketin');
        $config->sandboxWebhookSecret = 'test-secret';
        $config->paymentGateway       = 'sandbox';
        $config->adminFee             = 5000;
        $config->paymentTimeoutMinutes = 15;
        $config->emailTickets         = false;

        $this->seedFixtures();
    }

    protected function seedFixtures(): void
    {
        $now = date('Y-m-d H:i:s');
        foreach (['admin', 'organizer', 'officer', 'customer'] as $role) {
            $this->db->table('roles')->insert(['role_name' => $role, 'created_at' => $now]);
        }
        $roles = array_column($this->db->table('roles')->get()->getResultArray(), 'id', 'role_name');

        $users = new UserModel();
        foreach ([
            'admin'      => 'admin',
            'organizer'  => 'organizer',
            'organizer2' => 'organizer',
            'officer'    => 'officer',
            'officer2'   => 'officer',
            'customer'   => 'customer',
            'customer2'  => 'customer',
        ] as $key => $role) {
            $id                = $users->insert(['role_id' => $roles[$role], 'name' => ucfirst($key) . ' Test', 'email' => "{$key}@test.local", 'password' => 'password123', 'status' => 'active']);
            $this->users[$key] = $users->findWithRole((int) $id);
        }

        $this->db->table('event_categories')->insert(['category_name' => 'Konser', 'slug' => 'konser', 'created_at' => $now]);
        $cat = (int) $this->db->insertID();

        $this->eventId      = $this->makeEvent($this->users['organizer']['id'], $cat, 'Konser Uji');
        $this->otherEventId = $this->makeEvent($this->users['organizer2']['id'], $cat, 'Seminar Uji');

        foreach ([['Early Bird', 100000, 5, 4], ['VIP', 250000, 10, 2]] as [$name, $price, $quota, $max]) {
            $this->db->table('ticket_categories')->insert([
                'event_id' => $this->eventId, 'ticket_name' => $name, 'price' => $price, 'quota' => $quota, 'max_per_order' => $max,
                'sale_start' => date('Y-m-d H:i:s', strtotime('-1 day')), 'sale_end' => date('Y-m-d H:i:s', strtotime('+10 days')),
                'status' => 'active', 'created_at' => $now,
            ]);
            $this->tickets[$name] = (int) $this->db->insertID();
        }
        $this->db->table('ticket_categories')->insert([
            'event_id' => $this->otherEventId, 'ticket_name' => 'Umum', 'price' => 50000, 'quota' => 100, 'max_per_order' => 5,
            'sale_start' => date('Y-m-d H:i:s', strtotime('-1 day')), 'sale_end' => date('Y-m-d H:i:s', strtotime('+10 days')),
            'status' => 'active', 'created_at' => $now,
        ]);
        $this->tickets['Umum'] = (int) $this->db->insertID();

        $this->db->table('event_officers')->insert(['event_id' => $this->eventId, 'officer_id' => $this->users['officer']['id'], 'assigned_at' => $now]);
    }

    protected function makeEvent(int $organizerId, int $categoryId, string $name): int
    {
        $this->db->table('events')->insert([
            'organizer_id' => $organizerId, 'category_id' => $categoryId, 'event_name' => $name, 'slug' => url_title($name, '-', true),
            'event_date' => date('Y-m-d', strtotime('+14 days')), 'start_time' => '19:00:00', 'venue' => 'Venue', 'address' => 'Alamat',
            'status' => 'published', 'created_at' => date('Y-m-d H:i:s'),
        ]);

        return (int) $this->db->insertID();
    }

    protected function ticketCategory(string $name): array
    {
        return $this->db->table('ticket_categories')->where('id', $this->tickets[$name])->get()->getRowArray();
    }

    protected function buyer(string $key = 'customer'): array
    {
        return ['name' => $this->users[$key]['name'], 'email' => $this->users[$key]['email'], 'phone' => '0812345678'];
    }

    protected function config(): Tiketin
    {
        return config('Tiketin');
    }
}
