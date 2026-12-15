<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PasswordRecoveryFlowsTest extends TestCase
{
    use RefreshDatabase;

    public function test_recovery_code_resets_password_once_and_is_rotated(): void
    {
        $user = User::factory()->create(['password_hash' => Hash::make('old-password')]);
        $recoveryCode = $user->issueRecoveryCode();
        $this->assertNotSame($recoveryCode, $user->recovery_code_hash);

        $this->post('/forgot-password', [
            'username' => $user->username,
            'recovery_code' => 'WRONG-CODE',
            'new_password' => 'new-password',
            'new_password_confirmation' => 'new-password',
        ])->assertRedirect('/forgot-password')
            ->assertSessionHasErrors('recovery')
            ->assertSessionMissing('_old_input.recovery_code');

        $this->assertTrue(Hash::check('old-password', $user->fresh()->password_hash));

        $this->post('/forgot-password', [
            'username' => strtoupper($user->username),
            'recovery_code' => $recoveryCode,
            'new_password' => 'new-password',
            'new_password_confirmation' => 'new-password',
        ])->assertRedirect('/recovery-code')
            ->assertSessionHas('recovery_code');

        $newRecoveryCode = Crypt::decryptString(session('recovery_code'));
        $user->refresh();
        $this->assertTrue(Hash::check('new-password', $user->password_hash));
        $this->assertTrue(Hash::check($newRecoveryCode, $user->recovery_code_hash));
        $this->assertFalse($user->hasValidRecoveryCode($recoveryCode));
        $this->assertArrayNotHasKey('recovery_code_hash', $user->toArray());

        $this->get('/recovery-code')
            ->assertOk()
            ->assertSee($newRecoveryCode)
            ->assertHeader('Cache-Control', 'no-store, private');
        $this->get('/recovery-code')->assertNotFound();

        $response = $this->post('/forgot-password', [
            'username' => $user->username,
            'recovery_code' => $recoveryCode,
            'new_password' => 'another-password',
            'new_password_confirmation' => 'another-password',
        ]);
        $response->assertSessionHasErrors('recovery');
        $this->assertTrue(Hash::check('new-password', $user->fresh()->password_hash));
    }

    public function test_admin_can_issue_a_new_hashed_recovery_code_but_non_admin_cannot(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $owner = User::factory()->create();
        $oldCode = $owner->issueRecoveryCode();

        $this->actingAs($owner)
            ->post('/admin/users/'.$owner->id.'/recovery-code')
            ->assertForbidden();

        $response = $this->actingAs($admin)
            ->post('/admin/users/'.$owner->id.'/recovery-code')
            ->assertRedirect('/admin')
            ->assertSessionHas('issued_recovery_code');

        $issuedCode = Crypt::decryptString(session('issued_recovery_code'));
        $owner->refresh();
        $this->assertNotSame($issuedCode, $owner->recovery_code_hash);
        $this->assertTrue($owner->hasValidRecoveryCode($issuedCode));
        $this->assertFalse($owner->hasValidRecoveryCode($oldCode));

        $this->actingAs($admin)->get('/admin')
            ->assertOk()
            ->assertSee($owner->username)
            ->assertSee($issuedCode)
            ->assertHeader('Cache-Control', 'no-store, private');
        $this->actingAs($admin)->get('/admin')
            ->assertOk()
            ->assertDontSee($issuedCode);
    }
}
