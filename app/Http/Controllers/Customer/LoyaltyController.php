<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\LoyaltyCard;
use App\Models\LoyaltyProgramSetting;
use App\Services\LoyaltyService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use InvalidArgumentException;
use RuntimeException;

class LoyaltyController extends Controller
{
    public function __construct(private readonly LoyaltyService $loyaltyService) {}

    public function show(Request $request): View
    {
        return view('customer.loyalty', [
            'pageTitle' => 'Loyalty Stamp Card',
            'currentPage' => 'loyalty',
            'program' => LoyaltyProgramSetting::current(),
            'initialCode' => trim((string) $request->query('code', '')),
            'initialPhone' => trim((string) $request->query('phone', '')),
        ]);
    }

    public function publicCard(Request $request): JsonResponse
    {
        $identifier = trim((string) ($request->query('code') ?: $request->query('phone') ?: ''));
        if ($identifier === '') {
            return response()->json([
                'success' => true,
                'data' => [
                    'found' => false,
                    'program' => LoyaltyProgramSetting::current(),
                ],
            ]);
        }

        try {
            $card = $this->loyaltyService->findPublicCard($identifier);

            return response()->json([
                'success' => true,
                'data' => [
                    'found' => $card !== null,
                    'card' => $card ? $this->serializeCard($card) : null,
                    'program' => LoyaltyProgramSetting::current(),
                ],
            ]);
        } catch (InvalidArgumentException $e) {
            return response()->json(['success' => false, 'error' => $e->getMessage()], 422);
        }
    }

    public function enroll(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'phone' => ['required', 'string', 'max:40'],
            'full_name' => ['nullable', 'string', 'max:150'],
            'email' => ['nullable', 'email', 'max:150'],
        ]);

        try {
            $result = $this->loyaltyService->enrollOrGetCard(
                $validated['phone'],
                $validated['full_name'] ?? null,
                $validated['email'] ?? null
            );

            return response()->json([
                'success' => true,
                'data' => [
                    'needs_registration' => $result['needs_registration'],
                    'is_new_card' => $result['created_new'],
                    'card' => $result['card'] ? $this->serializeCard($result['card']) : null,
                    'program' => LoyaltyProgramSetting::current(),
                ],
            ]);
        } catch (InvalidArgumentException $e) {
            return response()->json(['success' => false, 'error' => $e->getMessage()], 422);
        } catch (RuntimeException $e) {
            return response()->json(['success' => false, 'error' => $e->getMessage()], 400);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeCard(LoyaltyCard $card): array
    {
        $program = LoyaltyProgramSetting::current();
        $required = max(1, (int) $program->stamps_required);

        return [
            'id' => $card->id,
            'card_code' => $card->card_code,
            'customer_name' => $card->customer?->full_name ?? 'Valued Guest',
            'phone_raw' => $card->customer?->phone_raw ?? '',
            'email' => $card->customer?->email ?? '',
            'stamps_count' => (int) $card->current_stamps,
            'stamps_required' => $required,
            'stamps_remaining' => max(0, $required - (int) $card->current_stamps),
            'lifetime_stamps' => (int) $card->lifetime_stamps,
            'rewards_available' => (int) $card->rewards_available,
            'rewards_redeemed' => (int) $card->rewards_redeemed,
            'last_stamped_at' => $card->last_stamped_at?->format('M j, Y g:i A'),
            'qr_payload' => 'MARDIS-LOYALTY:' . $card->card_code,
            'card_url' => route('loyalty', ['code' => $card->card_code]),
            'events' => $card->events->take(15)->map(fn ($ev) => [
                'id' => $ev->id,
                'event_type' => $ev->event_type,
                'stamps_delta' => (int) $ev->stamps_delta,
                'rewards_delta' => (int) $ev->rewards_delta,
                'notes' => $ev->note,
                'booking_ref' => $ev->booking?->reference_code,
                'created_at' => $ev->created_at?->format('M j, Y g:i A'),
            ])->values()->all(),
        ];
    }
}
