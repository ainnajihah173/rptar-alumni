<?php

namespace Tests\Feature;

use App\Models\Campaign;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class DonationTest extends TestCase
{
    use RefreshDatabase;

    private function campaign(string $status = 'active'): Campaign
    {
        return Campaign::create([
            'created_by' => User::factory()->create(['role' => 'staff'])->id,
            'title' => 'Kempen',
            'target_amount' => 1000,
            'current_amount' => 100,
            'start_date' => '2026-01-01',
            'status' => $status,
        ]);
    }

    public function test_a_valid_donation_is_added_to_the_campaign(): void
    {
        $campaign = $this->campaign();
        $donor = User::factory()->create();

        $this->actingAs($donor)
            ->post('/donations', ['campaign_id' => $campaign->id, 'amount' => '25.50'])
            ->assertRedirect('/donations')
            ->assertSessionHas('success');

        $this->assertDatabaseHas('donations', ['user_id' => $donor->id, 'campaign_id' => $campaign->id, 'amount' => 25.5]);
        $this->assertEquals(125.5, $campaign->fresh()->current_amount);
    }

    public static function invalidAmounts(): array
    {
        return [
            'negative' => ['-50'],
            'zero' => ['0'],
            'below RM1' => ['0.50'],
            'text' => ['abc'],
            'missing' => [null],
            'three decimals' => ['10.555'],
            'too large for the database' => ['100000000'],
        ];
    }

    #[DataProvider('invalidAmounts')]
    public function test_an_invalid_amount_is_rejected(?string $amount): void
    {
        $campaign = $this->campaign();

        $this->actingAs(User::factory()->create())
            ->post('/donations', ['campaign_id' => $campaign->id, 'amount' => $amount])
            ->assertSessionHasErrors('amount');

        $this->assertDatabaseCount('donations', 0);
        $this->assertEquals(100, $campaign->fresh()->current_amount);
    }

    public function test_only_active_campaigns_accept_donations(): void
    {
        $campaign = $this->campaign('pending');

        $this->actingAs(User::factory()->create())
            ->post('/donations', ['campaign_id' => $campaign->id, 'amount' => '10'])
            ->assertNotFound();

        $this->assertDatabaseCount('donations', 0);
    }
}
