<?php

namespace Tests\Feature;

use App\Models\SeatType;
use App\Models\User;
use Database\Seeders\LanguageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeatTypeManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(LanguageSeeder::class);
    }

    public function test_only_permitted_admins_open_the_module(): void
    {
        $this->get(route('seatTypesIndex'))->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create(['is_admin' => true, 'permissions' => ['unrelated']]))
            ->get(route('seatTypesIndex'))->assertForbidden();
        $this->actingAs(User::factory()->create(['is_admin' => true]))
            ->get(route('seatTypesIndex'))->assertOk()->assertSeeText('Loại ghế');
    }

    public function test_admin_manages_a_record_with_translations(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $this->get(route('seatTypesCreate'))->assertOk();

        $this->post(route('seatTypesStore'), [...$this->requiredFields(), 'details' => ['vi' => ['name' => ''], 'en' => ['name' => 'Only English']]])
            ->assertSessionHasErrors('details.vi.name');

        $this->post(route('seatTypesStore'), [...$this->requiredFields(), 'details' => ['vi' => ['name' => 'Mẫu thử'], 'en' => ['name' => 'Sample']]])
            ->assertRedirect(route('seatTypesIndex'));

        $seatType = SeatType::query()->sole();
        $this->assertDatabaseHas('seat_type_descriptions', ['record_id' => $seatType->id, 'language_code' => 'vi', 'slug' => 'mau-thu']);
        $this->assertDatabaseHas('seat_type_descriptions', ['record_id' => $seatType->id, 'language_code' => 'en', 'slug' => 'sample']);
        $this->get(route('seatTypesIndex', ['name' => 'Mẫu']))->assertOk()->assertSeeText('Mẫu thử');
        $this->get(route('seatTypesEdit', $seatType))->assertOk()->assertSee('Mẫu thử');

        $this->put(route('seatTypesUpdate', $seatType), [...$this->requiredFields(), 'status' => 0, 'sort_order' => 3, 'details' => ['vi' => ['name' => 'Mẫu mới']]])
            ->assertRedirect(route('seatTypesIndex'));
        $this->assertSame(0, $seatType->refresh()->status);
        $this->assertSame(3, $seatType->sort_order);
        $this->assertDatabaseMissing('seat_type_descriptions', ['record_id' => $seatType->id, 'language_code' => 'en']);

        $this->patch(route('seatTypesUpdateSettings', $seatType), ['status' => 1])->assertRedirect();
        $this->assertSame(1, $seatType->refresh()->status);
    }

    public function test_record_moves_to_trash_and_comes_back_or_is_deleted_for_good(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $this->post(route('seatTypesStore'), [...$this->requiredFields(), 'details' => ['vi' => ['name' => 'Cần xóa']]]);
        $seatType = SeatType::query()->sole();

        $this->delete(route('seatTypesDestroy', $seatType))->assertRedirect();
        $this->assertSoftDeleted($seatType);
        $this->get(route('seatTypesTrash'))->assertOk()->assertSeeText('Cần xóa');
        $this->get(route('seatTypesEdit', $seatType))->assertNotFound();

        $this->patch(route('seatTypesRestore', $seatType))->assertRedirect();
        $this->assertNotSoftDeleted($seatType);

        $this->delete(route('seatTypesForceDestroy', $seatType))->assertNotFound();
        $this->delete(route('seatTypesDestroy', $seatType));
        $this->delete(route('seatTypesForceDestroy', $seatType))->assertRedirect();
        $this->assertDatabaseMissing('seat_types', ['id' => $seatType->id]);
        $this->assertDatabaseCount('seat_type_descriptions', 0);
    }

    public function test_records_can_be_reordered(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        foreach (['Một', 'Hai', 'Ba'] as $name) {
            $this->post(route('seatTypesStore'), [...$this->requiredFields(), 'details' => ['vi' => ['name' => $name]]]);
        }

        $ids = SeatType::query()->orderBy('sort_order')->pluck('id')->all();
        $this->patch(route('seatTypesReorder'), ['moved_id' => $ids[2], 'target_id' => $ids[0], 'place_after' => 0])->assertRedirect();

        $this->assertSame([$ids[2], $ids[0], $ids[1]], SeatType::query()->orderBy('sort_order')->pluck('id')->all());
    }

    /**
     * Settings every seattype must have besides its name.
     *
     * @return array<string, mixed>
     */
    private function requiredFields(): array
    {
        return ['surcharge' => 15000];
    }
}
