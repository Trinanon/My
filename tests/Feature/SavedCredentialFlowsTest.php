<?php

namespace Tests\Feature;

use App\Models\SavedCredential;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SavedCredentialFlowsTest extends TestCase
{
    use RefreshDatabase;

    public function test_credentials_are_encrypted_masked_and_show_a_copyable_riot_id(): void
    {
        $user = User::factory()->create();
        $password = 'private-password-value';

        $this->actingAs($user)->post('/saved-ids', [
            'login_id' => 'player@example.com',
            'riot_id' => 'Player#AP1',
            'password' => $password,
        ])->assertRedirect();

        $credential = DB::table('saved_credentials')->where('login_id', 'player@example.com')->first();
        $this->assertNotSame($password, $credential->password);
        $this->assertStringNotContainsString($password, $credential->password);
        $this->assertSame($password, SavedCredential::query()->firstOrFail()->password);

        $this->actingAs($user)->get('/saved-ids')
            ->assertOk()
            ->assertSee('player@example.com')
            ->assertSee('Player#AP1')
            ->assertSee('<h2>player@example.com</h2>', false)
            ->assertDontSee('ID: player@example.com')
            ->assertDontSee('<label for="riot-id-', false)
            ->assertSee('aria-label="Name#Tag"', false)
            ->assertSee('••••••••')
            ->assertSee('readonly', false)
            ->assertSee('Copy')
            ->assertSee('Edit')
            ->assertSee('Show Password')
            ->assertSee('data-login-id="player@example.com"', false)
            ->assertSee('data-revealed-view', false)
            ->assertSee('data-copy-saved-id', false)
            ->assertSee('data-copy-saved-password', false)
            ->assertSee('aria-label="Copy ID">Copy</button>', false)
            ->assertSee('aria-label="Copy Password">Copy</button>', false)
            ->assertSee('Confirm your website password')
            ->assertDontSee($password)
            ->assertSee('type="password"', false);
    }

    public function test_riot_id_is_optional_for_saved_credentials(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/saved-ids', [
            'login_id' => 'player@example.com',
            'password' => 'private-password-value',
        ])->assertRedirect();

        $this->assertDatabaseHas('saved_credentials', [
            'user_id' => $user->id,
            'login_id' => 'player@example.com',
            'riot_id' => null,
        ]);

        $this->actingAs($user)->get('/saved-ids')
            ->assertOk()
            ->assertSee('Add another ID to enable drag reordering.')
            ->assertSee('<h2>player@example.com</h2>', false)
            ->assertDontSee('draggable="true"', false);
    }

    public function test_saved_credentials_can_be_edited_without_replacing_a_blank_password(): void
    {
        $user = User::factory()->create();
        $credential = $user->savedCredentials()->create([
            'login_id' => 'old@example.com',
            'riot_id' => 'Old#AP1',
            'password' => 'existing-password',
        ]);

        $this->actingAs($user)->get('/saved-ids/'.$credential->id.'/edit')
            ->assertOk()
            ->assertSee('Edit Saved ID')
            ->assertSee('old@example.com')
            ->assertDontSee('existing-password');

        $this->actingAs($user)->put('/saved-ids/'.$credential->id, [
            'login_id' => 'new@example.com',
            'riot_id' => '',
            'password' => '',
        ])->assertRedirect();

        $credential->refresh();
        $this->assertSame('new@example.com', $credential->login_id);
        $this->assertNull($credential->riot_id);
        $this->assertSame('existing-password', $credential->password);
    }

    public function test_password_reveal_requires_the_web_account_password(): void
    {
        $user = User::factory()->create();
        $user->update(['password_hash' => Hash::make('website-password')]);
        $credential = $user->savedCredentials()->create([
            'login_id' => 'player@example.com',
            'password' => 'riot-password',
        ]);

        $this->actingAs($user)->postJson('/saved-ids/'.$credential->id.'/reveal', [
            'confirmation_password' => 'wrong-password',
        ])->assertUnprocessable()
            ->assertDontSee('riot-password');

        $this->actingAs($user)->postJson('/saved-ids/'.$credential->id.'/reveal', [
            'confirmation_password' => 'website-password',
        ])->assertOk()
            ->assertJson(['password' => 'riot-password'])
            ->assertHeader('Cache-Control', 'no-store, private');
    }

    public function test_saved_credentials_can_be_reordered_and_other_users_cannot_change_them(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $first = $owner->savedCredentials()->create([
            'login_id' => 'first@example.com',
            'riot_id' => 'First#AP1',
            'password' => 'first-password',
            'sort_order' => 0,
        ]);
        $second = $owner->savedCredentials()->create([
            'login_id' => 'second@example.com',
            'riot_id' => 'Second#AP2',
            'password' => 'second-password',
            'sort_order' => 1,
        ]);

        $this->actingAs($owner)->postJson('/saved-ids/reorder', [
            'order' => [$second->id, $first->id],
        ])->assertOk();

        $this->actingAs($owner)->get('/saved-ids')
            ->assertOk()
            ->assertSeeInOrder(['Second#AP2', 'First#AP1'])
            ->assertSee('draggable="true"', false);

        $this->actingAs($otherUser)
            ->postJson('/saved-ids/reorder', ['order' => [$second->id, $first->id]])
            ->assertUnprocessable();
        $this->actingAs($otherUser)
            ->delete('/saved-ids/'.$second->id)
            ->assertNotFound();
        $this->actingAs($otherUser)
            ->postJson('/saved-ids/'.$second->id.'/reveal', [
                'confirmation_password' => 'password',
            ])
            ->assertNotFound();

        $this->assertDatabaseHas('saved_credentials', [
            'id' => $second->id,
            'sort_order' => 0,
        ]);
    }
}
