<?php

namespace Tests\Feature;

use App\Models\BloodRequest;
use App\Models\DonationRecord;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccessControlAndAvailabilityTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_new_applicants_remain_pending_and_cannot_sign_in(): void
    {
        $this->post('/register', [
            'name' => 'New Donor',
            'father_name' => 'Karim Donor',
            'date_of_birth' => '1998-05-10',
            'email' => 'donor@example.test',
            'password' => 'Pass12345678',
            'password_confirmation' => 'Pass12345678',
            'requested_role' => 'public',
            'blood_group' => 'O+',
            'height_cm' => '170',
            'weight_kg' => '68',
            'city' => 'Dhaka',
            'phone' => '+8801700000001',
            'emergency_contact' => 'Karim (+8801800000001)',
            'occupation' => 'Engineer',
            'nid_no' => '1998123456789',
            'donor_opt_in' => '1',
        ])->assertRedirect('/login');

        $this->assertDatabaseHas('users', [
            'email' => 'donor@example.test',
            'father_name' => 'Karim Donor',
            'role' => 'public',
            'requested_role' => 'public',
            'account_status' => 'pending',
        ]);

        $this->post('/login', [
            'email' => 'donor@example.test',
            'password' => 'Pass12345678',
        ])->assertSessionHasErrors('email');

        $this->post('/register', [
            'name' => 'Role Escalation',
            'email' => 'attacker@example.test',
            'password' => 'Pass12345678',
            'password_confirmation' => 'Pass12345678',
            'requested_role' => 'admin',
            'blood_group' => 'O+',
            'city' => 'Dhaka',
        ])->assertSessionHasErrors('requested_role');

        $this->assertDatabaseMissing('users', ['email' => 'attacker@example.test']);
    }

    public function test_security_headers_are_set_and_authenticated_pages_are_not_cached(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('Content-Security-Policy');

        $activeUser = User::factory()->create(['role' => 'public', 'account_status' => 'active']);
        $this->actingAs($activeUser)
            ->get('/dashboard')
            ->assertOk()
            ->assertHeader('Cache-Control', 'no-store, private');
    }

    public function test_initial_admin_setup_is_one_time_and_requires_the_configured_key(): void
    {
        config(['roktodesk.setup_key' => 'a-unique-test-setup-key']);

        $this->get('/setup')->assertOk();
        $this->post('/setup', [
            'setup_key' => 'wrong-key',
            'name' => 'First Admin',
            'email' => 'admin@example.test',
            'password' => 'AdminPass1234',
            'password_confirmation' => 'AdminPass1234',
        ])->assertForbidden();

        $this->post('/setup', [
            'setup_key' => 'a-unique-test-setup-key',
            'name' => 'First Admin',
            'email' => 'admin@example.test',
            'password' => 'AdminPass1234',
            'password_confirmation' => 'AdminPass1234',
        ])->assertRedirect('/dashboard');

        $this->assertDatabaseHas('users', [
            'email' => 'admin@example.test',
            'role' => 'admin',
            'account_status' => 'active',
        ]);
        $this->get('/setup')->assertRedirect('/');
    }

    public function test_public_dashboard_counts_only_opted_in_active_donors_past_the_interval(): void
    {
        Carbon::setTestNow('2026-12-11 12:00:00');

        User::factory()->create([
            'role' => 'public',
            'account_status' => 'active',
            'blood_group' => 'O+',
            'city' => 'Dhaka',
            'donor_opt_in' => true,
            'last_donation_date' => now()->subDays(90)->toDateString(),
        ]);
        User::factory()->create([
            'role' => 'public',
            'account_status' => 'active',
            'blood_group' => 'O+',
            'city' => 'Dhaka',
            'donor_opt_in' => true,
            'last_donation_date' => now()->subDays(89)->toDateString(),
        ]);
        User::factory()->create([
            'role' => 'public',
            'account_status' => 'active',
            'blood_group' => 'O+',
            'city' => 'Dhaka',
            'donor_opt_in' => false,
        ]);
        User::factory()->create([
            'role' => 'public',
            'account_status' => 'pending',
            'blood_group' => 'O+',
            'city' => 'Dhaka',
            'donor_opt_in' => true,
        ]);
        User::factory()->create([
            'role' => 'public',
            'account_status' => 'active',
            'blood_group' => 'O+',
            'city' => 'Dhaka',
            'donor_opt_in' => true,
            'unavailable_until' => now()->addDay()->toDateString(),
        ]);

        $viewer = User::factory()->create(['role' => 'public', 'account_status' => 'active']);

        $this->actingAs($viewer)
            ->get('/dashboard')
            ->assertOk()
            ->assertViewHas('availability', fn (array $counts): bool => $counts['O+'] === 1);
    }

    public function test_request_messages_are_private_and_rendered_as_text(): void
    {
        $requester = User::factory()->create(['role' => 'public', 'account_status' => 'active']);
        $coordinator = User::factory()->create(['role' => 'coordinator', 'account_status' => 'active']);
        $outsider = User::factory()->create(['role' => 'public', 'account_status' => 'active']);
        $bloodRequest = BloodRequest::create([
            'requester_id' => $requester->id,
            'coordinator_id' => $coordinator->id,
            'blood_group' => 'A+',
            'units' => 1,
            'urgency' => 'routine',
            'city' => 'Dhaka',
            'needed_by' => now()->toDateString(),
            'status' => 'open',
        ]);

        $this->actingAs($requester)
            ->post('/requests/'.$bloodRequest->id.'/messages', ['body' => '<script>alert(1)</script>'])
            ->assertRedirect();
        $this->actingAs($coordinator)
            ->get('/requests/'.$bloodRequest->id)
            ->assertOk()
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
            ->assertDontSee('<script>alert(1)</script>', false);
        $this->actingAs($outsider)->get('/requests/'.$bloodRequest->id)->assertForbidden();
    }

    public function test_coordinator_can_claim_an_open_request_before_starting_the_private_thread(): void
    {
        $requester = User::factory()->create(['role' => 'public', 'account_status' => 'active']);
        $coordinator = User::factory()->create(['role' => 'coordinator', 'account_status' => 'active']);
        $bloodRequest = BloodRequest::create([
            'requester_id' => $requester->id,
            'blood_group' => 'A+',
            'units' => 1,
            'urgency' => 'routine',
            'city' => 'Dhaka',
            'needed_by' => now()->toDateString(),
            'status' => 'open',
        ]);

        $this->actingAs($requester)
            ->post('/requests/'.$bloodRequest->id.'/messages', ['body' => 'Is someone assigned?'])
            ->assertStatus(409);
        $this->actingAs($coordinator)->get('/requests/'.$bloodRequest->id)->assertOk();
        $this->actingAs($coordinator)->post('/requests/'.$bloodRequest->id.'/claim')->assertRedirect();
        $this->assertDatabaseHas('blood_requests', [
            'id' => $bloodRequest->id,
            'coordinator_id' => $coordinator->id,
        ]);
        $this->actingAs($coordinator)
            ->post('/requests/'.$bloodRequest->id.'/messages', ['body' => 'I can coordinate.'])
            ->assertRedirect();
    }

    public function test_profile_preferences_can_be_updated_without_changing_role(): void
    {
        $donor = User::factory()->create([
            'role' => 'public',
            'account_status' => 'active',
            'blood_group' => 'O+',
            'donor_opt_in' => false,
        ]);

        $this->actingAs($donor)->patch('/profile', [
            'blood_group' => 'A-',
            'city' => 'Dhaka',
            'donor_opt_in' => '1',
            'unavailable_until' => now()->addDays(7)->toDateString(),
            'role' => 'admin',
        ])->assertRedirect();

        $this->assertDatabaseHas('users', [
            'id' => $donor->id,
            'role' => 'public',
            'blood_group' => 'A-',
            'city' => 'Dhaka',
            'donor_opt_in' => true,
        ]);
    }

    public function test_coordinator_records_donation_date_and_updates_donor_profile(): void
    {
        Carbon::setTestNow('2026-12-11 12:00:00');
        $coordinator = User::factory()->create(['role' => 'coordinator', 'account_status' => 'active']);
        $donor = User::factory()->create([
            'role' => 'public',
            'account_status' => 'active',
            'blood_group' => 'O+',
            'donor_opt_in' => true,
        ]);

        $this->actingAs($coordinator)
            ->post('/donors/'.$donor->id.'/donations', ['donated_on' => '2026-12-10'])
            ->assertRedirect();

        $record = DonationRecord::where('donor_id', $donor->id)->firstOrFail();
        $this->assertSame('2026-12-10', $record->donated_on->toDateString());
        $this->assertSame('2026-12-10', $donor->fresh()->last_donation_date->toDateString());
    }

    public function test_public_cannot_browse_donor_directory_or_another_users_request(): void
    {
        $viewer = User::factory()->create(['role' => 'public', 'account_status' => 'active']);
        $requester = User::factory()->create(['role' => 'public', 'account_status' => 'active']);
        $bloodRequest = BloodRequest::create([
            'requester_id' => $requester->id,
            'blood_group' => 'A+',
            'units' => 1,
            'urgency' => 'routine',
            'city' => 'Dhaka',
            'needed_by' => now()->toDateString(),
            'status' => 'open',
        ]);

        $this->actingAs($viewer)->get('/donors')->assertForbidden();
        $this->actingAs($viewer)->get('/requests/'.$bloodRequest->id)->assertForbidden();
    }

    public function test_password_must_be_between_8_and_15_characters_and_locale_switches_between_bangla_and_english(): void
    {
        $this->post('/register', [
            'name' => 'Too Long Pass',
            'email' => 'longpass@example.test',
            'password' => '1234567890123456',
            'password_confirmation' => '1234567890123456',
            'requested_role' => 'public',
            'blood_group' => 'O+',
            'city' => 'Dhaka',
            'phone' => '+8801700000002',
            'emergency_contact' => 'Contact (+8801800000002)',
            'occupation' => 'Student',
            'nid_no' => '1999123456789',
        ])->assertSessionHasErrors('password');

        $this->get('/locale/bn')->assertRedirect();
        $this->get('/')->assertOk()->assertSee('প্রতিটি ফোঁটা রক্তে');

        $this->get('/locale/en')->assertRedirect();
        $this->get('/')->assertOk()->assertSee('Every drop of blood');
    }
}
