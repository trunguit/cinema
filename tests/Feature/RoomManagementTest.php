<?php

namespace Tests\Feature;

use App\Models\Cinema;
use App\Models\Room;
use App\Models\User;
use Database\Seeders\LanguageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoomManagementTest extends TestCase
{
    use RefreshDatabase;

    private Cinema $cinema;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(LanguageSeeder::class);

        $this->cinema = Cinema::query()->create(['status' => 1]);
        $this->cinema->descriptions()->create(['language_code' => 'vi', 'name' => 'Rạp mẫu']);
    }

    public function test_only_permitted_admins_open_the_module(): void
    {
        $this->get(route('roomsIndex'))->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create(['is_admin' => true, 'permissions' => ['unrelated']]))
            ->get(route('roomsIndex'))->assertForbidden();
        $this->actingAs(User::factory()->create(['is_admin' => true]))
            ->get(route('roomsIndex'))->assertOk()->assertSeeText('Phòng chiếu');
    }

    public function test_admin_manages_a_record_with_translations(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $this->get(route('roomsCreate'))->assertOk();

        $this->post(route('roomsStore'), [...$this->requiredFields(), 'details' => ['vi' => ['name' => ''], 'en' => ['name' => 'Only English']]])
            ->assertSessionHasErrors('details.vi.name');

        $this->post(route('roomsStore'), [...$this->requiredFields(), 'details' => ['vi' => ['name' => 'Mẫu thử'], 'en' => ['name' => 'Sample']]])
            ->assertRedirect(route('roomsIndex'));

        $room = Room::query()->sole();
        $this->assertDatabaseHas('room_descriptions', ['record_id' => $room->id, 'language_code' => 'vi', 'slug' => 'mau-thu']);
        $this->assertDatabaseHas('room_descriptions', ['record_id' => $room->id, 'language_code' => 'en', 'slug' => 'sample']);
        $this->get(route('roomsIndex', ['name' => 'Mẫu']))->assertOk()->assertSeeText('Mẫu thử');
        $this->get(route('roomsEdit', $room))->assertOk()->assertSee('Mẫu thử');

        $this->put(route('roomsUpdate', $room), [...$this->requiredFields(), 'status' => 0, 'sort_order' => 3, 'details' => ['vi' => ['name' => 'Mẫu mới']]])
            ->assertRedirect(route('roomsIndex'));
        $this->assertSame(0, $room->refresh()->status);
        $this->assertSame(3, $room->sort_order);
        $this->assertDatabaseMissing('room_descriptions', ['record_id' => $room->id, 'language_code' => 'en']);

        $this->patch(route('roomsUpdateSettings', $room), ['status' => 1])->assertRedirect();
        $this->assertSame(1, $room->refresh()->status);
    }

    public function test_record_moves_to_trash_and_comes_back_or_is_deleted_for_good(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $this->post(route('roomsStore'), [...$this->requiredFields(), 'details' => ['vi' => ['name' => 'Cần xóa']]]);
        $room = Room::query()->sole();

        $this->delete(route('roomsDestroy', $room))->assertRedirect();
        $this->assertSoftDeleted($room);
        $this->get(route('roomsTrash'))->assertOk()->assertSeeText('Cần xóa');
        $this->get(route('roomsEdit', $room))->assertNotFound();

        $this->patch(route('roomsRestore', $room))->assertRedirect();
        $this->assertNotSoftDeleted($room);

        $this->delete(route('roomsForceDestroy', $room))->assertNotFound();
        $this->delete(route('roomsDestroy', $room));
        $this->delete(route('roomsForceDestroy', $room))->assertRedirect();
        $this->assertDatabaseMissing('rooms', ['id' => $room->id]);
        $this->assertDatabaseCount('room_descriptions', 0);
    }

    public function test_records_can_be_reordered(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        foreach (['Một', 'Hai', 'Ba'] as $name) {
            $this->post(route('roomsStore'), [...$this->requiredFields(), 'details' => ['vi' => ['name' => $name]]]);
        }

        $ids = Room::query()->orderBy('sort_order')->pluck('id')->all();
        $this->patch(route('roomsReorder'), ['moved_id' => $ids[2], 'target_id' => $ids[0], 'place_after' => 0])->assertRedirect();

        $this->assertSame([$ids[2], $ids[0], $ids[1]], Room::query()->orderBy('sort_order')->pluck('id')->all());
    }

    /**
     * Settings every room must have besides its name.
     *
     * @return array<string, mixed>
     */
    private function requiredFields(): array
    {
        return ['cinema_id' => $this->cinema->id, 'formats' => ['2D']];
    }
}
