<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AccountFlowsTest extends TestCase
{
    use RefreshDatabase;

    public function test_auth_pages_use_the_classic_toggle_layout(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('auth-container')
            ->assertSee('auth.js')
            ->assertSee('data-signup-url=', false)
            ->assertSee('Forgot Password?')
            ->assertSee('href="'.route('password.help').'"', false);

        $this->get('/forgot-password')
            ->assertOk()
            ->assertSee('Recovery code')
            ->assertSee('name="username"', false)
            ->assertSee('name="recovery_code"', false)
            ->assertSee('name="new_password"', false)
            ->assertSee('Back to Log In')
            ->assertDontSee('contact the site owner');

        $this->withSession(['status' => 'Account created. You can log in now.'])
            ->get('/login')
            ->assertOk()
            ->assertSee('status-popup')
            ->assertSee('Account created. You can log in now.');

        $this->get('/signup')
            ->assertOk()
            ->assertSee('auth-container active', false)
            ->assertSee('password_confirmation');
    }

    public function test_dashboard_shows_account_overview(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/dashboard')
            ->assertOk()
            ->assertSee('Welcome back, '.$user->username)
            ->assertSee('Saved Riot IDs')
            ->assertSee('Security');
    }

    public function test_login_attempts_are_rate_limited(): void
    {
        for ($attempt = 0; $attempt < 10; $attempt++) {
            $this->post('/login', ['username' => 'nobody', 'password' => 'wrong-password'])
                ->assertSessionHasErrors('username');
        }

        $this->post('/login', ['username' => 'nobody', 'password' => 'wrong-password'])
            ->assertStatus(429);
    }

    public function test_profile_save_does_not_show_a_success_popup(): void
    {
        $user = User::factory()->create();
        $newUsername = 'updated-'.$user->id;

        $this->actingAs($user)->from('/profile')->followingRedirects()->put('/profile', [
            'username' => $newUsername,
        ])->assertOk()
            ->assertDontSee('status-popup')
            ->assertDontSee('Profile saved.');

        $this->assertDatabaseHas('users', ['id' => $user->id, 'username' => $newUsername]);
    }

    public function test_settings_no_longer_expose_dark_mode(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/settings')
            ->assertOk()
            ->assertSee('Account recovery')
            ->assertDontSee('Dark mode')
            ->assertDontSee('switch-track')
            ->assertDontSee('settings.js');

        $this->actingAs($user)->put('/settings', ['dark_mode' => '1'])->assertStatus(405);
    }

    public function test_riot_id_form_accepts_full_id_and_builds_tracker_link(): void
    {
        $user = User::factory()->create();
        config(['services.ugilabs.key' => 'UGI-test-key']);
        Http::fake();

        $this->actingAs($user)->post('/riot-accounts', [
            'riot_id' => 'blubrrymochiiii#blu',
            'region' => 'AP',
        ])->assertRedirect()->assertSessionHasNoErrors()->assertSessionMissing('status');

        $this->assertDatabaseHas('riot_accounts', [
            'user_id' => $user->id,
            'game_name' => 'blubrrymochiiii',
            'tagline' => 'blu',
            'rank' => null,
        ]);

        $this->actingAs($user)->get('/riot-accounts')
            ->assertOk()
            ->assertSee('blubrrymochiiii#blu')
            ->assertSee('Current Rating: Not set')
            ->assertSee('Refresh Rank')
            ->assertDontSee('draggable="true"', false)
            ->assertDontSee('Move up')
            ->assertDontSee('Move down')
            ->assertDontSee('Rank (optional)')
            ->assertDontSee('Update Rank')
            ->assertSee(
                'href="https://tracker.gg/valorant/profile/riot/blubrrymochiiii%23blu/overview"',
                false,
            );

        Http::assertNothingSent();
    }

    public function test_new_riot_accounts_are_added_to_the_top(): void
    {
        $user = User::factory()->create();
        $user->riotAccounts()->create([
            'game_name' => 'ExistingPlayer',
            'tagline' => 'AP1',
            'region' => 'AP',
            'sort_order' => 0,
        ]);
        config(['services.ugilabs.key' => null]);
        Http::fake();

        $this->actingAs($user)->post('/riot-accounts', [
            'riot_id' => 'NewPlayer#AP2',
            'region' => 'AP',
        ])->assertRedirect();

        $this->assertDatabaseHas('riot_accounts', ['game_name' => 'NewPlayer', 'sort_order' => 0]);
        $this->assertDatabaseHas('riot_accounts', ['game_name' => 'ExistingPlayer', 'sort_order' => 1]);
        $this->actingAs($user)->get('/riot-accounts')
            ->assertOk()
            ->assertSeeInOrder(['NewPlayer#AP2', 'ExistingPlayer#AP1'])
            ->assertSee('draggable="true"', false)
            ->assertSee('Drag cards up or down to reorder.')
            ->assertDontSee('Alt+Arrow');
        Http::assertNothingSent();
    }

    public function test_riot_accounts_can_be_drag_reordered_and_order_is_saved(): void
    {
        $user = User::factory()->create();
        $first = $user->riotAccounts()->create([
            'game_name' => 'FirstPlayer',
            'tagline' => 'AP1',
            'region' => 'AP',
            'sort_order' => 0,
        ]);
        $second = $user->riotAccounts()->create([
            'game_name' => 'SecondPlayer',
            'tagline' => 'AP2',
            'region' => 'AP',
            'sort_order' => 1,
        ]);
        $third = $user->riotAccounts()->create([
            'game_name' => 'ThirdPlayer',
            'tagline' => 'AP3',
            'region' => 'AP',
            'sort_order' => 2,
        ]);
        config(['services.ugilabs.key' => null]);
        Http::fake();

        $this->actingAs($user)->get('/riot-accounts')
            ->assertOk()
            ->assertSeeInOrder(['FirstPlayer#AP1', 'SecondPlayer#AP2', 'ThirdPlayer#AP3'])
            ->assertSee('draggable="true"', false)
            ->assertDontSee('Move up')
            ->assertDontSee('Move down');

        $this->actingAs($user)->postJson('/riot-accounts/reorder', [
            'order' => [$first->id, $third->id, $second->id],
        ])->assertOk();
        $this->assertDatabaseHas('riot_accounts', ['id' => $first->id, 'sort_order' => 0]);
        $this->assertDatabaseHas('riot_accounts', ['id' => $third->id, 'sort_order' => 1]);
        $this->assertDatabaseHas('riot_accounts', ['id' => $second->id, 'sort_order' => 2]);
        $this->actingAs($user)->get('/riot-accounts')
            ->assertOk()
            ->assertSeeInOrder(['FirstPlayer#AP1', 'ThirdPlayer#AP3', 'SecondPlayer#AP2']);

        $this->actingAs($user)->postJson('/riot-accounts/reorder', [
            'order' => [$first->id, $second->id, $third->id],
        ])->assertOk();
        $this->assertDatabaseHas('riot_accounts', ['id' => $first->id, 'sort_order' => 0]);
        $this->assertDatabaseHas('riot_accounts', ['id' => $second->id, 'sort_order' => 1]);
        $this->assertDatabaseHas('riot_accounts', ['id' => $third->id, 'sort_order' => 2]);
        Http::assertNothingSent();
    }

    public function test_users_cannot_reorder_another_users_riot_account(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $account = $owner->riotAccounts()->create([
            'game_name' => 'Player',
            'tagline' => 'AP1',
            'region' => 'AP',
            'sort_order' => 0,
        ]);

        $this->actingAs($otherUser)
            ->postJson('/riot-accounts/reorder', ['order' => [$account->id]])
            ->assertUnprocessable();

        $this->assertDatabaseHas('riot_accounts', ['id' => $account->id, 'sort_order' => 0]);
    }

    public function test_rank_refresh_is_manual_and_persists_result_until_next_refresh(): void
    {
        $user = User::factory()->create();
        $account = $user->riotAccounts()->create([
            'game_name' => 'blubrrymochiiii',
            'tagline' => 'blu',
            'region' => 'AP',
        ]);
        config(['services.ugilabs.key' => 'UGI-test-key']);
        Http::fake([
            'https://api.ugilabs.com/v1/rank/ap/blubrrymochiiii/blu' => Http::sequence()
                ->push(['status' => 200, 'data' => ['current_data' => ['currenttierpatched' => 'Ascendant 1']]])
                ->push(['status' => 200, 'data' => ['current_data' => ['currenttierpatched' => 'Immortal 1']]]),
        ]);

        $this->actingAs($user)->get('/riot-accounts')
            ->assertOk()
            ->assertSee('Current Rating: Not set');
        Http::assertNothingSent();

        $this->actingAs($user)->post('/riot-accounts/'.$account->id.'/refresh-rank')
            ->assertRedirect()
            ->assertSessionMissing('rank_status');

        $this->assertDatabaseHas('riot_accounts', ['id' => $account->id, 'rank' => 'Ascendant 1']);
        Http::assertSentCount(1);
        Http::assertSent(fn ($request): bool => $request->url() === 'https://api.ugilabs.com/v1/rank/ap/blubrrymochiiii/blu'
            && $request->hasHeader('Authorization', 'Bearer UGI-test-key')
        );

        $this->actingAs($user)->get('/riot-accounts')
            ->assertOk()
            ->assertSee('Current Rating: Ascendant 1')
            ->assertDontSee('Current Rating refreshed.')
            ->assertDontSee('Refresh available in 5 minutes');

        $this->actingAs($user)->post('/riot-accounts/'.$account->id.'/refresh-rank')
            ->assertRedirect()
            ->assertSessionMissing('rank_status');
        Http::assertSentCount(2);
        $this->assertDatabaseHas('riot_accounts', ['id' => $account->id, 'rank' => 'Immortal 1']);

        $this->actingAs($user)->get('/riot-accounts')
            ->assertOk()
            ->assertSee('Current Rating: Immortal 1')
            ->assertDontSee('Refresh available in 5 minutes');
    }

    public function test_riot_rank_reports_missing_api_key_without_making_a_request(): void
    {
        $user = User::factory()->create();
        $user->riotAccounts()->create([
            'game_name' => 'Player',
            'tagline' => 'AP1',
            'region' => 'AP',
        ]);
        config(['services.ugilabs.key' => null]);
        Http::fake();

        $this->actingAs($user)->get('/riot-accounts')
            ->assertOk()
            ->assertSee('Current Rating: Not set');

        Http::assertNothingSent();

        $this->actingAs($user)->post('/riot-accounts/'.$user->riotAccounts()->firstOrFail()->id.'/refresh-rank')
            ->assertRedirect()
            ->assertSessionHas('rank_error', 'UGILABS_API_KEY is not configured');

        Http::assertNothingSent();
    }

    public function test_riot_rank_surfaces_api_errors_instead_of_a_stale_value(): void
    {
        $user = User::factory()->create();
        $user->riotAccounts()->create([
            'game_name' => 'Player',
            'tagline' => 'AP1',
            'region' => 'AP',
        ]);
        config(['services.ugilabs.key' => 'UGI-test-key']);
        Http::fake([
            'https://api.ugilabs.com/v1/rank/ap/Player/AP1' => Http::response([
                'status' => 401,
                'code' => 'api_key_invalid',
            ], 401),
        ]);

        $this->actingAs($user)->post('/riot-accounts/'.$user->riotAccounts()->firstOrFail()->id.'/refresh-rank')
            ->assertRedirect()
            ->assertSessionHas('rank_error', 'Rank API error: api_key_invalid');

        $this->assertDatabaseHas('riot_accounts', [
            'user_id' => $user->id,
            'rank' => null,
        ]);
    }

    public function test_signup_hashes_password_and_login_records_activity(): void
    {
        $this->post('/signup', [
            'username' => 'PlayerOne',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ])->assertRedirect('/recovery-code')
            ->assertSessionHas('recovery_code');

        $user = User::where('username', 'playerone')->firstOrFail();
        $this->assertTrue(Hash::check('secret123', $user->password_hash));
        $this->assertNotSame('secret123', $user->password_hash);
        $recoveryCode = Crypt::decryptString(session('recovery_code'));
        $this->assertTrue(Hash::check($recoveryCode, $user->recovery_code_hash));

        $this->get('/recovery-code')->assertOk()->assertSee($recoveryCode);

        $this->post('/login', ['username' => 'PLAYERONE', 'password' => 'secret123'])
            ->assertRedirect('/dashboard');
        $this->assertDatabaseHas('login_logs', ['user_id' => $user->id]);
    }

    public function test_riot_accounts_are_private_and_admin_route_is_protected(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $riotAccount = $owner->riotAccounts()->create([
            'game_name' => 'Player',
            'tagline' => 'AP1',
            'region' => 'AP',
        ]);

        $this->actingAs($owner)->post('/riot-accounts', [
            'riot_id' => 'SecondPlayer#AP2',
            'region' => 'AP',
        ])->assertRedirect()->assertSessionMissing('status');
        $this->assertDatabaseHas('riot_accounts', ['user_id' => $owner->id, 'game_name' => 'SecondPlayer']);

        $this->post('/riot-accounts', [
            'riot_id' => 'Player#AP1',
            'region' => 'AP',
        ])->assertSessionHasErrors('game_name');

        $this->actingAs($otherUser)
            ->delete('/riot-accounts/'.$riotAccount->id)
            ->assertNotFound();
        $this->actingAs($otherUser)
            ->post('/riot-accounts/'.$riotAccount->id.'/refresh-rank')
            ->assertNotFound();
        $this->assertDatabaseHas('riot_accounts', ['id' => $riotAccount->id]);

        $this->get('/admin')->assertForbidden();
    }

    public function test_removing_riot_id_uses_the_dark_status_popup(): void
    {
        $user = User::factory()->create();
        $riotAccount = $user->riotAccounts()->create([
            'game_name' => 'Player',
            'tagline' => 'AP1',
            'region' => 'AP',
        ]);

        $this->actingAs($user)
            ->delete(route('riot.destroy', $riotAccount))
            ->assertRedirect()
            ->assertSessionHas('status', 'Riot ID removed.')
            ->assertSessionHas('status_theme', 'dark');

        $this->get(route('riot.index'))
            ->assertOk()
            ->assertSee('status-overlay-dark');
    }

    public function test_admin_can_view_activity_but_never_password_hashes(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $user = User::factory()->create();
        $user->loginLogs()->create([
            'ip_address' => '127.0.0.1',
            'user_agent' => 'Feature Test Browser',
            'logged_at' => now(),
        ]);

        $this->actingAs($admin)->get('/admin')
            ->assertOk()
            ->assertSee($user->username)
            ->assertSee('Feature Test Browser')
            ->assertDontSee($user->password_hash);
    }
}
