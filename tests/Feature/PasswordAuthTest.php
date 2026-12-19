<?php

namespace Tests\Feature;

use App\Mail\OtpMail;
use App\Models\User;
use App\Services\OtpService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class PasswordAuthTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function new_user_cannot_register_via_password_directly()
    {
        $response = $this->postJson(route('login.password'), [
            'email' => 'newuser@example.com',
            'password' => 'password123',
        ]);

        $response->assertStatus(400);
        $response->assertJson([
            'success' => false,
            'error' => 'Invalid email or password.',
        ]);

        $this->assertDatabaseMissing('users', [
            'email' => 'newuser@example.com',
        ]);

        $this->assertFalse(auth()->check());
    }

    /** @test */
    public function user_can_verify_otp_and_then_set_password()
    {
        Mail::fake();

        $response = $this->postJson('/otp/request', [
            'email' => 'otpuser@example.com',
        ]);
        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
        ]);

        $this->assertDatabaseHas('otp_codes', [
            'email' => 'otpuser@example.com',
        ]);

        $otpRecord = \App\Models\OtpCode::where('email', 'otpuser@example.com')->first();
        $this->assertNotNull($otpRecord);
        $this->assertTrue(
            str_starts_with((string) $otpRecord->otp, '$2y$')
            || str_starts_with((string) $otpRecord->otp, '$2a$')
        );

        $plainOtp = null;
        Mail::assertSent(OtpMail::class, function (OtpMail $mail) use (&$plainOtp) {
            $plainOtp = $mail->otp;
            return true;
        });
        $this->assertNotEmpty($plainOtp);

        $response = $this->postJson('/otp/verify', [
            'email' => 'otpuser@example.com',
            'otp' => $plainOtp,
        ]);

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'has_password' => false,
        ]);

        $this->assertTrue(auth()->check());
        $user = auth()->user();
        $this->assertEquals('otpuser@example.com', $user->email);
        $this->assertEmpty($user->password);

        $response = $this->actingAs($user)->postJson(route('profile.update'), [
            'password' => 'securepassword123',
        ]);

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
        ]);

        $user->refresh();
        $this->assertTrue(Hash::check('securepassword123', $user->password));
    }

    /** @test */
    public function existing_user_with_password_can_login()
    {
        User::factory()->create([
            'email' => 'existing@example.com',
            'password' => bcrypt('secret123'),
        ]);

        $response = $this->postJson(route('login.password'), [
            'email' => 'existing@example.com',
            'password' => 'secret123',
        ]);

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'redirect' => route('home'),
        ]);

        $this->assertTrue(auth()->check());
    }

    /** @test */
    public function user_cannot_login_with_incorrect_password()
    {
        User::factory()->create([
            'email' => 'existing@example.com',
            'password' => bcrypt('secret123'),
        ]);

        $response = $this->postJson(route('login.password'), [
            'email' => 'existing@example.com',
            'password' => 'wrongpassword',
        ]);

        $response->assertStatus(400);
        $response->assertJson([
            'success' => false,
            'error' => 'Invalid email or password.',
        ]);

        $this->assertFalse(auth()->check());
    }

    /** @test */
    public function user_without_password_cannot_login_via_password()
    {
        User::factory()->create([
            'email' => 'otpuser@example.com',
            'password' => '',
        ]);

        $response = $this->postJson(route('login.password'), [
            'email' => 'otpuser@example.com',
            'password' => 'somepassword',
        ]);

        $response->assertStatus(400);
        $response->assertJson([
            'success' => false,
            'error' => 'Invalid email or password.',
        ]);

        $this->assertFalse(auth()->check());
    }

    /** @test */
    public function logged_in_user_can_set_password_in_profile()
    {
        $user = User::factory()->create([
            'email' => 'profileuser@example.com',
            'password' => '',
        ]);

        $response = $this->actingAs($user)->post(route('profile.update'), [
            'display_name' => 'Profile User',
            'password' => 'newpassword123',
        ]);

        $response->assertStatus(302);

        $user->refresh();
        $this->assertEquals('Profile User', $user->display_name);
        $this->assertTrue(Hash::check('newpassword123', $user->password));
    }

    /** @test */
    public function profile_password_change_requires_current_password_when_already_set()
    {
        $user = User::factory()->create([
            'email' => 'haspass@example.com',
            'password' => bcrypt('old-secret'),
        ]);

        $denied = $this->actingAs($user)->postJson(route('profile.update'), [
            'password' => 'brand-new-password',
        ]);
        $denied->assertStatus(422);

        $wrong = $this->actingAs($user)->postJson(route('profile.update'), [
            'password' => 'brand-new-password',
            'current_password' => 'not-the-old-one',
        ]);
        $wrong->assertStatus(422);
        $wrong->assertJson([
            'success' => false,
            'error' => 'Current password is incorrect.',
        ]);

        $ok = $this->actingAs($user)->postJson(route('profile.update'), [
            'password' => 'brand-new-password',
            'current_password' => 'old-secret',
        ]);
        $ok->assertStatus(200);
        $ok->assertJson(['success' => true]);

        $user->refresh();
        $this->assertTrue(Hash::check('brand-new-password', $user->password));
    }

    /** @test */
    public function role_flags_are_not_mass_assignable_from_fill()
    {
        $user = User::factory()->create([
            'is_admin' => false,
            'is_researcher' => false,
        ]);

        $user->fill([
            'is_admin' => true,
            'is_researcher' => true,
            'display_name' => 'Escalated',
        ])->save();

        $user->refresh();
        $this->assertFalse($user->is_admin);
        $this->assertFalse($user->is_researcher);
        $this->assertEquals('Escalated', $user->display_name);
    }

    /** @test */
    public function otp_remains_valid_after_send_and_accepts_spaced_digits(): void
    {
        Mail::fake();

        $this->postJson('/otp/request', [
            'email' => 'spaced@example.com',
        ])->assertOk();

        $record = \App\Models\OtpCode::where('email', 'spaced@example.com')->first();
        $this->assertNotNull($record);
        $this->assertTrue($record->expires_at->greaterThan(now()->addMinutes(10)));

        $plainOtp = null;
        Mail::assertSent(OtpMail::class, function (OtpMail $mail) use (&$plainOtp) {
            $plainOtp = $mail->otp;
            $this->assertSame(15, $mail->minutes);

            return true;
        });

        $spaced = implode(' ', str_split((string) $plainOtp));
        $this->postJson('/otp/verify', [
            'email' => 'spaced@example.com',
            'otp' => $spaced,
        ])->assertOk();
    }

    /** @test */
    public function a_new_email_can_verify_a_pasted_code_and_open_an_account(): void
    {
        Mail::fake();

        $this->postJson('/otp/request', [
            'email' => 'New.User@Example.com',
        ])->assertOk();

        $plainOtp = null;
        Mail::assertSent(OtpMail::class, function (OtpMail $mail) use (&$plainOtp) {
            $plainOtp = $mail->otp;

            return true;
        });

        $this->postJson('/otp/verify', [
            'email' => 'new.user@example.com',
            'otp' => "\n".$plainOtp.' ',
        ])->assertOk()->assertJson([
            'success' => true,
            'has_password' => false,
        ]);

        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', [
            'email' => 'new.user@example.com',
        ]);
        $this->assertDatabaseMissing('otp_codes', [
            'email' => 'new.user@example.com',
        ]);
        $this->assertSame('', (string) auth()->user()->password);
    }

    /** @test */
    public function verifying_the_same_new_email_twice_does_not_break_login(): void
    {
        Mail::fake();

        $this->postJson('/otp/request', [
            'email' => 'race@example.com',
        ])->assertOk();

        $plainOtp = null;
        Mail::assertSent(OtpMail::class, function (OtpMail $mail) use (&$plainOtp) {
            $plainOtp = $mail->otp;

            return true;
        });

        $first = $this->postJson('/otp/verify', [
            'email' => 'race@example.com',
            'otp' => $plainOtp,
        ]);
        $first->assertOk()->assertJson(['success' => true]);

        // Request a fresh code and verify again for the same address.
        $this->postJson('/otp/request', [
            'email' => 'race@example.com',
        ])->assertOk();

        $secondOtp = null;
        Mail::assertSent(OtpMail::class, function (OtpMail $mail) use (&$secondOtp, $plainOtp) {
            if ($mail->otp === $plainOtp && $secondOtp === null) {
                return false;
            }
            $secondOtp = $mail->otp;

            return true;
        });

        $this->postJson('/otp/verify', [
            'email' => 'race@example.com',
            'otp' => $secondOtp,
        ])->assertOk()->assertJson(['success' => true]);

        $this->assertSame(1, User::where('email', 'race@example.com')->count());
    }

    /** @test */
    public function otp_accepts_persian_digits(): void
    {
        \App\Models\OtpCode::create([
            'email' => 'persian@example.com',
            'otp' => Hash::make('012345'),
            'expires_at' => now()->addMinutes(15),
        ]);

        $this->assertTrue(OtpService::verify('persian@example.com', '۰۱۲۳۴۵'));
    }

    /** @test */
    public function new_user_account_provisioning_succeeds_even_when_legacy_columns_lack_sql_defaults(): void
    {
        Mail::fake();

        \Illuminate\Support\Facades\Schema::dropIfExists('users');
        \Illuminate\Support\Facades\DB::statement('CREATE TABLE users (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name VARCHAR NOT NULL,
            display_name VARCHAR NULL,
            email VARCHAR NOT NULL UNIQUE,
            account_kind VARCHAR NOT NULL,
            email_verified_at DATETIME NULL,
            password VARCHAR NOT NULL,
            total_score INTEGER NOT NULL,
            contribution_points INTEGER NOT NULL,
            reward_points INTEGER NOT NULL,
            total_questions INTEGER NOT NULL,
            streak_count INTEGER NOT NULL,
            longest_streak INTEGER NOT NULL,
            last_streak_date DATE NULL,
            streak_history TEXT NULL,
            seerah_read_count INTEGER NOT NULL,
            quran_history_read_count INTEGER NOT NULL,
            seerah_quiz_count INTEGER NOT NULL,
            completed_paras TEXT NOT NULL,
            para_mastery TEXT NOT NULL,
            difficulty_stats TEXT NULL,
            bookmarked_questions TEXT NOT NULL,
            seerah_quiz_best_score TEXT NOT NULL,
            legacy_required_flag INTEGER NOT NULL,
            remember_token VARCHAR NULL,
            created_at DATETIME NULL,
            updated_at DATETIME NULL,
            is_admin INTEGER NOT NULL,
            is_researcher INTEGER NOT NULL
        )');

        $this->postJson('/otp/request', [
            'email' => 'LegacySchemaUser@Example.com',
        ])->assertOk();

        $plainOtp = null;
        Mail::assertSent(OtpMail::class, function (OtpMail $mail) use (&$plainOtp) {
            $plainOtp = $mail->otp;

            return true;
        });

        $this->postJson('/otp/verify', [
            'email' => 'legacyschemauser@example.com',
            'otp' => $plainOtp,
        ])->assertOk()->assertJson([
            'success' => true,
            'has_password' => false,
        ]);

        $user = User::where('email', 'legacyschemauser@example.com')->first();
        $this->assertNotNull($user);
        $this->assertNotNull($user->email_verified_at);
        $this->assertSame([], $user->completed_paras);
        $this->assertSame([], $user->para_mastery);
        $this->assertSame(0, (int) $user->legacy_required_flag);
    }

    /** @test */
    public function provision_from_verified_email_handles_existing_mixed_case_email_and_long_local_part(): void
    {
        \Illuminate\Support\Facades\DB::table('users')->insert([
            'name' => 'Existing',
            'email' => 'MixedCase@Example.com',
            'password' => '',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $found = User::provisionFromVerifiedEmail('mixedcase@example.com');
        $this->assertSame('MixedCase@Example.com', $found->email);
        $this->assertFalse($found->wasRecentlyCreated);

        $longLocal = str_repeat('a', 220);
        $created = User::provisionFromVerifiedEmail($longLocal.'@example.com');
        $this->assertTrue($created->wasRecentlyCreated);
        $this->assertSame(191, mb_strlen($created->name));
    }

    /** @test */
    public function wrong_otp_requires_waiting_one_minute_before_resending(): void
    {
        Mail::fake();

        $this->postJson('/otp/request', [
            'email' => 'cooldown@example.com',
        ])->assertOk()->assertJson([
            'success' => true,
            'retry_after' => 60,
        ]);

        // Wrong OTP returns remaining cooldown seconds.
        $wrong = $this->postJson('/otp/verify', [
            'email' => 'cooldown@example.com',
            'otp' => '000000',
        ]);
        $wrong->assertStatus(400);
        $this->assertGreaterThan(0, (int) $wrong->json('retry_after'));

        // Resending immediately before 1 minute elapses is blocked with 429.
        $tooSoon = $this->postJson('/otp/request', [
            'email' => 'cooldown@example.com',
        ]);
        $tooSoon->assertStatus(429)->assertJson([
            'success' => false,
        ]);
        $this->assertGreaterThan(0, (int) $tooSoon->json('retry_after'));

        // After 1 minute, resending succeeds and issues a working code.
        $this->travel(60)->seconds();

        $this->postJson('/otp/request', [
            'email' => 'cooldown@example.com',
        ])->assertOk()->assertJson([
            'success' => true,
            'retry_after' => 60,
        ]);

        $latestOtp = null;
        Mail::assertSent(OtpMail::class, function (OtpMail $mail) use (&$latestOtp) {
            $latestOtp = $mail->otp;

            return true;
        });

        $this->postJson('/otp/verify', [
            'email' => 'cooldown@example.com',
            'otp' => $latestOtp,
        ])->assertOk()->assertJson([
            'success' => true,
        ]);
    }
}
