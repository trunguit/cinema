<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Cinema;
use App\Models\Movie;
use App\Models\Room;
use App\Models\Seat;
use App\Models\SeatType;
use App\Models\SepayTransaction;
use App\Models\Showtime;
use App\Models\User;
use Database\Seeders\LanguageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookingManagementTest extends TestCase
{
    use RefreshDatabase;

    private Showtime $showtime;

    private Room $room;

    private SeatType $seatType;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(LanguageSeeder::class);
        $this->travelTo('2027-01-04 10:00:00');

        $movie = Movie::query()->create(['duration' => 100, 'formats' => ['2D'], 'rating' => 'P', 'status' => 1]);
        $movie->descriptions()->create(['language_code' => 'vi', 'name' => 'Phim Hay', 'slug' => 'phim-hay']);
        $cinema = Cinema::query()->create(['status' => 1]);
        $cinema->descriptions()->create(['language_code' => 'vi', 'name' => 'Rạp Trung Tâm']);
        $room = $this->room = Room::query()->create(['cinema_id' => $cinema->id, 'formats' => ['2D'], 'status' => 1]);
        $this->seatType = SeatType::query()->create(['surcharge' => 0, 'status' => 1]);
        $room->descriptions()->create(['language_code' => 'vi', 'name' => 'Phòng 1']);

        $this->showtime = Showtime::query()->create([
            'movie_id' => $movie->id, 'room_id' => $room->id, 'format' => '2D',
            'starts_at' => '2027-01-05 20:00', 'ends_at' => '2027-01-05 22:00', 'price' => 90000, 'status' => Showtime::STATUS_PUBLISHED,
        ]);
    }

    public function test_only_staff_with_the_bookings_module_can_open_it(): void
    {
        $this->get(route('bookingsIndex'))->assertRedirect();

        $this->actingAs(User::factory()->create(['is_admin' => true, 'permissions' => ['movies']]))
            ->get(route('bookingsIndex'))->assertForbidden();

        $this->actingAs(User::factory()->create(['is_admin' => true, 'permissions' => ['bookings']]))
            ->get(route('bookingsIndex'))->assertOk();
    }

    public function test_staff_find_bookings_by_code_phone_status_and_show_date(): void
    {
        $paid = $this->makeBooking(Booking::STATUS_PAID, ['customer_name' => 'Trần Thị B', 'customer_phone' => '0909000111']);
        $pending = $this->makeBooking(Booking::STATUS_PENDING, ['customer_name' => 'Lê Văn C']);
        $this->actingAs(User::factory()->create(['is_admin' => true]));

        $this->get(route('bookingsIndex'))->assertOk()
            ->assertSeeText(strtoupper($paid->code))
            ->assertSeeText(strtoupper($pending->code))
            ->assertSeeText('Phim Hay')
            ->assertSeeText('Rạp Trung Tâm · Phòng 1')
            ->assertSeeText('Đã thanh toán')
            ->assertSeeText('Đang giữ ghế');

        $this->get(route('bookingsIndex', ['keyword' => '0909000111']))->assertSeeText('Trần Thị B')->assertDontSeeText('Lê Văn C');
        $this->get(route('bookingsIndex', ['keyword' => 'VE'.strtoupper($pending->code)]))->assertSeeText('Lê Văn C')->assertDontSeeText('Trần Thị B');
        $this->get(route('bookingsIndex', ['status' => Booking::STATUS_PAID]))->assertSeeText('Trần Thị B')->assertDontSeeText('Lê Văn C');
        $this->get(route('bookingsIndex', ['date' => '2027-01-05']))->assertSeeText('Trần Thị B');
        $this->get(route('bookingsIndex', ['date' => '2027-01-06']))->assertDontSeeText('Trần Thị B');
    }

    public function test_the_tickets_of_a_paid_booking_are_handed_over_once(): void
    {
        $paid = $this->makeBooking(Booking::STATUS_PAID);
        $pending = $this->makeBooking(Booking::STATUS_PENDING);
        $this->actingAs(User::factory()->create(['is_admin' => true]));

        $this->get(route('bookingsShow', $paid->id))->assertOk()
            ->assertSeeText('Ghế A1 · Thường')
            ->assertSeeText('90.000 đ')
            ->assertSeeText('Xác nhận nhận vé');

        $this->from(route('bookingsShow', $paid->id))->patch(route('bookingsCheckIn', $paid->id))
            ->assertRedirect(route('bookingsShow', $paid->id))
            ->assertSessionHas('status');
        $this->assertEquals(now(), $paid->refresh()->checked_in_at);

        $this->travel(1)->minutes();
        $this->patch(route('bookingsCheckIn', $paid->id))->assertSessionHasErrors(['booking' => 'Vé này đã được nhận trước đó.']);
        $this->assertEquals(now()->subMinute(), $paid->refresh()->checked_in_at);

        $this->patch(route('bookingsCheckIn', $pending->id))->assertSessionHasErrors(['booking' => 'Chỉ nhận vé cho đơn đã thanh toán.']);
        $this->assertNull($pending->refresh()->checked_in_at);
    }

    public function test_transfers_that_paid_nothing_are_listed_for_review(): void
    {
        $paid = $this->makeBooking(Booking::STATUS_PAID);
        $this->makeTransaction(701, 'VE'.strtoupper($paid->code), $paid->id, SepayTransaction::STATUS_PROCESSED);
        $this->makeTransaction(702, null, null, SepayTransaction::STATUS_UNMATCHED);
        $this->actingAs(User::factory()->create(['is_admin' => true]));

        $this->get(route('bookingsTransactions', ['status' => SepayTransaction::STATUS_UNMATCHED]))->assertOk()
            ->assertSeeText('702')
            ->assertSeeText('Không khớp vé')
            ->assertDontSeeText('VE'.strtoupper($paid->code));

        $this->get(route('bookingsShow', $paid->id))->assertSeeText('701')->assertSeeText('Đã thanh toán vé');
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function makeBooking(int $status, array $attributes = []): Booking
    {
        $booking = Booking::query()->create([
            'showtime_id' => $this->showtime->id,
            'status' => $status,
            'expires_at' => now()->addMinutes(5),
            'seat_total' => 90000,
            'product_total' => 0,
            'total' => 90000,
            'paid_at' => $status === Booking::STATUS_PAID ? now() : null,
            ...$attributes,
        ]);
        $seat = Seat::query()->create(['room_id' => $this->room->id, 'seat_type_id' => $this->seatType->id, 'row_label' => 'A', 'number' => $booking->id, 'status' => 1]);
        $booking->seats()->create(['showtime_id' => $this->showtime->id, 'seat_id' => $seat->id, 'seat_code' => 'A1', 'seat_type' => 'Thường', 'price' => 90000]);

        return $booking;
    }

    private function makeTransaction(int $id, ?string $code, ?int $bookingId, string $status): SepayTransaction
    {
        return SepayTransaction::query()->create([
            'sepay_id' => $id, 'transaction_date' => now(), 'code' => $code, 'transfer_type' => 'in', 'transfer_amount' => 90000,
            'booking_id' => $bookingId, 'status' => $status, 'success' => $status === SepayTransaction::STATUS_PROCESSED, 'payload' => ['id' => $id],
        ]);
    }
}
