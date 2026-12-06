<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * The 34 provinces and centrally-run cities of Vietnam after the merger
     * of 1 July 2025. Comments list the former provinces merged into each one.
     *
     * @var list<array{0: string, 1: string}> [name, type]
     */
    private const array PROVINCES = [
        ['Hà Nội', 'city'],
        ['Huế', 'city'],
        ['Hải Phòng', 'city'],          // Hải Phòng + Hải Dương
        ['Đà Nẵng', 'city'],            // Đà Nẵng + Quảng Nam
        ['Hồ Chí Minh', 'city'],        // TP.HCM + Bình Dương + Bà Rịa - Vũng Tàu
        ['Cần Thơ', 'city'],            // Cần Thơ + Sóc Trăng + Hậu Giang
        ['Cao Bằng', 'province'],
        ['Điện Biên', 'province'],
        ['Lai Châu', 'province'],
        ['Lạng Sơn', 'province'],
        ['Sơn La', 'province'],
        ['Quảng Ninh', 'province'],
        ['Thanh Hóa', 'province'],
        ['Nghệ An', 'province'],
        ['Hà Tĩnh', 'province'],
        ['Tuyên Quang', 'province'],    // Tuyên Quang + Hà Giang
        ['Lào Cai', 'province'],        // Lào Cai + Yên Bái
        ['Thái Nguyên', 'province'],    // Thái Nguyên + Bắc Kạn
        ['Phú Thọ', 'province'],        // Phú Thọ + Vĩnh Phúc + Hòa Bình
        ['Bắc Ninh', 'province'],       // Bắc Ninh + Bắc Giang
        ['Hưng Yên', 'province'],       // Hưng Yên + Thái Bình
        ['Ninh Bình', 'province'],      // Ninh Bình + Hà Nam + Nam Định
        ['Quảng Trị', 'province'],      // Quảng Trị + Quảng Bình
        ['Quảng Ngãi', 'province'],     // Quảng Ngãi + Kon Tum
        ['Gia Lai', 'province'],        // Gia Lai + Bình Định
        ['Đắk Lắk', 'province'],        // Đắk Lắk + Phú Yên
        ['Khánh Hòa', 'province'],      // Khánh Hòa + Ninh Thuận
        ['Lâm Đồng', 'province'],       // Lâm Đồng + Đắk Nông + Bình Thuận
        ['Đồng Nai', 'province'],       // Đồng Nai + Bình Phước
        ['Tây Ninh', 'province'],       // Tây Ninh + Long An
        ['Đồng Tháp', 'province'],      // Đồng Tháp + Tiền Giang
        ['Vĩnh Long', 'province'],      // Vĩnh Long + Bến Tre + Trà Vinh
        ['An Giang', 'province'],       // An Giang + Kiên Giang
        ['Cà Mau', 'province'],         // Cà Mau + Bạc Liêu
    ];

    public function up(): void
    {
        Schema::create('provinces', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 100);
            $table->string('slug', 100)->unique();
            $table->string('type', 10);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        $now = now();

        DB::table('provinces')->insert(array_map(fn (array $province, int $index): array => [
            'name' => $province[0],
            'slug' => Str::slug($province[0]),
            'type' => $province[1],
            'sort_order' => $index,
            'created_at' => $now,
            'updated_at' => $now,
        ], self::PROVINCES, array_keys(self::PROVINCES)));

        Schema::table('cinemas', function (Blueprint $table): void {
            $table->foreignId('province_id')->nullable()->after('id')->constrained();
        });
    }

    public function down(): void
    {
        Schema::table('cinemas', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('province_id');
        });

        Schema::dropIfExists('provinces');
    }
};
