<?php
namespace Tests\Feature;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccessTest extends TestCase
{
    use RefreshDatabase;
    public function test_guests_cannot_access_private_pages(): void
    {
        foreach (['dashboard','edt','assistant','imports','conflits'] as $page) $this->get('/'.$page)->assertRedirect('/login');
    }
    public function test_non_admin_is_forbidden(): void
    {
        $this->actingAs(User::factory()->create())->get('/dashboard')->assertForbidden();
    }
    public function test_admin_can_render_all_empty_screens(): void
    {
        $user=User::factory()->create(); $user->forceFill(['is_admin'=>true])->save();
        foreach (['dashboard','edt','assistant','imports','conflits'] as $page) $this->actingAs($user)->get('/'.$page)->assertOk()->assertSee('Smart EDT');
    }
    public function test_export_rejects_invalid_week(): void
    {
        $user=User::factory()->create(); $user->forceFill(['is_admin'=>true])->save();
        $this->actingAs($user)->getJson('/exports/pdf?semaine=invalid')->assertUnprocessable();
        $this->getJson('/exports/pdf?semaine=2026-12-15')->assertUnprocessable();
    }
}
