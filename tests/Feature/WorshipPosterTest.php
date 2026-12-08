<?php

namespace Tests\Feature;

use App\Models\PosterBackground;
use App\Models\User;
use App\Models\WorshipService;
use App\Support\Access;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class WorshipPosterTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        Storage::fake('public');
    }

    public function test_worship_managers_open_the_poster_page_and_manage_backgrounds(): void
    {
        $secretary = User::factory()->create()->assignRole(Access::SECRETARY);
        $service = WorshipService::create(['service_date' => today(), 'items' => [['section' => 'main', 'label' => 'Praise', 'type' => 'song', 'value' => 'X']]]);

        $this->actingAs($secretary)->post(route('admin.worship.backgrounds.store'), [
            'image' => UploadedFile::fake()->image('Christmas ribbon.jpg', 1200, 1700),
        ])->assertSessionHas('success');

        $background = PosterBackground::firstOrFail();
        $this->assertSame('Christmas ribbon', $background->name);
        Storage::disk('public')->assertExists($background->path);

        $this->actingAs($secretary)->get(route('admin.worship.poster', $service))
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Worship/Poster')
                ->where('service.items.0.value', 'X')
                ->where('backgrounds.0.name', 'Christmas ribbon'));

        $this->actingAs($secretary)->delete(route('admin.worship.backgrounds.destroy', $background))->assertSessionHas('success');
        Storage::disk('public')->assertMissing($background->path);
    }

    public function test_backgrounds_must_be_images_and_need_worship_permission(): void
    {
        $secretary = User::factory()->create()->assignRole(Access::SECRETARY);
        $this->actingAs($secretary)->post(route('admin.worship.backgrounds.store'), [
            'image' => UploadedFile::fake()->create('x.svg', 5, 'image/svg+xml'),
        ])->assertSessionHasErrors('image');

        $treasurer = User::factory()->create()->assignRole(Access::TREASURER);
        $service = WorshipService::create(['service_date' => today(), 'items' => []]);
        $this->actingAs($treasurer)->get(route('admin.worship.poster', $service))->assertForbidden();
        $this->actingAs($treasurer)->post(route('admin.worship.backgrounds.store'), ['image' => UploadedFile::fake()->image('a.jpg')])->assertForbidden();
    }
}
