<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AuthAndProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_siswa_can_register_login_and_logout(): void
    {
        $registerResponse = $this->postJson('/api/register', [
            'name' => 'Budi Santoso',
            'email' => 'budi@example.com',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ]);

        $registerResponse->assertCreated()
            ->assertJsonPath('user.role', 'siswa')
            ->assertJsonStructure(['message', 'user', 'token', 'token_type']);

        $loginResponse = $this->postJson('/api/login', [
            'email' => 'budi@example.com',
            'password' => 'Password123!',
        ]);

        $loginResponse->assertOk()
            ->assertJsonStructure(['message', 'user', 'token', 'token_type']);

        $token = $loginResponse->json('token');

        $this->withToken($token)
            ->getJson('/api/user')
            ->assertOk()
            ->assertJsonPath('user.email', 'budi@example.com');

        $this->withToken($token)
            ->postJson('/api/logout')
            ->assertOk();
    }

    public function test_login_is_rate_limited_after_too_many_attempts(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->postJson('/api/login', [
                'email' => 'brute@example.com',
                'password' => 'wrong-password',
            ])->assertStatus(422);
        }

        $this->postJson('/api/login', [
            'email' => 'brute@example.com',
            'password' => 'wrong-password',
        ])->assertStatus(429);
    }

    public function test_user_can_update_profile_avatar_and_remove_avatar(): void
    {
        Storage::fake('public');

        $user = User::factory()->siswa()->create();

        $response = $this->actingAs($user, 'sanctum')->post('/api/user/profile', [
            'name' => 'Nama Baru',
            'avatar' => UploadedFile::fake()->image('avatar.jpg', 200, 200),
        ], ['Accept' => 'application/json']);

        $response->assertOk()
            ->assertJsonPath('user.name', 'Nama Baru');

        $avatarPath = $user->fresh()->avatar;
        $this->assertNotNull($avatarPath);
        Storage::disk('public')->assertExists($avatarPath);

        $this->actingAs($user, 'sanctum')->putJson('/api/user/profile', [
            'remove_avatar' => true,
        ])->assertOk()
            ->assertJsonPath('user.avatar', null);

        Storage::disk('public')->assertMissing($avatarPath);
    }

    public function test_user_can_change_password_and_reset_password(): void
    {
        $user = User::factory()->siswa()->create([
            'password' => 'OldPassword123!',
        ]);

        $this->actingAs($user, 'sanctum')->putJson('/api/user/password', [
            'current_password' => 'WrongPassword!',
            'password' => 'NewPassword123!',
            'password_confirmation' => 'NewPassword123!',
        ])->assertStatus(422);

        $this->actingAs($user, 'sanctum')->putJson('/api/user/password', [
            'current_password' => 'OldPassword123!',
            'password' => 'NewPassword123!',
            'password_confirmation' => 'NewPassword123!',
        ])->assertOk();

        $this->assertTrue(Hash::check('NewPassword123!', $user->fresh()->password));

        $this->postJson('/api/forgot-password', [
            'email' => $user->email,
        ])->assertOk();

        $resetToken = Password::createToken($user);

        $this->postJson('/api/reset-password', [
            'token' => $resetToken,
            'email' => $user->email,
            'password' => 'ResetPassword123!',
            'password_confirmation' => 'ResetPassword123!',
        ])->assertOk();

        $this->assertTrue(Hash::check('ResetPassword123!', $user->fresh()->password));
    }

    public function test_admin_can_manage_users_and_cannot_delete_self(): void
    {
        $admin = User::factory()->admin()->create();
        $siswa = User::factory()->siswa()->create(['name' => 'Ani Pelajar']);

        $this->actingAs($siswa, 'sanctum')
            ->getJson('/api/users')
            ->assertForbidden();

        $this->actingAs($admin, 'sanctum')
            ->getJson('/api/users?role=siswa&search=Ani')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('meta.total', 1);

        $this->actingAs($admin, 'sanctum')
            ->deleteJson("/api/users/{$admin->id}")
            ->assertStatus(422);

        $this->actingAs($admin, 'sanctum')
            ->deleteJson("/api/users/{$siswa->id}")
            ->assertOk();

        $this->assertDatabaseMissing('users', ['id' => $siswa->id]);
    }
}
