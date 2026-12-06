<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\SepayTransaction;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Bank transfers pushed by SePay (webhook with "Dùng để xác thực thanh toán" on).
 *
 * Each transfer is stored once by its SePay id, matched to a booking only by
 * the payment code SePay read from the memo, and pays the booking with a
 * conditional update, all in one transaction. The verdict (true = this
 * transfer paid a booking) is stored and repeated when SePay sends the same id
 * again, so a retry never pays twice nor flips the answer.
 *
 * Money that pays nothing (unknown code, other amount, hold over, already
 * paid) is kept as `unmatched` for a person to refund.
 */
class SepayWebhookService
{
    /** Time zone of `transactionDate` in the payload. */
    private const string BANK_TIMEZONE = 'Asia/Ho_Chi_Minh';

    public function __construct(private BookingService $bookings) {}

    /**
     * Whether the request carries the API key set for the webhook
     * (`Authorization: Apikey <key>`). No key configured refuses everything.
     */
    public function isAuthorized(?string $authorization): bool
    {
        $expected = (string) config('services.sepay.webhook_key');

        if ($expected === '' || ! str_starts_with((string) $authorization, 'Apikey ')) {
            return false;
        }

        return hash_equals($expected, substr((string) $authorization, strlen('Apikey ')));
    }

    /**
     * Store the transfer and pay its booking if it can.
     *
     * @param  array{id: int, gateway?: ?string, transactionDate?: ?string, accountNumber?: ?string, code?: ?string, content?: ?string, transferType?: ?string, transferAmount?: int|string|null, referenceCode?: ?string}  $payload
     * @return bool the verdict for SePay: true only when this transfer paid a booking
     */
    public function handle(array $payload): bool
    {
        return DB::transaction(function () use ($payload): bool {
            $stored = SepayTransaction::query()->insertOrIgnore([
                'sepay_id' => (int) $payload['id'],
                'gateway' => $this->text($payload, 'gateway'),
                'transaction_date' => $this->bookedAt($payload),
                'account_number' => $this->text($payload, 'accountNumber'),
                'code' => $this->text($payload, 'code'),
                'transfer_type' => $this->text($payload, 'transferType'),
                'transfer_amount' => max(0, (int) ($payload['transferAmount'] ?? 0)),
                'reference_code' => $this->text($payload, 'referenceCode'),
                'status' => SepayTransaction::STATUS_UNMATCHED,
                'success' => false,
                'payload' => json_encode($payload, JSON_UNESCAPED_UNICODE),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $transaction = SepayTransaction::query()->where('sepay_id', (int) $payload['id'])->lockForUpdate()->firstOrFail();

            if ($stored === 0) {
                return $transaction->success;
            }

            $booking = $this->bookingFor($transaction);
            $paid = $booking !== null
                && $transaction->transfer_type === 'in'
                && $this->bookings->payByTransfer($booking->id, $transaction->transfer_amount, $transaction->transaction_date ?? now());

            $transaction->update([
                'booking_id' => $booking?->id,
                'status' => $paid ? SepayTransaction::STATUS_PROCESSED : SepayTransaction::STATUS_UNMATCHED,
                'success' => $paid,
            ]);

            Log::info('SePay transfer', [
                'id' => $transaction->sepay_id,
                'booking' => $booking?->code,
                'amount' => $transaction->transfer_amount,
                'status' => $transaction->status,
                'account' => $this->masked($transaction->account_number),
            ]);

            return $paid;
        });
    }

    private function bookingFor(SepayTransaction $transaction): ?Booking
    {
        $code = $transaction->code ? Booking::codeFromPayment($transaction->code) : null;

        return $code ? Booking::query()->where('code', $code)->lockForUpdate()->first() : null;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function text(array $payload, string $key): ?string
    {
        $value = $payload[$key] ?? null;

        return is_scalar($value) && (string) $value !== '' ? (string) $value : null;
    }

    /**
     * When the bank booked the transfer, in the app time zone.
     *
     * @param  array<string, mixed>  $payload
     */
    private function bookedAt(array $payload): ?CarbonInterface
    {
        $date = $this->text($payload, 'transactionDate');

        if ($date === null) {
            return null;
        }

        try {
            return Carbon::createFromFormat('Y-m-d H:i:s', $date, self::BANK_TIMEZONE)->setTimezone(config('app.timezone'));
        } catch (\Throwable) {
            return null;
        }
    }

    private function masked(?string $accountNumber): ?string
    {
        return $accountNumber === null ? null : '****'.substr($accountNumber, -4);
    }
}
