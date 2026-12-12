<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */

// ---------------------------------------------------------------- Public
$routes->get('/', 'HomeController::index');
$routes->get('events', 'EventController::index');
$routes->get('events/(:segment)', 'EventController::show/$1');

// ---------------------------------------------------------------- Authentication
$routes->group('', ['filter' => 'guest'], static function ($routes) {
    $routes->get('login', 'AuthController::login');
    $routes->post('auth/login', 'AuthController::processLogin');
    $routes->get('register', 'AuthController::register');
    $routes->post('auth/register', 'AuthController::processRegister');
    $routes->get('forgot-password', 'AuthController::forgot');
    $routes->post('auth/forgot-password', 'AuthController::processForgot');
    $routes->get('reset-password/(:segment)', 'AuthController::reset/$1');
    $routes->post('auth/reset-password', 'AuthController::processReset');
});
$routes->post('logout', 'AuthController::logout');

// ---------------------------------------------------------------- Profil (semua role)
$routes->group('profile', ['filter' => 'auth'], static function ($routes) {
    $routes->get('/', 'ProfileController::index');
    $routes->post('/', 'ProfileController::update');
    $routes->post('password', 'ProfileController::password');
});

// ---------------------------------------------------------------- Customer
$routes->group('customer', ['filter' => 'role:customer', 'namespace' => 'App\Controllers\Customer'], static function ($routes) {
    $routes->get('dashboard', 'DashboardController::index');
    $routes->get('checkout/(:segment)', 'BookingController::checkout/$1');
    $routes->post('bookings', 'BookingController::store');
    $routes->get('bookings', 'BookingController::index');
    $routes->get('bookings/(:segment)', 'BookingController::show/$1');
    $routes->post('bookings/(:segment)/cancel', 'BookingController::cancel/$1');
    $routes->get('bookings/(:segment)/receipt', 'BookingController::receipt/$1');
    $routes->post('payments', 'PaymentController::store');
    $routes->get('tickets', 'ETicketController::index');
    $routes->get('tickets/(:segment)/pdf', 'ETicketController::pdf/$1');
    $routes->get('bookings/(:segment)/tickets.pdf', 'ETicketController::bookingPdf/$1');
});

// ---------------------------------------------------------------- Payment gateway
$routes->post('webhooks/payment', 'PaymentController::webhook');
$routes->get('payment/sandbox/(:segment)', 'PaymentController::sandbox/$1', ['filter' => 'auth']);
$routes->post('payment/sandbox/(:segment)', 'PaymentController::sandboxSimulate/$1', ['filter' => 'auth']);

// ---------------------------------------------------------------- Management portal
$routes->group('admin', ['namespace' => 'App\Controllers\Admin'], static function ($routes) {
    // Admin & Organizer
    $routes->group('', ['filter' => 'role:admin,organizer'], static function ($routes) {
        $routes->get('dashboard', 'DashboardController::index');

        $routes->get('events', 'EventController::index');
        $routes->get('events/new', 'EventController::new');
        $routes->post('events', 'EventController::create');
        $routes->get('events/(:num)', 'EventController::show/$1');
        $routes->get('events/(:num)/edit', 'EventController::edit/$1');
        $routes->put('events/(:num)', 'EventController::update/$1');
        $routes->delete('events/(:num)', 'EventController::delete/$1');
        $routes->post('events/(:num)/status', 'EventController::status/$1');

        $routes->post('events/(:num)/tickets', 'TicketController::create/$1');
        $routes->put('tickets/(:num)', 'TicketController::update/$1');
        $routes->delete('tickets/(:num)', 'TicketController::delete/$1');

        $routes->post('events/(:num)/officers', 'EventOfficerController::create/$1');
        $routes->delete('events/(:num)/officers/(:num)', 'EventOfficerController::delete/$1/$2');

        $routes->get('bookings', 'BookingController::index');
        $routes->get('bookings/(:segment)', 'BookingController::show/$1');
        $routes->post('bookings/(:segment)/refund', 'BookingController::refund/$1');
        $routes->post('bookings/(:segment)/cancel', 'BookingController::cancel/$1');

        $routes->get('payments', 'PaymentController::index');
        $routes->post('payments/(:num)/verify', 'PaymentController::verify/$1');

        $routes->get('e-tickets', 'ETicketController::index');
        $routes->get('reports', 'ReportController::index');
        $routes->get('attendance', 'CheckInController::attendance');
    });

    // Admin saja
    $routes->group('', ['filter' => 'role:admin'], static function ($routes) {
        $routes->get('users', 'UserController::index');
        $routes->get('users/new', 'UserController::new');
        $routes->post('users', 'UserController::create');
        $routes->get('users/(:num)/edit', 'UserController::edit/$1');
        $routes->put('users/(:num)', 'UserController::update/$1');
        $routes->post('users/(:num)/toggle', 'UserController::toggle/$1');
        $routes->delete('users/(:num)', 'UserController::delete/$1');

        $routes->get('event-categories', 'EventCategoryController::index');
        $routes->post('event-categories', 'EventCategoryController::create');
        $routes->put('event-categories/(:num)', 'EventCategoryController::update/$1');
        $routes->delete('event-categories/(:num)', 'EventCategoryController::delete/$1');

        $routes->get('banners', 'BannerController::index');
        $routes->post('banners', 'BannerController::create');
        $routes->put('banners/(:num)', 'BannerController::update/$1');
        $routes->post('banners/(:num)/toggle', 'BannerController::toggle/$1');
        $routes->delete('banners/(:num)', 'BannerController::delete/$1');

        $routes->get('activity-logs', 'SettingsController::logs');
        $routes->get('payment-logs', 'SettingsController::paymentLogs');
        $routes->get('settings', 'SettingsController::index');
    });

    // Check-in: admin, organizer, officer
    $routes->group('', ['filter' => 'role:admin,organizer,officer'], static function ($routes) {
        $routes->get('checkin', 'CheckInController::index');
        $routes->post('checkin/validate', 'CheckInController::validateTicket');
        $routes->get('checkin/history', 'CheckInController::history');
    });
});
