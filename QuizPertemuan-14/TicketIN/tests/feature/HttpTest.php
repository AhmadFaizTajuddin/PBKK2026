<?php

namespace Tests\Feature;

use CodeIgniter\Test\FeatureTestTrait;
use Tests\Support\TiketinTestCase;

/**
 * @internal
 */
final class HttpTest extends TiketinTestCase
{
    use FeatureTestTrait;

    protected function setUp(): void
    {
        parent::setUp();
        // CSRF diuji terpisah; matikan filter global untuk request test.
        $filters                    = config('Filters');
        $filters->globals['before'] = [];
    }

    private function as(string $key): self
    {
        return $this->withSession(['user_id' => (int) $this->users[$key]['id'], 'role' => $this->users[$key]['role_name']]);
    }

    public function testPublicPages(): void
    {
        $r = $this->get('/');
        $r->assertOK();
        $r->assertSee('Konser Uji');
        $r = $this->get('/events?q=konser');
        $r->assertOK();
        $r->assertSee('Konser Uji');
        $r = $this->get('/events/konser-uji');
        $r->assertOK();
        $r->assertSee('Early Bird');
    }

    public function testLoginWithValidCredentials(): void
    {
        $result = $this->post('/auth/login', ['email' => 'customer@test.local', 'password' => 'password123']);
        $result->assertRedirectTo(site_url('customer/dashboard'));
        $result->assertSessionHas('user_id', (int) $this->users['customer']['id']);
    }

    public function testLoginWithInvalidCredentials(): void
    {
        $result = $this->post('/auth/login', ['email' => 'customer@test.local', 'password' => 'salah']);
        $result->assertRedirect();
        $result->assertSessionMissing('user_id');
        $this->assertSame('Email atau password salah.', session('error'));
    }

    public function testInactiveUserCannotLogin(): void
    {
        $this->db->table('users')->where('id', $this->users['customer']['id'])->update(['status' => 'inactive']);
        $this->post('/auth/login', ['email' => 'customer@test.local', 'password' => 'password123'])->assertSessionMissing('user_id');
    }

    public function testRegisterCreatesCustomerWithHashedPassword(): void
    {
        $this->post('/auth/register', ['name' => 'Baru Daftar', 'email' => 'baru@test.local', 'phone' => '081234567', 'password' => 'rahasia123', 'password_confirm' => 'rahasia123'])
            ->assertRedirectTo(site_url('login'));

        $user = $this->db->table('users')->where('email', 'baru@test.local')->get()->getRowArray();
        $this->assertNotSame('rahasia123', $user['password']);
        $this->assertTrue(password_verify('rahasia123', $user['password']));
    }

    public function testGuestRedirectedToLogin(): void
    {
        $this->get('/customer/dashboard')->assertRedirectTo(site_url('login'));
        $this->get('/admin/dashboard')->assertRedirectTo(site_url('login'));
    }

    public function testRoleBasedAccessControl(): void
    {
        $this->as('customer')->get('/admin/dashboard')->assertStatus(403);
        $this->as('officer')->get('/admin/events')->assertStatus(403);
        $this->as('officer')->get('/admin/checkin')->assertOK();
        $this->as('organizer')->get('/admin/users')->assertStatus(403);
        $this->as('admin')->get('/admin/users')->assertOK();
        $this->as('admin')->get('/customer/dashboard')->assertStatus(403);
    }

    public function testOrganizerCannotAccessOtherOrganizersEvent(): void
    {
        $this->as('organizer')->get('/admin/events/' . $this->eventId)->assertOK();
        $this->expectException(\CodeIgniter\Exceptions\PageNotFoundException::class);
        $this->as('organizer')->get('/admin/events/' . $this->otherEventId);
    }

    public function testCustomerBookingFlow(): void
    {
        $result = $this->as('customer')->post('/customer/bookings', [
            'event_id' => $this->eventId, 'qty' => [$this->tickets['VIP'] => 2],
            'customer_name' => 'Customer Test', 'customer_email' => 'customer@test.local', 'customer_phone' => '0812345678', 'agree' => 1,
        ]);
        $booking = $this->db->table('bookings')->get()->getRowArray();
        $result->assertRedirectTo(site_url('customer/bookings/' . $booking['booking_code']));
        $r = $this->as('customer')->get('/customer/bookings/' . $booking['booking_code']);
        $r->assertOK();
        $r->assertSee('Rp505.000');

        $this->expectException(\CodeIgniter\Exceptions\PageNotFoundException::class);
        $this->as('customer2')->get('/customer/bookings/' . $booking['booking_code']);
    }

    public function testBannerManagementIsAdminOnly(): void
    {
        $this->as('admin')->get('/admin/banners')->assertOK();
        $this->as('organizer')->get('/admin/banners')->assertStatus(403);

        $this->db->table('banners')->insert(['title' => 'Banner Uji', 'image' => str_repeat('a', 32) . '.jpg', 'link_url' => '/events/konser-uji', 'is_active' => 1]);
        $r = $this->get('/');
        $r->assertOK();
        $r->assertSee('Banner Uji');
    }

    public function testTicketPdfCanOpenInlineForPrinting(): void
    {
        $booking = (new \App\Services\BookingService())->create($this->users['customer']['id'], $this->eventId, [$this->tickets['VIP'] => 1], $this->buyer());
        $payments = new \App\Services\PaymentService();
        $payments->markPaid((int) $payments->createPayment($booking, 'va')['id']);
        $code = $this->db->table('e_tickets')->get()->getRow('ticket_code');

        $r = $this->as('customer')->get("/customer/tickets/{$code}/pdf?print=1");
        $r->assertOK();
        $this->assertStringStartsWith('inline', $r->response()->getHeaderLine('Content-Disposition'));
    }

    public function testWebhookEndpointRejectsBadSignature(): void
    {
        $result = $this->withBody('{"reference":"x","status":"paid","amount":1}')->post('/webhooks/payment');
        $result->assertStatus(401);
    }

    public function testAdminReportExports(): void
    {
        $pdf = $this->as('admin')->get('/admin/reports?type=sales&format=pdf');
        $pdf->assertOK();
        $this->assertStringStartsWith('%PDF', $pdf->response()->getBody());

        $xlsx = $this->as('admin')->get('/admin/reports?type=revenue&format=xlsx');
        $xlsx->assertOK();
        $this->assertStringStartsWith('PK', $xlsx->response()->getBody());
    }
}
