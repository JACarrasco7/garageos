<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PasswordUpdateTest extends TestCase
{
    use RefreshDatabase;

    public function test_password_can_be_updated(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->from('/profile')
            ->put('/password', [
                'current_password' => 'password',
                'password' => 'new-password',
                'password_confirmation' => 'new-password',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $this->assertTrue(Hash::check('new-password', $user->refresh()->password));
    }

    public function test_correct_password_must_be_provided_to_update_password(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->from('/profile')
            ->put('/password', [
                'current_password' => 'wrong-password',
                'password' => 'new-password',
                'password_confirmation' => 'new-password',
            ]);

        $response
            ->assertSessionHasErrors('current_password')
            ->assertRedirect('/profile');
    }

    public function test_changing_password_closes_other_sessions_and_keeps_current_plus_invalidates_remember_me(): void
    {
        config()->set('session.driver', 'database');

        $user = User::factory()->create();
        $user->forceFill(['remember_token' => 'token-viejo'])->save();
        $otherUser = User::factory()->create();
        $this->actingAs($user);

        DB::table('sessions')->insert([
            ['id' => 'sesion-otra-1', 'user_id' => $user->id, 'ip_address' => '10.0.0.1', 'user_agent' => 'navegador', 'payload' => '', 'last_activity' => time()],
            ['id' => 'sesion-otra-2', 'user_id' => $user->id, 'ip_address' => '10.0.0.2', 'user_agent' => 'movil', 'payload' => '', 'last_activity' => time()],
            ['id' => 'sesion-ajena', 'user_id' => $otherUser->id, 'ip_address' => '10.0.0.3', 'user_agent' => 'ajeno', 'payload' => '', 'last_activity' => time()],
        ]);

        $this->from('/profile')
            ->put('/password', [
                'current_password' => 'password',
                'password' => 'nueva-password',
                'password_confirmation' => 'nueva-password',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $currentSessionId = session()->getId();

        expect(DB::table('sessions')->whereIn('id', ['sesion-otra-1', 'sesion-otra-2'])->count())->toBe(0)
            ->and(DB::table('sessions')->where('id', 'sesion-ajena')->exists())->toBeTrue()
            ->and(DB::table('sessions')->where('id', $currentSessionId)->where('user_id', $user->id)->exists())->toBeTrue()
            ->and($user->fresh()->remember_token)->not->toBe('token-viejo')
            ->and(Hash::check('nueva-password', $user->fresh()->password))->toBeTrue();

        $this->assertAuthenticatedAs($user);
    }

    public function test_failed_password_change_does_not_close_other_sessions(): void
    {
        config()->set('session.driver', 'database');

        $user = User::factory()->create();
        $user->forceFill(['remember_token' => 'token-viejo'])->save();
        $this->actingAs($user);

        DB::table('sessions')->insert([
            ['id' => 'sesion-otra', 'user_id' => $user->id, 'ip_address' => '10.0.0.1', 'user_agent' => 'navegador', 'payload' => '', 'last_activity' => time()],
        ]);

        $this->from('/profile')
            ->put('/password', [
                'current_password' => 'wrong-password',
                'password' => 'nueva-password',
                'password_confirmation' => 'nueva-password',
            ])
            ->assertSessionHasErrors('current_password');

        expect(DB::table('sessions')->where('id', 'sesion-otra')->exists())->toBeTrue()
            ->and($user->fresh()->remember_token)->toBe('token-viejo');
    }

    public function test_changing_password_works_when_sessions_are_not_stored_in_database(): void
    {
        config()->set('session.driver', 'array');

        $user = User::factory()->create();

        $this->actingAs($user)
            ->from('/profile')
            ->put('/password', [
                'current_password' => 'password',
                'password' => 'nueva-password',
                'password_confirmation' => 'nueva-password',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        expect(Hash::check('nueva-password', $user->fresh()->password))->toBeTrue();
    }

    public function test_changing_password_reissues_remember_cookie_for_current_device_and_invalidates_old_ones(): void
    {
        $user = User::factory()->create();
        $user->forceFill(['remember_token' => 'token-viejo'])->save();
        $guard = Auth::guard('web');
        $cookieName = $guard->getRecallerName();
        $oldRecaller = $user->id.'|token-viejo|'.$guard->hashPasswordForCookie($user->password);

        $response = $this->actingAs($user)
            ->withCookie($cookieName, $oldRecaller)
            ->from('/profile')
            ->put('/password', [
                'current_password' => 'password',
                'password' => 'nueva-password',
                'password_confirmation' => 'nueva-password',
            ]);

        $response->assertSessionHasNoErrors()->assertRedirect('/profile');

        $fresh = $user->fresh();
        $newRecaller = $response->getCookie($cookieName)?->getValue();

        expect($fresh->remember_token)->not->toBe('token-viejo')
            ->and($newRecaller)->toBe($fresh->id.'|'.$fresh->remember_token.'|'.$guard->hashPasswordForCookie($fresh->password));

        $this->app['auth']->forgetGuards();
        $this->flushSession();
        $this->withCookie($cookieName, $oldRecaller)->get('/profile')->assertRedirect(route('login'));

        $this->app['auth']->forgetGuards();
        $this->flushSession();
        $this->withCookie($cookieName, $newRecaller)->get('/profile')->assertOk();
    }

    public function test_changing_password_does_not_reissue_remember_cookie_when_request_did_not_carry_it(): void
    {
        $user = User::factory()->create();
        $user->forceFill(['remember_token' => 'token-viejo'])->save();
        $cookieName = Auth::guard('web')->getRecallerName();

        $response = $this->actingAs($user)
            ->from('/profile')
            ->put('/password', [
                'current_password' => 'password',
                'password' => 'nueva-password',
                'password_confirmation' => 'nueva-password',
            ]);

        $response->assertSessionHasNoErrors()
            ->assertRedirect('/profile')
            ->assertCookieMissing($cookieName);

        expect($user->fresh()->remember_token)->not->toBe('token-viejo');
    }
}
