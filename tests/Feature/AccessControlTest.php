<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AccessControlTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role = 'user'): User
    {
        return User::factory()->create(['role' => $role]);
    }

    public function test_guests_cannot_set_a_password_with_only_an_email(): void
    {
        $admin = $this->user('admin');

        $this->put('/store-new', [
            'email' => $admin->email,
            'password' => 'Passw0rd!',
            'password_confirmation' => 'Passw0rd!',
        ])->assertNotFound();

        $this->assertTrue(Hash::check('password', $admin->fresh()->password));
    }

    public static function restrictedActions(): array
    {
        return [
            'list users' => ['get', '/user', 'admin'],
            'create user' => ['post', '/user', 'admin'],
            'delete user' => ['delete', '/user/1', 'admin'],
            'approve event' => ['put', '/events/1/approve', 'admin'],
            'reject event' => ['put', '/events/1/reject', 'admin'],
            'approve campaign' => ['put', '/donation/1/approve', 'admin'],
            'reject campaign' => ['put', '/donation/1/reject', 'admin'],
            'new event page' => ['get', '/events/create', 'staff'],
            'create event' => ['post', '/events', 'staff'],
            'edit event page' => ['get', '/events/1/edit', 'staff'],
            'update event' => ['put', '/events/1', 'staff'],
            'delete event' => ['delete', '/events/1', 'staff'],
            'add organizer' => ['post', '/events/add-organizer', 'staff'],
            'new news page' => ['get', '/news/create', 'staff'],
            'create news' => ['post', '/news', 'staff'],
            'edit news page' => ['get', '/news/1/edit', 'staff'],
            'update news' => ['put', '/news/1', 'staff'],
            'delete news' => ['delete', '/news/1', 'staff'],
            'new campaign page' => ['get', '/donations/create', 'staff'],
            'update campaign' => ['put', '/donations/1', 'staff'],
            'delete campaign' => ['delete', '/donations/1', 'staff'],
        ];
    }

    #[DataProvider('restrictedActions')]
    public function test_only_the_right_role_can_do_it(string $method, string $url, string $allowedRole): void
    {
        $this->seed();

        foreach (array_diff(['admin', 'staff', 'user'], [$allowedRole]) as $role) {
            $this->actingAs($this->user($role))->$method($url)->assertRedirect('/dashboard');
        }

        $response = $this->actingAs($this->user($allowedRole))->$method($url);

        $this->assertNotSame(url('/dashboard'), $response->headers->get('Location'));
    }

    public function test_alumni_cannot_open_or_change_another_profile(): void
    {
        $other = $this->user();

        $this->actingAs($this->user());

        $this->get("/profile/{$other->id}/edit")->assertForbidden();
        $this->put("/profile/{$other->id}", ['full_name' => 'Hacked', 'gender' => 'male', 'contact_number' => '1'])->assertForbidden();
        $this->put("/profile/{$other->id}/change-password", [])->assertForbidden();
    }

    public function test_inquiries_are_private_to_their_owner_assigned_staff_and_admins(): void
    {
        $owner = $this->user();
        $staff = $this->user('staff');
        $id = DB::table('inquiries')->insertGetId([
            'user_id' => $owner->id, 'assign_id' => $staff->id, 'category' => 'general', 'title' => 'T', 'description' => 'D', 'created_at' => now(),
        ]);

        foreach ([$this->user(), $this->user('staff')] as $outsider) {
            $this->actingAs($outsider);
            $this->get("/inquiries/$id")->assertForbidden();
            $this->get("/inquiries/$id/edit")->assertForbidden();
            $this->put("/inquiries/$id", [])->assertForbidden();
            $this->delete("/inquiries/$id")->assertForbidden();
        }

        foreach ([$owner, $staff, $this->user('admin')] as $allowed) {
            $this->actingAs($allowed)->get("/inquiries/$id")->assertOk();
        }
    }

    public function test_alumni_can_only_download_their_own_receipts(): void
    {
        $owner = $this->user();
        $campaign = DB::table('campaigns')->insertGetId([
            'created_by' => $owner->id, 'title' => 'C', 'description' => 'D', 'target_amount' => 100, 'current_amount' => 10,
            'start_date' => '2026-01-01', 'end_date' => '2026-12-31',
        ]);
        $id = DB::table('donations')->insertGetId([
            'user_id' => $owner->id, 'campaign_id' => $campaign, 'amount' => 10, 'payment_status' => 'successful', 'created_at' => now(),
        ]);

        $this->actingAs($this->user())->get("/donations/$id/receipt")->assertForbidden();
        $this->actingAs($owner)->get("/donations/$id/receipt")->assertOk();
        $this->actingAs($this->user('admin'))->get("/donations/$id/receipt")->assertOk();
    }

    public function test_messages_can_only_be_used_by_their_sender_and_receiver(): void
    {
        $sender = $this->user();
        $receiver = $this->user();
        $id = DB::table('messages')->insertGetId([
            'sender_id' => $sender->id, 'receiver_id' => $receiver->id, 'subject' => 'S', 'message' => 'M', 'created_at' => now(),
        ]);

        $this->actingAs($this->user());
        $this->get("/message/conversation/$id")->assertForbidden();
        $this->put("/message/$id", ['message' => 'x'])->assertForbidden();
        $this->delete("/message/$id")->assertForbidden();

        $this->actingAs($receiver)->get("/message/conversation/$id")->assertOk();
        $this->actingAs($receiver)->delete("/message/$id")->assertRedirect('/message');
    }
}
