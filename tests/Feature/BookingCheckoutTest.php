<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\BookingSeat;
use App\Models\Cinema;
use App\Models\Movie;
use App\Models\Product;
use App\Models\Room;
use App\Models\Seat;
use App\Models\SeatType;
use App\Models\SepayTransaction;
use App\Models\Showtime;
use Database\Seeders\LanguageSeeder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class BookingCheckoutTest extends TestCase
{
    use RefreshDatabase;

    private const array CONTACT = ['customer_name' => 'Nguyễn Văn A', 'customer_email' => 'a@example.com', 'customer_phone' => '0901234567'];

    private Showtime $showtime;

    /** @var array<string, Seat> */
    private array $seats = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(LanguageSeeder::class);
        $this->travelTo('2027-01-04 10:00:00');
        config(['services.sepay.webhook_key' => 'khoa-test']);

        $movie = Movie::query()->create(['duration' => 100, 'formats' => ['2D'], 'rating' => 'T18', 'status' => 1]);
        $movie->descriptions()->create(['language_code' => 'vi', 'name' => 'Mẹ Mìn', 'slug' => 'me-min']);
        $cinema = Cinema::query()->create(['status' => 1]);
        $cinema->descriptions()->create(['language_code' => 'vi', 'name' => 'Rạp Hùng Vương']);
        $room = Room::query()->create(['cinema_id' => $cinema->id, 'formats' => ['2D'], 'status' => 1]);
        $room->descriptions()->create(['language_code' => 'vi', 'name' => 'Cinema 5']);

        foreach (['A' => ['Thường', 0], 'L' => ['VIP', 15000]] as $row => [$name, $surcharge]) {
            $type = SeatType::query()->create(['surcharge' => $surcharge, 'status' => 1]);
            $type->descriptions()->create(['language_code' => 'vi', 'name' => $name]);
            foreach ([12, 13] as $number) {
                $this->seats[$row.$number] = Seat::query()->create(['room_id' => $room->id, 'seat_type_id' => $type->id, 'row_label' => $row, 'number' => $number, 'status' => 1]);
            }
        }

        $this->showtime = Showtime::query()->create([
            'movie_id' => $movie->id, 'room_id' => $room->id, 'format' => '2D',
            'starts_at' => '2027-01-04 22:40', 'ends_at' => '2027-01-05 00:40', 'price' => 95500, 'status' => Showtime::STATUS_PUBLISHED,
        ]);
    }

    public function test_choosing_seats_holds_them_for_five_minutes_and_opens_the_checkout(): void
    {
        $this->makeProduct('Bắp Nước Combo', 135000);
        $this->makeProduct('Combo Ẩn', 99000, status: 0);

        $booking = $this->holdSeats(['L13', 'L12']);

        $this->assertSame(Booking::STATUS_PENDING, $booking->status);
        $this->assertEquals(now()->addMinutes(5), $booking->expires_at);
        $this->assertSame(2 * 110500, $booking->seat_total);
        $this->assertSame(['L12', 'L13'], $booking->seats()->orderBy('seat_code')->pluck('seat_code')->all());

        $this->get(route('booking.checkout', $booking->code))->assertRedirect(route('booking.products', $booking->code));

        $this->get(route('booking.products', $booking->code))->assertOk()
            ->assertSee('data-seconds-left="300"', false)
            ->assertSeeText('Rạp Hùng Vương | Cinema 5 | 2D')
            ->assertSeeText('04/01/2027 22:40 ~ 00:20')
            ->assertSeeText('Bắp Nước Combo')
            ->assertSee('data-price="135000"', false)
            ->assertDontSeeText('Combo Ẩn')
            ->assertSeeText('VIP: L12, L13')
            ->assertSeeText('221.000đ');
    }

    public function test_a_held_seat_is_taken_for_everyone_else(): void
    {
        $this->holdSeats(['L12']);

        $this->flushSession();
        $this->get($this->showtime->bookingUrl())->assertOk()
            ->assertSee('seat-sold', false)
            ->assertDontSee('data-seat-code="L12"', false)
            ->assertSee('data-seat-code="L13"', false);

        $this->post(route('booking.hold', $this->showtime->code), ['seat_ids' => [$this->seats['L13']->id, $this->seats['L12']->id]])
            ->assertRedirect($this->showtime->bookingUrl())
            ->assertSessionHasErrors(['seats' => 'Ghế L12 vừa có người khác chọn, vui lòng chọn ghế khác.']);

        $this->assertSame(1, Booking::query()->count());
        $this->assertSame(0, BookingSeat::query()->where('seat_id', $this->seats['L13']->id)->count());
    }

    public function test_the_database_refuses_one_seat_in_two_bookings(): void
    {
        $first = $this->holdSeats(['A12']);
        $second = Booking::query()->create(['showtime_id' => $this->showtime->id, 'expires_at' => now()->addMinutes(5)]);

        $this->expectException(UniqueConstraintViolationException::class);
        $second->seats()->create(['showtime_id' => $this->showtime->id, 'seat_id' => $this->seats['A12']->id, 'seat_code' => 'A12', 'seat_type' => 'Thường', 'price' => 1]);

        $this->assertNotSame($first->id, $second->id);
    }

    public function test_seats_are_given_back_when_the_hold_time_is_over(): void
    {
        $booking = $this->holdSeats(['A12']);

        $this->travel(5)->minutes();

        $this->get(route('booking.products', $booking->code))
            ->assertRedirect($this->showtime->bookingUrl())
            ->assertSessionHasErrors(['seats' => 'Đã hết thời gian giữ ghế, ghế đã được trả lại. Vui lòng chọn lại.']);
        $this->assertSame(Booking::STATUS_CANCELLED, $booking->refresh()->status);
        $this->assertSame(0, $booking->seats()->count());
        $this->get(route('booking.checkout', $booking->code))->assertRedirect($this->showtime->bookingUrl());

        $this->flushSession();
        $this->get($this->showtime->bookingUrl())->assertSee('data-seat-code="A12"', false);
    }

    public function test_someone_else_can_take_a_seat_whose_hold_expired(): void
    {
        $late = $this->holdSeats(['A12']);
        $this->travel(301)->seconds();

        $this->flushSession();
        $other = $this->holdSeats(['A12']);

        $this->assertSame(Booking::STATUS_CANCELLED, $late->refresh()->status);
        $this->assertSame(['A12'], $other->seats->pluck('seat_code')->all());
    }

    public function test_the_scheduler_command_frees_expired_holds(): void
    {
        $booking = $this->holdSeats(['A12', 'A13']);
        $this->travel(6)->minutes();

        $this->artisan('bookings:release-expired')->expectsOutput('Đã hủy 1 đơn hết thời gian giữ ghế.')->assertSuccessful();

        $this->assertSame(Booking::STATUS_CANCELLED, $booking->refresh()->status);
        $this->assertSame(0, BookingSeat::query()->count());
    }

    public function test_unpaid_bookings_are_deleted_half_an_hour_after_they_are_cancelled(): void
    {
        $combo = $this->makeProduct('Bắp Nước Combo', 135000);
        $unpaid = $this->holdSeats(['A12']);
        $this->post(route('booking.products.save', $unpaid->code), ['products' => [$combo->id => 1]]);
        $paid = $this->bookingAtPayment(['L12']);
        $this->sepayTransfer($paid, 110500)->assertExactJson(['success' => true]);

        $this->travel(6)->minutes();
        $this->artisan('bookings:release-expired')->expectsOutput('Đã xóa 0 đơn chưa thanh toán bị hủy quá 30 phút.');
        $this->get(route('booking.checkout', $unpaid->code))->assertRedirect($this->showtime->bookingUrl());

        $this->travel(30)->minutes();
        $this->artisan('bookings:release-expired')->expectsOutput('Đã xóa 1 đơn chưa thanh toán bị hủy quá 30 phút.')->assertSuccessful();

        $this->assertModelMissing($unpaid);
        $this->assertSame(0, $unpaid->products()->count());
        $this->assertTrue($paid->refresh()->isPaid());
        $this->get(route('booking.checkout', $unpaid->code))->assertRedirect(route('home'));
        $this->get(route('booking.checkout', $paid->code))->assertOk();

        $this->flushSession();
        $this->get(route('booking.products', $unpaid->code))->assertNotFound();
    }

    public function test_paying_in_time_keeps_the_seats_and_adds_the_snacks(): void
    {
        $combo = $this->makeProduct('Bắp Nước Combo', 135000);
        $hidden = $this->makeProduct('Combo Ẩn', 99000, status: 0);
        $booking = $this->holdSeats(['L12', 'L13']);

        $this->travel(4)->minutes();
        $this->post(route('booking.products.save', $booking->code), ['products' => [$combo->id => 2, $hidden->id => 1]])
            ->assertRedirect(route('booking.checkout', $booking->code));

        $booking->refresh();
        $this->assertTrue($booking->isPending());
        $this->assertEquals(now(), $booking->checkout_started_at);
        $this->assertEquals(now()->addMinutes(5), $booking->expires_at);

        $this->travel(4)->minutes();
        $this->post(route('booking.contact', $booking->code), self::CONTACT)->assertRedirect(route('booking.checkout', $booking->code));
        $this->assertTrue($booking->refresh()->isPending());
        $this->getJson(route('booking.status', $booking->code))->assertExactJson(['paid' => false, 'pending' => true]);

        $this->sepayTransfer($booking, 491000)->assertOk()->assertExactJson(['success' => true]);
        $this->getJson(route('booking.status', $booking->code))->assertExactJson(['paid' => true, 'pending' => false]);

        $booking->refresh();
        $this->assertTrue($booking->isPaid());
        $this->assertSame('Nguyễn Văn A', $booking->customer_name);
        $this->assertSame(270000, $booking->product_total);
        $this->assertSame(221000 + 270000, $booking->total);
        $this->assertSame([[$combo->id, 2, 135000]], $booking->products->map(fn ($line): array => [$line->product_id, $line->quantity, $line->price])->all());

        $this->travel(10)->minutes();
        $this->artisan('bookings:release-expired');
        $this->assertSame(2, $booking->seats()->count());

        $this->get(route('booking.checkout', $booking->code))->assertOk()
            ->assertSeeText('Đặt vé thành công')
            ->assertSeeText(strtoupper($booking->code))
            ->assertSeeText('2 × Bắp Nước Combo')
            ->assertSeeText('491.000đ')
            ->assertSeeText('a@example.com')
            ->assertDontSee('data-seconds-left', false)
            ->assertDontSee('id="contact-form"', false)
            ->assertDontSee('data-payment-status', false);
        $this->get(route('booking.products', $booking->code))->assertRedirect(route('booking.checkout', $booking->code));
    }

    public function test_paying_too_late_is_refused_and_frees_the_seats(): void
    {
        $booking = $this->holdSeats(['A12']);
        $this->post(route('booking.products.save', $booking->code));
        $this->travel(5)->minutes();

        $this->post(route('booking.contact', $booking->code), self::CONTACT)
            ->assertRedirect($this->showtime->bookingUrl())
            ->assertSessionHasErrors(['seats' => 'Đã hết 5 phút giữ ghế, ghế đã được trả lại. Vui lòng chọn lại.']);

        $this->assertSame(Booking::STATUS_CANCELLED, $booking->refresh()->status);
        $this->assertSame(0, $booking->seats()->count());
    }

    public function test_choosing_again_or_cancelling_lets_go_of_the_previous_hold(): void
    {
        $first = $this->holdSeats(['A12']);
        $second = $this->holdSeats(['A13']);

        $this->assertSame(Booking::STATUS_CANCELLED, $first->refresh()->status);
        $this->assertSame(['A13'], BookingSeat::query()->pluck('seat_code')->all());

        $this->post(route('booking.cancel', $second->code))->assertRedirect($this->showtime->bookingUrl());
        $this->assertSame(Booking::STATUS_CANCELLED, $second->refresh()->status);
        $this->assertSame(0, BookingSeat::query()->count());
    }

    public function test_only_the_visitor_who_booked_can_see_or_pay_the_booking(): void
    {
        $booking = $this->holdSeats(['A12']);

        $this->flushSession();
        $this->get(route('booking.products', $booking->code))->assertNotFound();
        $this->post(route('booking.products.save', $booking->code))->assertNotFound();
        $this->get(route('booking.checkout', $booking->code))->assertNotFound();
        $this->post(route('booking.contact', $booking->code), self::CONTACT)->assertNotFound();
        $this->getJson(route('booking.status', $booking->code))->assertNotFound();
        $this->post(route('booking.cancel', $booking->code))->assertNotFound();
        $this->assertTrue($booking->refresh()->isPending());
    }

    public function test_a_hold_needs_valid_seats_of_this_room(): void
    {
        $this->post(route('booking.hold', $this->showtime->code), [])->assertSessionHasErrors(['seat_ids' => 'Bạn chưa chọn ghế.']);

        $otherRoom = Room::query()->create(['cinema_id' => Cinema::query()->value('id'), 'formats' => ['2D'], 'status' => 1]);
        $foreign = Seat::query()->create(['room_id' => $otherRoom->id, 'seat_type_id' => $this->seats['A12']->seat_type_id, 'row_label' => 'A', 'number' => 1, 'status' => 1]);
        $this->seats['A13']->update(['status' => 0]);

        foreach ([$foreign->id, $this->seats['A13']->id] as $seatId) {
            $this->post(route('booking.hold', $this->showtime->code), ['seat_ids' => [$seatId]])
                ->assertSessionHasErrors(['seats' => 'Có ghế không hợp lệ, vui lòng chọn lại.']);
        }

        $this->assertSame(0, Booking::query()->count());
    }

    public function test_the_sepay_webhook_needs_its_api_key(): void
    {
        $booking = $this->bookingAtPayment(['A12']);

        $this->sepayTransfer($booking, 95500, key: 'sai-khoa')->assertUnauthorized();
        $this->postJson(route('sepay.webhook'), ['id' => 1])->assertUnauthorized();

        config(['services.sepay.webhook_key' => '']);
        $this->sepayTransfer($booking, 95500, key: '')->assertUnauthorized();

        $this->assertFalse($booking->refresh()->isPaid());
        $this->assertSame(0, SepayTransaction::query()->count());
    }

    public function test_a_replayed_transfer_pays_once_and_repeats_its_verdict(): void
    {
        $booking = $this->bookingAtPayment(['A12']);

        $this->sepayTransfer($booking, 95500, id: 501)->assertExactJson(['success' => true]);
        $paidAt = $booking->refresh()->paid_at;
        $this->travel(1)->minutes();
        $this->sepayTransfer($booking, 95500, id: 501)->assertExactJson(['success' => true]);

        $this->assertEquals($paidAt, $booking->refresh()->paid_at);
        $this->assertSame(1, SepayTransaction::query()->count());
        $this->assertSame([501, $booking->id, SepayTransaction::STATUS_PROCESSED], SepayTransaction::query()->get(['sepay_id', 'booking_id', 'status'])->map(fn ($row): array => [$row->sepay_id, $row->booking_id, $row->status])->first());

        $this->sepayTransfer($booking, 95500, id: 502)->assertExactJson(['success' => false]);
        $this->assertSame(SepayTransaction::STATUS_UNMATCHED, SepayTransaction::query()->where('sepay_id', 502)->value('status'));
    }

    public function test_transfers_that_do_not_pay_the_booking_are_kept_unmatched(): void
    {
        $booking = $this->bookingAtPayment(['A12']);

        $this->sepayTransfer($booking, 95000, id: 601)->assertExactJson(['success' => false]);
        $this->sepayTransfer($booking, 95500, id: 602, code: 'VEKHONGTONTA')->assertExactJson(['success' => false]);
        $this->sepayTransfer($booking, 95500, id: 603, code: null)->assertExactJson(['success' => false]);
        $this->sepayTransfer($booking, 95500, id: 604, type: 'out')->assertExactJson(['success' => false]);
        $this->assertTrue($booking->refresh()->isPending());

        $this->travel(6)->minutes();
        $this->sepayTransfer($booking, 95500, id: 605)->assertExactJson(['success' => false]);
        $this->assertSame(Booking::STATUS_PENDING, $booking->refresh()->status);

        $this->assertSame(5, SepayTransaction::query()->where('status', SepayTransaction::STATUS_UNMATCHED)->count());
        $this->assertSame($booking->id, SepayTransaction::query()->where('sepay_id', 601)->value('booking_id'));
    }

    public function test_a_transfer_booked_in_time_pays_even_if_it_arrives_a_little_late(): void
    {
        $booking = $this->bookingAtPayment(['A12']);
        $bookedAt = now()->addMinutes(4)->format('Y-m-d H:i:s');

        $this->travel(320)->seconds();
        $this->sepayTransfer($booking, 95500, date: $bookedAt)->assertExactJson(['success' => true]);
        $this->assertTrue($booking->refresh()->isPaid());
    }

    /**
     * Hold seats, reach the payment step and leave the contact.
     *
     * @param  list<string>  $codes
     */
    private function bookingAtPayment(array $codes): Booking
    {
        $booking = $this->holdSeats($codes);
        $this->post(route('booking.products.save', $booking->code));
        $this->post(route('booking.contact', $booking->code), self::CONTACT)->assertSessionHasNoErrors();

        return $booking->refresh();
    }

    /**
     * Send what SePay sends when money reaches the account.
     */
    private function sepayTransfer(Booking $booking, int $amount, int $id = 92704, ?string $code = 'booking', string $type = 'in', ?string $date = null, string $key = 'khoa-test'): TestResponse
    {
        $code = $code === 'booking' ? $booking->transferContent() : $code;

        return $this->withHeader('Authorization', 'Apikey '.$key)->postJson(route('sepay.webhook'), [
            'id' => $id,
            'gateway' => 'Vietcombank',
            'transactionDate' => $date ?? now()->format('Y-m-d H:i:s'),
            'accountNumber' => '0123499999',
            'code' => $code,
            'content' => ($code ?? 'chuyen tien').' thanh toan ve',
            'transferType' => $type,
            'transferAmount' => $amount,
            'accumulated' => 0,
            'subAccount' => null,
            'referenceCode' => 'FT'.$id,
            'description' => '',
        ]);
    }

    /**
     * Hold seats as the current visitor and return the new booking.
     *
     * @param  list<string>  $codes
     */
    private function holdSeats(array $codes): Booking
    {
        $response = $this->post(route('booking.hold', $this->showtime->code), [
            'seat_ids' => array_map(fn (string $code): int => $this->seats[$code]->id, $codes),
        ]);

        $booking = Booking::query()->latest('id')->firstOrFail();
        $response->assertSessionHasNoErrors()->assertRedirect(route('booking.products', $booking->code));

        return $booking;
    }

    private function makeProduct(string $name, int $price, int $status = 1): Product
    {
        $product = Product::query()->create(['price' => $price, 'status' => $status]);
        $product->descriptions()->create(['language_code' => 'vi', 'name' => $name, 'description' => '<p>01 Bắp ngọt lớn</p>']);

        return $product;
    }

    public function test_the_payment_step_restarts_the_hold_only_once_and_shows_the_qr(): void
    {
        config(['services.vietqr' => ['bank' => 'MB', 'account' => '0123456789', 'account_name' => 'RAP PHIM DEMO']]);
        $booking = $this->holdSeats(['A12']);

        $this->travel(3)->minutes();
        $this->post(route('booking.products.save', $booking->code))->assertRedirect(route('booking.checkout', $booking->code));
        $this->assertEquals(now()->addMinutes(5), $booking->refresh()->expires_at);

        $this->travel(2)->minutes();
        $this->get(route('booking.products', $booking->code))->assertOk();
        $this->post(route('booking.products.save', $booking->code));
        $this->assertEquals(now()->addMinutes(3), $booking->refresh()->expires_at);

        $this->get(route('booking.checkout', $booking->code))->assertOk()
            ->assertSee('id="contact-form"', false)
            ->assertDontSee('img.vietqr.io', false);

        $this->post(route('booking.contact', $booking->code), self::CONTACT)->assertRedirect(route('booking.checkout', $booking->code));
        $this->assertEquals(now()->addMinutes(3), $booking->refresh()->expires_at);

        $content = 'VE'.strtoupper($booking->code);
        $this->get(route('booking.checkout', $booking->code))->assertOk()
            ->assertSee('data-seconds-left="180"', false)
            ->assertSee('data-payment-status="'.route('booking.status', $booking->code).'"', false)
            ->assertSeeText('Nguyễn Văn A')
            ->assertSeeText('Quét mã QR')
            ->assertSee('https://img.vietqr.io/image/MB-0123456789-compact2.png?amount=95500&amp;addInfo='.rawurlencode($content), false)
            ->assertSeeText('0123456789')
            ->assertSeeText('RAP PHIM DEMO')
            ->assertSeeText($content)
            ->assertSeeText('95.500đ');
    }

    public function test_paying_needs_the_contact_and_the_payment_step(): void
    {
        $booking = $this->holdSeats(['A12']);

        $this->post(route('booking.contact', $booking->code), self::CONTACT)->assertRedirect(route('booking.products', $booking->code));
        $this->assertTrue($booking->refresh()->isPending());

        $this->post(route('booking.products.save', $booking->code));
        $this->post(route('booking.contact', $booking->code), ['customer_name' => '', 'customer_email' => 'sai', 'customer_phone' => '123'])
            ->assertSessionHasErrors(['customer_name', 'customer_email', 'customer_phone']);
        $this->assertTrue($booking->refresh()->isPending());
        $this->assertFalse($booking->hasContact());

        $this->post(route('booking.contact', $booking->code), self::CONTACT);

        config(['services.vietqr.bank' => null]);
        $this->get(route('booking.checkout', $booking->code))->assertOk()->assertSeeText('Chưa cấu hình tài khoản nhận tiền');
    }
}
