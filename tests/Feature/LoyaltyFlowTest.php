<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\LoyaltyCard;
use App\Models\PackageTier;
use App\Models\User;
use App\Services\BookingService;
use App\Services\LoyaltyService;
use Carbon\Carbon;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use RuntimeException;
use Tests\TestCase;

class LoyaltyFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        Mail::fake();
    }

    public function test_public_loyalty_enrollment_prompts_new_member_then_issues_card(): void
    {
        // Step 1: New phone without name -> needs_registration = true
        $this->postJson('/api/loyalty/enroll', [
            'phone' => '09179998888',
        ])->assertOk()->assertJsonPath('data.needs_registration', true);

        // Step 2: Submit with full name -> issues card
        $resp = $this->postJson('/api/loyalty/enroll', [
            'phone' => '09179998888',
            'full_name' => 'Trisha Reyes',
            'email' => 'trisha@example.com',
        ]);
        $resp->assertOk()
            ->assertJsonPath('data.needs_registration', false)
            ->assertJsonPath('data.is_new_card', true);

        $code = $resp->json('data.card.card_code');
        $this->assertStringStartsWith('MBB-LOY-', $code);

        // Step 3: Public lookup by card code
        $this->getJson('/api/loyalty/card?code=' . urlencode($code))
            ->assertOk()
            ->assertJsonPath('data.found', true)
            ->assertJsonPath('data.card.customer_name', 'Trisha Reyes');
    }

    public function test_stamping_rollover_duplicate_booking_guard_undo_and_redemption(): void
    {
        $owner = User::firstOrFail();
        /** @var LoyaltyService $loyalty */
        $loyalty = app(LoyaltyService::class);
        /** @var BookingService $bookings */
        $bookings = app(BookingService::class);

        $tier = PackageTier::where('is_active', true)->firstOrFail();
        $booking = $bookings->createStandardBooking([
            'full_name' => 'Paolo Mendoza',
            'phone' => '09175554444',
            'email' => 'paolo@example.com',
            'event_type' => 'Birthday',
            'event_date' => Carbon::today()->addDays(10)->toDateString(),
            'event_location' => 'Calamba',
            'items' => [['item_type' => 'Package', 'package_tier_id' => $tier->id, 'quantity' => 1]],
        ]);

        // Existing customer gets card automatically without registration prompt
        $enrolled = $loyalty->enrollOrGetCard('09175554444');
        $this->assertFalse($enrolled['needs_registration']);
        /** @var LoyaltyCard $card */
        $card = $enrolled['card'];

        // Stamp +2 linked to booking
        $res1 = $loyalty->stampCard($card->card_code, 2, $booking->id, 'Birthday setup', $owner->id);
        $this->assertSame(2, $res1['card']->current_stamps);
        $this->assertSame(0, $res1['rewards_unlocked']);

        // Duplicate booking stamp must fail
        try {
            $loyalty->stampCard($card->card_code, 1, $booking->id, 'Duplicate attempt', $owner->id);
            $this->fail('Expected duplicate booking stamp to throw RuntimeException.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('already been stamped', $e->getMessage());
        }

        // Stamp +4 more (total 6 -> rolls over 5 into 1 reward + 1 leftover stamp)
        $res2 = $loyalty->stampCard($card->card_code, 4, null, 'Walk-in boxes', $owner->id);
        $this->assertSame(1, $res2['rewards_unlocked']);
        $this->assertSame(1, $res2['card']->current_stamps);
        $this->assertSame(1, $res2['card']->rewards_available);
        $this->assertSame(6, $res2['card']->lifetime_stamps);

        // Undo -2 stamps rolls back across the unlocked reward (from 1 stamp + 1 reward -> 4 stamps + 0 rewards)
        $resUndo = $loyalty->adjustStamps($card->card_code, -2, 'Accidental double scan', $owner->id);
        $this->assertSame(4, $resUndo['card']->current_stamps);
        $this->assertSame(0, $resUndo['card']->rewards_available);
        $this->assertSame(4, $resUndo['card']->lifetime_stamps);

        // Stamp +1 to unlock reward again, then redeem it
        $loyalty->stampCard($card->card_code, 1, null, '5th stamp', $owner->id);
        $redeemed = $loyalty->redeemReward($card->card_code, 1, null, 'Claimed free mini box', $owner->id);
        $this->assertSame(0, $redeemed['card']->rewards_available);
        $this->assertSame(1, $redeemed['card']->rewards_redeemed);

        // Now deducting -1 must be blocked because the reward was already redeemed
        $this->expectException(RuntimeException::class);
        $loyalty->adjustStamps($card->card_code, -1, 'Invalid undo after redemption', $owner->id);
    }
}
