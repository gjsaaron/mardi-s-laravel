<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\PackageTier;
use App\Models\User;
use App\Services\BookingService;
use Carbon\Carbon;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class OwnerAuthAndSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        Mail::fake();
    }

    public function test_guests_are_redirected_to_owner_login(): void
    {
        $this->get('/owner/dashboard')->assertRedirect('/owner/login');
        $this->get('/owner/bookings')->assertRedirect('/owner/login');
        $this->get('/owner/loyalty')->assertRedirect('/owner/login');
        $this->get('/owner/settings')->assertRedirect('/owner/login');
    }

    public function test_owner_can_sign_in_and_access_all_owner_pages(): void
    {
        $this->post('/owner/login', [
            'email' => 'admin@mardisbites.com',
            'password' => 'Admin@2026',
        ])->assertRedirect('/owner/dashboard');

        $this->assertAuthenticated();

        $this->get('/owner/dashboard')->assertOk();
        $this->get('/owner/bookings')->assertOk();
        $this->get('/owner/calendar')->assertOk();
        $this->get('/owner/inventory')->assertOk();
        $this->get('/owner/packages')->assertOk();
        $this->get('/owner/customers')->assertOk();
        $this->get('/owner/loyalty')->assertOk();
        $this->get('/owner/payments')->assertOk();
        $this->get('/owner/reports')->assertOk();
        $this->get('/owner/settings')->assertOk();
    }

    public function test_private_receipt_route_requires_owner_authentication(): void
    {
        Storage::fake('receipts');

        $owner = User::firstOrFail();
        $tier = PackageTier::where('is_active', true)->firstOrFail();
        /** @var BookingService $svc */
        $svc = app(BookingService::class);

        $booking = $svc->createStandardBooking([
            'full_name' => 'Secret Client',
            'phone' => '09172223333',
            'email' => 'secret@example.com',
            'event_type' => 'Wedding',
            'event_date' => Carbon::today()->addDays(15)->toDateString(),
            'event_location' => 'Laguna',
            'items' => [['item_type' => 'Package', 'package_tier_id' => $tier->id, 'quantity' => 1]],
        ]);
        $booking = $svc->transitionStatus($booking, 'approve', [], $owner->id);
        $tinyPng = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
        $proof = $svc->uploadPaymentProof($booking, UploadedFile::fake()->createWithContent('proof.png', $tinyPng), 'Down_Payment', 5000);

        // Guest must be redirected to login (never publicly exposed)
        $this->get("/owner/receipts/{$proof->id}")->assertRedirect('/owner/login');

        // Authenticated owner can stream the private receipt
        $this->actingAs($owner)
            ->get("/owner/receipts/{$proof->id}")
            ->assertOk();
    }

    public function test_login_rate_limiting_blocks_after_five_failures(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post('/owner/login', [
                'email' => 'admin@mardisbites.com',
                'password' => 'WrongPassword!',
            ])->assertSessionHasErrors('email');
        }

        $resp = $this->post('/owner/login', [
            'email' => 'admin@mardisbites.com',
            'password' => 'WrongPassword!',
        ]);
        $resp->assertSessionHasErrors('email');
        $this->assertStringContainsString('Too many login attempts', session('errors')->first('email'));
    }
}
