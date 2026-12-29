<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\DailyCapacity;
use App\Models\InventoryItem;
use App\Models\Package;
use App\Models\PackageConsumableMapping;
use App\Models\PackageTier;
use App\Models\PaymentProof;
use App\Models\TransactionLedger;
use App\Models\User;
use App\Services\BookingService;
use Carbon\Carbon;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BookingFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        Mail::fake();
    }

    public function test_public_storefront_pages_render_cleanly(): void
    {
        $pkg = Package::firstOrFail();

        $this->get('/')->assertOk()->assertSee("Mardi");
        $this->get('/packages')->assertOk()->assertSee($pkg->name);
        $this->get("/packages/{$pkg->id}")->assertOk()->assertSee($pkg->name);
        $this->get('/gallery')->assertOk();
        $this->get('/about')->assertOk();
        $this->get('/contact')->assertOk();
        $this->get('/book')->assertOk();
        $this->get('/track')->assertOk();
        $this->get('/loyalty')->assertOk();
    }

    public function test_booking_lead_time_and_capacity_are_enforced_and_standard_booking_succeeds(): void
    {
        $tier = PackageTier::where('is_active', true)->firstOrFail();
        $tooSoon = Carbon::today()->addDay()->toDateString();
        $validDate = Carbon::today()->addDays(10)->toDateString();

        // 1. Lead time violation -> 422
        $this->postJson('/api/bookings', [
            'full_name' => 'Ana Reyes',
            'phone' => '09171234567',
            'email' => 'ana@example.com',
            'event_type' => 'Birthday',
            'event_date' => $tooSoon,
            'event_location' => 'Calamba, Laguna',
            'items' => [['item_type' => 'Package', 'package_tier_id' => $tier->id, 'quantity' => 1]],
        ])->assertStatus(422);

        // 2. Blocked date (max_events = 0) -> 409
        DailyCapacity::create(['calendar_date' => $validDate, 'max_events' => 0, 'note' => 'Holiday']);
        $this->postJson('/api/bookings', [
            'full_name' => 'Ana Reyes',
            'phone' => '09171234567',
            'email' => 'ana@example.com',
            'event_type' => 'Birthday',
            'event_date' => $validDate,
            'event_location' => 'Calamba, Laguna',
            'items' => [['item_type' => 'Package', 'package_tier_id' => $tier->id, 'quantity' => 1]],
        ])->assertStatus(409);

        // 3. Re-open date -> 201 Created
        DailyCapacity::where('calendar_date', $validDate)->update(['max_events' => 3]);
        $resp = $this->postJson('/api/bookings', [
            'full_name' => 'Ana Reyes',
            'phone' => '09171234567',
            'email' => 'ana@example.com',
            'event_type' => 'Birthday',
            'event_date' => $validDate,
            'event_location' => 'Calamba, Laguna',
            'items' => [['item_type' => 'Package', 'package_tier_id' => $tier->id, 'quantity' => 1]],
        ]);
        $resp->assertStatus(201)->assertJsonPath('success', true);

        $ref = $resp->json('data.reference_code');
        $this->assertNotEmpty($ref);

        // 4. Customer can track booking
        $this->get('/track?ref=' . urlencode($ref) . '&contact=09171234567')
            ->assertOk()
            ->assertSee($ref)
            ->assertSee('Ana Reyes');
    }

    public function test_receipt_upload_owner_verification_and_completion_deducts_inventory(): void
    {
        Storage::fake('receipts');

        $owner = User::firstOrFail();
        $tier = PackageTier::where('is_active', true)->firstOrFail();
        $inv = InventoryItem::firstOrFail();
        $inv->update(['current_stock' => 50]);

        PackageConsumableMapping::updateOrCreate(
            ['package_tier_id' => $tier->id, 'inventory_item_id' => $inv->id],
            ['required_quantity' => 4]
        );

        /** @var BookingService $svc */
        $svc = app(BookingService::class);
        $booking = $svc->createStandardBooking([
            'full_name' => 'Marco Cruz',
            'phone' => '09181234567',
            'email' => 'marco@example.com',
            'event_type' => 'Wedding',
            'event_date' => Carbon::today()->addDays(14)->toDateString(),
            'event_location' => 'Tagaytay',
            'items' => [['item_type' => 'Package', 'package_tier_id' => $tier->id, 'quantity' => 1]],
        ]);

        // Approve booking -> unlocks receipt upload
        $booking = $svc->transitionStatus($booking, 'approve', [], $owner->id);
        $this->assertSame('Awaiting Down Payment', $booking->status);

        // Customer uploads a real 1x1 valid PNG receipt (no GD dependency needed)
        $tinyPng = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
        $file = UploadedFile::fake()->createWithContent('gcash-receipt.png', $tinyPng);
        $proof = $svc->uploadPaymentProof($booking, $file, 'Down_Payment', 4000, 'GCASH-9988');
        Storage::disk('receipts')->assertExists($proof->file_path);

        // Owner verifies payment -> Confirmed + Money_In ledger entry
        $booking = $svc->transitionStatus($booking, 'verify_payment', [
            'proof_id' => $proof->id,
            'verified_amount' => 4000,
        ], $owner->id);

        $this->assertSame('Confirmed', $booking->status);
        $this->assertEquals(4000.0, (float) $booking->amount_paid_total);
        $this->assertTrue(
            TransactionLedger::where('booking_id', $booking->id)->where('transaction_type', 'Money_In')->exists()
        );

        // Owner marks Completed -> deducts 4 from inventory
        $booking = $svc->transitionStatus($booking, 'complete', [], $owner->id);
        $this->assertSame('Completed', $booking->status);
        $this->assertEquals(46.0, (float) $inv->fresh()->current_stock);
    }

    public function test_custom_quote_submission_creates_booking(): void
    {
        $validDate = Carbon::today()->addDays(12)->toDateString();

        $this->post('/contact/custom-quote', [
            'full_name' => 'Bianca Lim',
            'phone' => '09191112222',
            'email' => 'bianca@example.com',
            'event_type' => 'Corporate Event',
            'event_date' => $validDate,
            'event_location' => 'BGC, Taguig',
            'custom_package_label' => 'Luxe Graze',
            'custom_pax_label' => '150 pax',
            'special_requests' => 'Pork-free please',
        ])->assertRedirect(route('contact'));

        $this->assertDatabaseHas('bookings', [
            'booking_source' => 'Web_Custom_Quote',
            'custom_pax_label' => '150 pax',
            'status' => 'Pending Review',
        ]);
    }
}
