<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Models\Movie;
use App\Models\Showtime;
use App\Services\ShowtimeService;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Schedule of the screenings. Validates the request, then hands the work to
 * ShowtimeService; queries and rules live in the service and the model.
 */
class ShowtimeController extends Controller
{
    public function __construct(private ShowtimeService $showtimes) {}

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'date' => ['nullable', 'date_format:Y-m-d'],
            'cinema_id' => ['nullable', 'integer'],
            'movie_id' => ['nullable', 'integer'],
            'view' => ['nullable', Rule::in(['list', 'timeline'])],
        ]);
        $date = CarbonImmutable::parse($filters['date'] ?? today());
        $isTimeline = ($filters['view'] ?? 'list') === 'timeline';
        $cinemaId = isset($filters['cinema_id']) ? (int) $filters['cinema_id'] : null;
        $movieId = isset($filters['movie_id']) ? (int) $filters['movie_id'] : null;

        return view('backend.showtimes.index', [
            'showtimes' => $isTimeline ? null : $this->showtimes->getSchedule($date, $filters),
            'rooms' => $isTimeline ? $this->showtimes->getTimeline($date, $cinemaId, $movieId) : null,
            'isTimeline' => $isTimeline,
            'date' => $date,
            'filters' => $filters,
            ...$this->showtimes->filterOptions(),
        ]);
    }

    public function bulkCreate(Request $request): View
    {
        $defaults = $request->validate(['date' => ['nullable', 'date_format:Y-m-d']]);
        $date = CarbonImmutable::parse($defaults['date'] ?? today());

        return view('backend.showtimes.bulk', [
            'dateFrom' => $date,
            'dateTo' => $date->addDays(6),
            ...$this->showtimes->formOptions(),
        ]);
    }

    public function bulkStore(Request $request): RedirectResponse
    {
        $request->merge(['times' => $this->parseTimes((string) $request->input('time_slots'))]);

        $data = $request->validate([
            'movie_id' => ['required', 'integer', Rule::exists('movies', 'id')->whereNull('deleted_at')->where('status', 1)],
            'format' => ['required', 'string', Rule::in(array_keys(Movie::FORMATS))],
            'room_ids' => ['required', 'array', 'min:1', 'max:30'],
            'room_ids.*' => ['integer', 'distinct', Rule::exists('rooms', 'id')->whereNull('deleted_at')->where('status', 1)],
            'date_from' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'date_to' => ['required', 'date_format:Y-m-d', 'after_or_equal:date_from', 'before_or_equal:'.$this->maxDateTo($request)],
            'time_slots' => ['required', 'string', 'max:255'],
            'times' => ['required', 'array', 'min:1', 'max:12'],
            'times.*' => ['date_format:H:i', 'distinct'],
            'price' => ['nullable', 'integer', 'min:0', 'max:10000000'],
            'status' => ['required', 'integer', Rule::in(array_keys(Showtime::STATUSES))],
        ], [
            'movie_id.required' => 'Bạn chưa chọn phim.',
            'movie_id.exists' => 'Phim đã chọn không tồn tại hoặc đang ẩn.',
            'format.required' => 'Bạn chưa chọn định dạng.',
            'format.in' => 'Định dạng không hợp lệ.',
            'room_ids.required' => 'Bạn chưa chọn phòng.',
            'room_ids.max' => 'Chọn tối đa 30 phòng.',
            'room_ids.*.exists' => 'Có phòng không tồn tại hoặc đang ẩn.',
            'date_from.required' => 'Bạn chưa nhập ngày bắt đầu.',
            'date_from.after_or_equal' => 'Ngày bắt đầu không được trước hôm nay.',
            'date_to.required' => 'Bạn chưa nhập ngày kết thúc.',
            'date_to.after_or_equal' => 'Ngày kết thúc phải từ ngày bắt đầu trở đi.',
            'date_to.before_or_equal' => 'Mỗi lần tạo tối đa 14 ngày.',
            'time_slots.required' => 'Bạn chưa nhập khung giờ.',
            'times.max' => 'Tối đa 12 khung giờ mỗi ngày.',
            'times.*.date_format' => 'Khung giờ phải có dạng HH:MM, ví dụ 09:30, 14:00.',
            'times.*.distinct' => 'Khung giờ bị lặp.',
            'price.integer' => 'Giá vé phải là số.',
            'price.min' => 'Giá vé không được âm.',
            'status.in' => 'Trạng thái không hợp lệ.',
        ]);

        $result = $this->showtimes->createMany($data);

        return redirect()->route('showtimesIndex', ['date' => $data['date_from']])
            ->with('status', 'Đã tạo '.$result['created'].' suất chiếu.')
            ->with('skipped', $result['skipped']);
    }

    public function copyCreate(Request $request): View
    {
        $defaults = $request->validate([
            'date' => ['nullable', 'date_format:Y-m-d'],
            'cinema_id' => ['nullable', 'integer'],
        ]);
        $sourceFrom = CarbonImmutable::parse($defaults['date'] ?? today());

        return view('backend.showtimes.copy', [
            'sourceFrom' => $sourceFrom,
            'targetFrom' => $sourceFrom->addDays(7),
            'cinemaId' => $defaults['cinema_id'] ?? null,
            ...$this->showtimes->filterOptions(),
        ]);
    }

    public function copyStore(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'source_from' => ['required', 'date_format:Y-m-d'],
            'target_from' => ['required', 'date_format:Y-m-d', 'different:source_from', 'after_or_equal:today'],
            'days' => ['required', 'integer', 'min:1', 'max:14'],
            'cinema_id' => ['nullable', 'integer', Rule::exists('cinemas', 'id')],
        ], [
            'source_from.required' => 'Bạn chưa chọn ngày nguồn.',
            'target_from.required' => 'Bạn chưa chọn ngày đích.',
            'target_from.different' => 'Ngày đích phải khác ngày nguồn.',
            'target_from.after_or_equal' => 'Ngày đích không được trước hôm nay.',
            'days.required' => 'Bạn chưa nhập số ngày.',
            'days.min' => 'Số ngày phải từ 1 đến 14.',
            'days.max' => 'Số ngày phải từ 1 đến 14.',
            'cinema_id.exists' => 'Rạp đã chọn không tồn tại.',
        ]);

        $result = $this->showtimes->copyRange(
            CarbonImmutable::parse($data['source_from']),
            CarbonImmutable::parse($data['target_from']),
            (int) $data['days'],
            isset($data['cinema_id']) ? (int) $data['cinema_id'] : null,
        );

        return redirect()->route('showtimesIndex', array_filter(['date' => $data['target_from'], 'cinema_id' => $data['cinema_id'] ?? null]))
            ->with('status', 'Đã sao chép '.$result['created'].' suất chiếu (trạng thái nháp).')
            ->with('skipped', $result['skipped']);
    }

    public function create(Request $request): View
    {
        $defaults = $request->validate([
            'date' => ['nullable', 'date_format:Y-m-d'],
            'room_id' => ['nullable', 'integer'],
            'movie_id' => ['nullable', 'integer'],
        ]);

        $showtime = $this->showtimes->newShowtime(
            CarbonImmutable::parse($defaults['date'] ?? today()),
            isset($defaults['room_id']) ? (int) $defaults['room_id'] : null,
            isset($defaults['movie_id']) ? (int) $defaults['movie_id'] : null,
        );

        return $this->form($showtime);
    }

    public function store(Request $request): RedirectResponse
    {
        $showtime = $this->showtimes->save(new Showtime, $this->validated($request));

        return redirect()->route('showtimesIndex', $this->listQuery($showtime))
            ->with('status', 'Đã thêm suất chiếu.');
    }

    public function edit(Showtime $showtime): View|RedirectResponse
    {
        if ($showtime->hasStarted()) {
            return redirect()->route('showtimesIndex', $this->listQuery($showtime))
                ->withErrors(['showtime' => 'Suất chiếu đã bắt đầu, không sửa được nữa.']);
        }

        return $this->form($showtime);
    }

    public function update(Request $request, Showtime $showtime): RedirectResponse
    {
        abort_if($showtime->hasStarted(), 403, 'Suất chiếu đã bắt đầu, không sửa được nữa.');

        $this->showtimes->save($showtime, $this->validated($request));

        return redirect()->route('showtimesIndex', $this->listQuery($showtime))
            ->with('status', 'Đã cập nhật suất chiếu.');
    }

    public function updateStatus(Request $request, Showtime $showtime): JsonResponse|RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', 'integer', Rule::in(array_keys(Showtime::STATUSES))],
        ]);

        $this->showtimes->updateStatus($showtime, (int) $data['status']);

        return $request->expectsJson()
            ? response()->json(['saved' => true])
            : back()->with('status', 'Đã cập nhật suất chiếu.');
    }

    public function destroy(Showtime $showtime): RedirectResponse
    {
        $this->showtimes->delete($showtime);

        return back()->with('status', 'Đã xóa suất chiếu.');
    }

    /**
     * "9:30, 14:00 19:15" → ['09:30', '14:00', '19:15'], sorted; bad entries are kept for validation.
     *
     * @return list<string>
     */
    private function parseTimes(string $timeSlots): array
    {
        $times = array_map(
            fn (string $time): string => preg_match('/^(\d{1,2}):(\d{2})$/', $time, $parts) ? sprintf('%02d:%s', $parts[1], $parts[2]) : $time,
            preg_split('/[\s,;]+/', $timeSlots, -1, PREG_SPLIT_NO_EMPTY),
        );
        sort($times);

        return $times;
    }

    /**
     * Last day a bulk create may reach: 14 days counting the first one.
     */
    private function maxDateTo(Request $request): string
    {
        $dateFrom = (string) $request->input('date_from');
        $isValid = preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFrom) === 1 && strtotime($dateFrom) !== false;

        return ($isValid ? CarbonImmutable::parse($dateFrom) : CarbonImmutable::today())->addDays(13)->format('Y-m-d');
    }

    private function form(Showtime $showtime): View
    {
        return view('backend.showtimes.form', [
            'showtime' => $showtime,
            ...$this->showtimes->formOptions(),
        ]);
    }

    /**
     * @return array{movie_id: int, room_id: int, format: string, starts_at: string, price: int|null, status: int}
     */
    private function validated(Request $request): array
    {
        return $request->validate([
            'movie_id' => ['required', 'integer', Rule::exists('movies', 'id')->whereNull('deleted_at')->where('status', 1)],
            'room_id' => ['required', 'integer', Rule::exists('rooms', 'id')->whereNull('deleted_at')->where('status', 1)],
            'format' => ['required', 'string', Rule::in(array_keys(Movie::FORMATS))],
            'starts_at' => ['required', 'date', 'after:now'],
            'price' => ['nullable', 'integer', 'min:0', 'max:10000000'],
            'status' => ['required', 'integer', Rule::in(array_keys(Showtime::STATUSES))],
        ], [
            'movie_id.required' => 'Bạn chưa chọn phim.',
            'movie_id.exists' => 'Phim đã chọn không tồn tại hoặc đang ẩn.',
            'room_id.required' => 'Bạn chưa chọn phòng.',
            'room_id.exists' => 'Phòng đã chọn không tồn tại hoặc đang ẩn.',
            'format.required' => 'Bạn chưa chọn định dạng.',
            'format.in' => 'Định dạng không hợp lệ.',
            'starts_at.required' => 'Bạn chưa nhập giờ chiếu.',
            'starts_at.date' => 'Giờ chiếu không hợp lệ.',
            'starts_at.after' => 'Giờ chiếu phải sau thời điểm hiện tại.',
            'price.integer' => 'Giá vé phải là số.',
            'price.min' => 'Giá vé không được âm.',
            'price.max' => 'Giá vé quá lớn.',
            'status.required' => 'Bạn chưa chọn trạng thái.',
            'status.in' => 'Trạng thái không hợp lệ.',
        ]);
    }

    /**
     * @return array{date: string, cinema_id: int}
     */
    private function listQuery(Showtime $showtime): array
    {
        $showtime->loadMissing('room');

        return [
            'date' => $showtime->starts_at->format('Y-m-d'),
            'cinema_id' => $showtime->room->cinema_id,
        ];
    }
}
