<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_page_is_displayed(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->get('/profile');

        $response->assertOk();
    }

    public function test_profile_information_can_be_updated(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->put(route('profile.update', $user->id), [
                'full_name' => 'Test User',
                'gender' => 'female',
                'contact_number' => '0123456789',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('profile.edit', $user->id));

        $this->assertDatabaseHas('profiles', [
            'user_id' => $user->id,
            'full_name' => 'Test User',
            'gender' => 'female',
            'contact_number' => '0123456789',
        ]);
    }

    public function test_full_name_is_required_to_update_profile(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->put(route('profile.update', $user->id), [
                'gender' => 'female',
                'contact_number' => '0123456789',
            ]);

        $response->assertSessionHasErrors('full_name');
        $this->assertSame($user->name, $user->profile->full_name);
    }
}
