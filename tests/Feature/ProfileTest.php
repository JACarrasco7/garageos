<?php

namespace Tests\Feature;

use App\Mail\EmailChangedMail;
use App\Models\User;
use App\Support\MailDelivery;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Mail\Events\MessageSending;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use RuntimeException;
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
            ->patch('/profile', [
                'name' => 'Test User',
                'email' => 'test@example.com',
                'current_password' => 'password',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $user->refresh();

        $this->assertSame('Test User', $user->name);
        $this->assertSame('test@example.com', $user->email);
        $this->assertNull($user->email_verified_at);
    }

    public function test_email_verification_status_is_unchanged_when_the_email_address_is_unchanged(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->patch('/profile', [
                'name' => 'Test User',
                'email' => $user->email,
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $this->assertNotNull($user->refresh()->email_verified_at);
    }

    public function test_email_change_requires_current_password(): void
    {
        Notification::fake();
        Mail::fake();

        $user = User::factory()->create(['email' => 'viejo@example.com']);

        $this->actingAs($user)
            ->patch('/profile', [
                'name' => $user->name,
                'email' => 'nuevo@example.com',
            ])
            ->assertSessionHasErrors('current_password');

        $this->actingAs($user)
            ->patch('/profile', [
                'name' => $user->name,
                'email' => 'nuevo@example.com',
                'current_password' => 'incorrecta',
            ])
            ->assertSessionHasErrors('current_password');

        $user->refresh();

        $this->assertSame('viejo@example.com', $user->email);
        $this->assertNotNull($user->email_verified_at);
        Notification::assertNothingSent();
        Mail::assertNothingSent();
    }

    public function test_email_change_with_password_verifies_new_address_and_warns_old_one(): void
    {
        Notification::fake();
        Mail::fake();

        $user = User::factory()->create(['email' => 'viejo@example.com']);

        $this->actingAs($user)
            ->patch('/profile', [
                'name' => $user->name,
                'email' => 'nuevo@example.com',
                'current_password' => 'password',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $user->refresh();

        $this->assertSame('nuevo@example.com', $user->email);
        $this->assertNull($user->email_verified_at);

        Notification::assertSentTo($user, VerifyEmail::class);
        Mail::assertSent(EmailChangedMail::class, fn (EmailChangedMail $mail) => $mail->hasTo('viejo@example.com'));
    }

    public function test_email_change_does_not_fail_when_mail_provider_fails(): void
    {
        Notification::fake();
        Event::listen(MessageSending::class, fn () => throw new RuntimeException('SMTP caído'));

        $user = User::factory()->create(['email' => 'viejo@example.com']);

        $this->actingAs($user)
            ->patch('/profile', [
                'name' => $user->name,
                'email' => 'nuevo@example.com',
                'current_password' => 'password',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile')
            ->assertSessionHas('error', MailDelivery::FAILURE_MESSAGE);

        $user->refresh();

        $this->assertSame('nuevo@example.com', $user->email);
        $this->assertNull($user->email_verified_at);
    }
}
