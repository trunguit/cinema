<?php

use App\Models\Showtime;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Public code of a showtime, used in the booking address instead of its id
     * (`/dat-ve/k3x9a7qpm2`), so ids are neither shown nor guessable.
     */
    public function up(): void
    {
        Schema::table('showtimes', function (Blueprint $table): void {
            $table->string('code', Showtime::CODE_LENGTH)->nullable()->after('id');
        });

        DB::table('showtimes')->whereNull('code')->orderBy('id')->pluck('id')
            ->each(fn (int $id): int => DB::table('showtimes')->where('id', $id)->update(['code' => Showtime::newCode()]));

        Schema::table('showtimes', function (Blueprint $table): void {
            $table->unique('code');
        });
    }

    public function down(): void
    {
        Schema::table('showtimes', function (Blueprint $table): void {
            $table->dropUnique(['code']);
            $table->dropColumn('code');
        });
    }
};
