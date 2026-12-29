<?php

namespace App\Console\Commands;

use App\Mail\BrandedNotificationMail;
use App\Models\Booking;
use App\Models\SiteSetting;
use App\Services\InventoryService;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class RunDailyChecksCommand extends Command
{
    protected $signature = 'mardis:daily-check {--window=7 : Days ahead to check stock readiness}';

    protected $description = 'Run daily 3-7 day stock readiness alerts and 3-day unpaid down-payment reminders.';

    public function handle(InventoryService $inventoryService): int
    {
        $window = max(1, min(30, (int) $this->option('window')));
        $alerts = $inventoryService->runDailyReadinessAlerts(3, $window);
        $this->info("Stock shortage alerts created: {$alerts['shortage_alerts_created']}, low-stock alerts: {$alerts['low_stock_alerts_created']}");

        $targetDate = Carbon::today(config('app.timezone', 'Asia/Manila'))->addDays(3)->toDateString();
        $settings = SiteSetting::current();
        $dpPct = $settings->downPaymentPercent();
        $dpRate = (float) $settings->down_payment_rate;

        $dueBookings = Booking::with('customer')
            ->whereDate('event_date', $targetDate)
            ->where('status', 'Awaiting Down Payment')
            ->where('amount_paid_total', '<=', 0)
            ->whereNull('dp_reminder_sent_at')
            ->get();

        $remindersSent = 0;
        foreach ($dueBookings as $booking) {
            $email = $booking->customer?->email;
            if (! $email || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                continue;
            }
            $requiredDp = round(((float) $booking->total_price) * $dpRate, 2);

            try {
                Mail::to($email)->send(new BrandedNotificationMail(
                    subjectLine: "Action Needed: {$dpPct}% Down Payment Reminder ({$booking->reference_code})",
                    headline: 'Down Payment Reminder — Event in 3 Days',
                    greetingName: $booking->customer?->full_name ?: 'Valued Guest',
                    introText: "Your celebration on {$booking->event_date?->format('M j, Y')} is just 3 days away! Please upload your {$dpPct}% down payment receipt as soon as possible so we can finalize your grazing prep.",
                    summaryRows: [
                        ['label' => 'Reference Code', 'value' => $booking->reference_code],
                        ['label' => 'Event', 'value' => $booking->event_type],
                        ['label' => 'Event Date', 'value' => $booking->event_date?->format('M j, Y') ?? '—'],
                        ['label' => 'Total Price', 'value' => '₱' . number_format((float) $booking->total_price, 2)],
                        ['label' => "Required {$dpPct}% Down Payment", 'value' => '₱' . number_format($requiredDp, 2)],
                    ],
                    ctaLabel: 'Pay & Upload Receipt Now',
                    ctaUrl: route('track', ['ref' => $booking->reference_code, 'contact' => $email]),
                    footerNote: 'Unpaid bookings may be automatically released to other inquiries.'
                ));

                $booking->dp_reminder_sent_at = now();
                $booking->save();
                $remindersSent++;
            } catch (\Throwable $e) {
                Log::warning('Failed to send 3-day DP reminder', [
                    'booking' => $booking->reference_code,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        $this->info("3-day unpaid DP reminders sent: {$remindersSent}");

        return self::SUCCESS;
    }
}
