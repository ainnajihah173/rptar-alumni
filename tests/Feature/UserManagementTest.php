<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_edit_form_sends_a_put_request(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->get('/user')->assertOk()->assertSee('name="_method" value="PUT"', false);
    }

    public function test_an_admin_can_edit_a_staff_account(): void
    {
        $staff = User::factory()->create(['role' => 'staff']);

        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->put("/user/{$staff->id}", ['name' => 'Nama Baru', 'email' => 'baru@example.com', 'role' => 'admin'])
            ->assertRedirect('/user')
            ->assertSessionHas('success');

        $this->assertDatabaseHas('users', ['id' => $staff->id, 'name' => 'Nama Baru', 'email' => 'baru@example.com', 'role' => 'admin']);
    }

    public function test_a_user_can_be_saved_without_changing_name_or_email(): void
    {
        $staff = User::factory()->create(['role' => 'staff']);

        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->put("/user/{$staff->id}", ['name' => $staff->name, 'email' => $staff->email, 'role' => 'staff'])
            ->assertSessionHasNoErrors()
            ->assertRedirect('/user');
    }

    public function test_duplicate_or_invalid_details_are_rejected(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $staff = User::factory()->create(['role' => 'staff']);

        $this->actingAs($admin)
            ->put("/user/{$staff->id}", ['name' => $admin->name, 'email' => $admin->email, 'role' => 'boss'])
            ->assertSessionHasErrors(['name', 'email', 'role']);

        $this->assertSame($staff->email, $staff->fresh()->email);
    }
}
