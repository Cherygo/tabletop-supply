<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_reset_link_sends_a_notification_without_disclosing_account_existence(): void
    {
        Notification::fake();
        $user = User::factory()->create(['email' => 'player@example.test']);
        $known = $this->from(route('password.request'))->post(route('password.email'), ['email' => 'PLAYER@EXAMPLE.TEST']);
        $known->assertRedirect(route('password.request'))->assertSessionHas('status', 'If an account matches that email, a password reset link has been sent.');
        Notification::assertSentTo($user, ResetPassword::class);
        $this->from(route('password.request'))->post(route('password.email'), ['email' => 'missing@example.test'])->assertSessionHas('status', 'If an account matches that email, a password reset link has been sent.');
        Notification::assertCount(1);
    }

    public function test_valid_token_accepts_eight_characters_rotates_remember_token_and_removes_sessions(): void
    {
        $user = User::factory()->create(['password' => 'original-demo123', 'remember_token' => 'original']);
        DB::table('sessions')->insert(['id' => 'old-session', 'user_id' => $user->id, 'payload' => 'old', 'last_activity' => time()]);
        $token = Password::createToken($user);
        $payload = ['email' => $user->email, 'token' => $token, 'password' => 'demo1234', 'password_confirmation' => 'demo1234'];
        $this->post(route('password.store'), $payload)->assertRedirect(route('login'));
        $this->assertTrue(Hash::check('demo1234', $user->fresh()->password));
        $this->assertNotSame('original', $user->fresh()->remember_token);
        $this->assertDatabaseMissing('sessions', ['user_id' => $user->id]);
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => $user->email]);
        $this->post(route('password.store'), $payload)->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_reset_rejects_seven_characters_without_consuming_the_token(): void
    {
        $user = User::factory()->create(['password' => 'original-demo123']);
        $token = Password::createToken($user);
        $this->post(route('password.store'), ['email' => $user->email, 'token' => $token, 'password' => 'demo123', 'password_confirmation' => 'demo123'])->assertSessionHasErrors('password');
        $this->assertTrue(Hash::check('original-demo123', $user->fresh()->password));
        $this->assertTrue(Password::tokenExists($user, $token));
        $this->assertGuest();
    }

    public function test_invalid_expired_and_foreign_tokens_cannot_reset_password(): void
    {
        $owner = User::factory()->create(['password' => 'original-demo123']);
        $other = User::factory()->create(['password' => 'original-demo123']);
        $token = Password::createToken($owner);
        $payload = ['email' => $other->email, 'token' => $token, 'password' => 'replacement-demo123', 'password_confirmation' => 'replacement-demo123'];
        $this->post(route('password.store'), $payload)->assertSessionHasErrors('email');
        $payload['email'] = $owner->email;
        $this->travel(61)->minutes();
        $this->post(route('password.store'), $payload)->assertSessionHasErrors('email');
        $this->assertTrue(Hash::check('original-demo123', $owner->fresh()->password));
        $this->travelBack();
    }
}
