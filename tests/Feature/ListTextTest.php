<?php

namespace Tests\Feature;

use App\Models\Campaign;
use App\Models\Events;
use App\Models\Inquiries;
use App\Models\Profile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ListTextTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        // The lists sort with MySQL's FIELD(), which the SQLite test database doesn't have.
        $field = fn ($value, ...$list) => (int) array_search($value, [null, ...$list], true);
        $pdo = DB::connection()->getPdo();
        method_exists($pdo, 'createFunction')
            ? $pdo->createFunction('FIELD', $field)
            : $pdo->sqliteCreateFunction('FIELD', $field);

        $this->admin = User::factory()->create(['role' => 'admin']);
        Profile::forceCreate(['user_id' => $this->admin->id, 'full_name' => 'Nama Penuh']);
    }

    private function assertShownAsText(string $url, string $text): void
    {
        $this->actingAs($this->admin)->get($url)->assertOk()
            ->assertSee($text)
            ->assertDontSee($text, false);
    }

    public function test_inquiry_descriptions_are_shown_as_text(): void
    {
        Inquiries::create([
            'user_id' => $this->admin->id,
            'category' => 'general',
            'title' => 'Soalan',
            'description' => '<b>soalan</b>',
            'status' => 'Pending',
        ]);

        $this->assertShownAsText('/inquiries', '<b>soalan</b>');
    }

    public function test_event_names_and_descriptions_are_shown_as_text(): void
    {
        $organizer = DB::table('event_organizers')->insertGetId([
            'organizer_name' => 'Penganjur',
            'organizer_contact' => '0123456789',
            'organizer_email' => 'penganjur@example.com',
        ]);
        Events::create([
            'organizer_id' => $organizer,
            'created_by' => $this->admin->id,
            'name' => '<b>nama</b>',
            'description' => '<b>butiran</b>',
            'start_date' => now()->addDay(),
            'end_date' => now()->addDays(2),
            'start_time' => '08:00',
            'end_time' => '10:00',
            'location' => 'Pekan',
            'capacity' => 10,
        ]);

        $this->assertShownAsText('/events', '<b>nama</b>');
        $this->assertShownAsText('/events', '<b>butiran</b>');
    }

    public function test_campaign_titles_are_shown_as_text(): void
    {
        Campaign::create([
            'created_by' => $this->admin->id,
            'title' => '<b>kempen</b>',
            'target_amount' => 100,
            'start_date' => now(),
            'end_date' => now()->addMonth(),
        ]);

        $this->assertShownAsText('/donations', '<b>kempen</b>');
    }
}
