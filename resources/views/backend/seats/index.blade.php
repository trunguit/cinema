@extends('backend.layouts.main')

@php
    $palette = ['#2e9e4f', '#e03a2f', '#2563eb', '#d97706'];
    $types = $seatTypes->values()->map(fn ($type, $index): array => [
        'id' => $type->id,
        'name' => $type->translatedName(),
        'color' => $palette[$index % count($palette)],
    ]);
@endphp

@section('title', 'Sơ đồ ghế')

@section('header-actions')
    <a class="inline-flex items-center gap-2 rounded-lg border border-border px-3 py-2 text-sm hover:bg-subtle" href="{{ route('roomsIndex') }}">Danh sách phòng</a>
    <button type="submit" form="seat-form" class="inline-flex items-center gap-2 rounded-lg bg-primary px-3 py-2 text-sm text-white">Lưu</button>
@endsection

@push('styles')
<style>
    .seat-row { display: flex; align-items: center; gap: 8px; margin-bottom: 4px; }
    .seat-list { display: flex; gap: 4px; }
    .seat { width: 38px; padding: 7px 0; text-align: center; font-size: 12px; border: 1px solid var(--c); border-radius: 3px; background: #fff; color: #222; cursor: pointer; }
    .seat.off { background: #bdbdbd; border-color: #9a9a9a; color: #fff; }
</style>
@endpush

@section('content')
<div class="mx-auto grid w-full max-w-[1600px] gap-4 p-4 sm:p-5 lg:p-6">
    <div>
        <h1 class="text-2xl font-semibold tracking-tighter text-heading">Sơ đồ ghế</h1>
        <p class="text-sm text-muted">{{ $room->translatedName() }} - {{ $room->cinema?->translatedName() }}</p>
    </div>

    <section class="rounded-2xl border border-border bg-surface p-4 sm:p-5">
        <h2 class="mb-3 font-semibold text-heading">Tạo sơ đồ</h2>
        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
            <label class="grid gap-1 text-sm">Số hàng
                <input class="rounded-lg border border-border bg-bg px-3 py-2" type="number" id="seat-rows" min="1" max="26" value="12">
            </label>
            <label class="grid gap-1 text-sm">Số ghế mỗi hàng
                <input class="rounded-lg border border-border bg-bg px-3 py-2" type="number" id="seat-per-row" min="1" max="40" value="14">
            </label>
            <div class="flex items-end">
                <button type="button" id="seat-generate" class="w-full rounded-lg border border-border px-3 py-2 text-sm hover:bg-subtle">Tạo sơ đồ</button>
            </div>
        </div>
        <p id="seat-error" class="mt-2 text-sm text-danger" hidden></p>
        <p class="mt-2 text-xs text-muted">Sơ đồ chỉ hiện để xem trước. Bấm vào ghế để tắt (xám) hoặc bật lại, đổi loại ghế của cả hàng ở ô bên trái, rồi bấm Lưu.</p>
    </section>

    <section class="overflow-x-auto rounded-2xl border border-border bg-surface p-4 sm:p-5">
        <form id="seat-form" method="POST" action="{{ route('seatsUpdate', $room) }}">
            @csrf
            @method('PUT')
            <div id="seat-grid"></div>
        </form>
    </section>
</div>

<script>
    const types = @json($types);
    let rows = @json($layout);

    const grid = document.getElementById('seat-grid');
    const form = document.getElementById('seat-form');
    const errorBox = document.getElementById('seat-error');
    const colorOf = (id) => (types.find((type) => type.id === Number(id)) || types[0]).color;

    function render() {
        grid.innerHTML = '';

        if (rows.length === 0) {
            grid.textContent = 'Chưa có ghế nào. Nhập số hàng, số ghế rồi bấm "Tạo sơ đồ".';
            return;
        }

        rows.forEach((row) => {
            const line = document.createElement('div');
            line.className = 'seat-row';

            const label = document.createElement('strong');
            label.style.width = '20px';
            label.textContent = row.label;

            const select = document.createElement('select');
            select.className = 'rounded-lg border border-border bg-bg px-2 py-1 text-sm';
            select.style.width = '110px';
            types.forEach((type) => {
                const option = document.createElement('option');
                option.value = type.id;
                option.textContent = type.name;
                option.selected = type.id === Number(row.type);
                select.appendChild(option);
            });
            select.addEventListener('change', () => {
                row.type = Number(select.value);
                render();
            });

            const list = document.createElement('div');
            list.className = 'seat-list';
            [...row.seats].sort((a, b) => b.number - a.number).forEach((seat) => {
                const button = document.createElement('button');
                button.type = 'button';
                button.className = 'seat' + (seat.active ? '' : ' off');
                button.style.setProperty('--c', colorOf(row.type));
                button.textContent = row.label + seat.number;
                button.addEventListener('click', () => {
                    seat.active = !seat.active;
                    button.classList.toggle('off', !seat.active);
                });
                list.appendChild(button);
            });

            line.append(label, select, list);
            grid.appendChild(line);
        });
    }

    document.getElementById('seat-generate').addEventListener('click', () => {
        const count = Number(document.getElementById('seat-rows').value);
        const perRow = Number(document.getElementById('seat-per-row').value);
        const type = types[0]?.id;

        errorBox.hidden = true;

        if (type === undefined) {
            errorBox.textContent = 'Cần thêm ít nhất một loại ghế trước khi tạo sơ đồ.';
            errorBox.hidden = false;
            return;
        }

        if (!Number.isInteger(count) || count < 1 || count > 26 || !Number.isInteger(perRow) || perRow < 1 || perRow > 40) {
            errorBox.textContent = 'Số hàng từ 1 đến 26, số ghế mỗi hàng từ 1 đến 40.';
            errorBox.hidden = false;
            return;
        }

        if (rows.length > 0 && !confirm('Thay sơ đồ hiện tại bằng sơ đồ mới? Chưa lưu thì chưa mất gì.')) {
            return;
        }

        rows = Array.from({ length: count }, (_, rowIndex) => ({
            label: String.fromCharCode(65 + rowIndex),
            type,
            seats: Array.from({ length: perRow }, (_, seatIndex) => ({
                number: seatIndex + 1,
                active: true,
            })),
        }));

        render();
    });

    form.addEventListener('submit', () => {
        form.querySelectorAll('[data-generated]').forEach((input) => input.remove());

        const add = (name, value) => {
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = name;
            input.value = value;
            input.dataset.generated = '1';
            form.appendChild(input);
        };

        rows.forEach((row) => {
            add(`rows[${row.label}][seat_type_id]`, row.type);
            row.seats.forEach((seat) => add(`rows[${row.label}][seats][${seat.number}]`, seat.active ? 1 : 0));
        });
    });

    render();
</script>
@endsection
