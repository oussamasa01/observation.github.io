<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserTest extends TestCase
{
    public function test_user_routes_require_authentication(): void
    {
        $this->getJson('/api/users')->assertUnauthorized();
        $this->postJson('/api/users', [])->assertUnauthorized();
        $this->deleteJson('/api/users/1')->assertUnauthorized();
    }

    public function test_teachers_cannot_manage_accounts(): void
    {
        $teacher = $this->authenticate(User::factory()->create(['role' => User::ROLE_TEACHER]));

        $this->getJson('/api/users')->assertForbidden();
        $this->postJson('/api/users', [
            'name' => 'Autre enseignant',
            'email' => 'autre@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertForbidden();
        $this->deleteJson('/api/users/'.$teacher->id)->assertForbidden();
    }

    public function test_admin_can_list_users_and_create_a_teacher(): void
    {
        $admin = $this->authenticate(User::factory()->create(['role' => User::ROLE_ADMIN]));

        $response = $this->postJson('/api/users', [
            'name' => 'Fatima Alami',
            'email' => 'fatima@ecole.ma',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertCreated()
            ->assertJsonPath('data.role', User::ROLE_TEACHER)
            ->assertJsonPath('data.name', 'Fatima Alami')
            ->assertJsonPath('data.can_delete', true);

        $teacher = User::where('email', 'fatima@ecole.ma')->firstOrFail();
        $this->assertTrue(Hash::check('password123', $teacher->password));

        $this->getJson('/api/users')
            ->assertOk()
            ->assertJsonPath('data.0.id', $admin->id)
            ->assertJsonPath('data.0.is_current', true)
            ->assertJsonFragment(['email' => 'fatima@ecole.ma']);
    }

    public function test_teacher_email_must_be_unique(): void
    {
        $this->authenticate(User::factory()->create(['role' => User::ROLE_ADMIN]));
        User::factory()->create(['email' => 'deja@ecole.ma']);

        $this->postJson('/api/users', [
            'name' => 'Doublon',
            'email' => 'deja@ecole.ma',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertUnprocessable()->assertJsonValidationErrors(['email']);
    }

    public function test_admin_cannot_create_another_admin_or_use_a_weak_password(): void
    {
        $this->authenticate(User::factory()->create(['role' => User::ROLE_ADMIN]));

        $this->postJson('/api/users', [
            'name' => 'Nouvel admin',
            'email' => 'admin2@ecole.ma',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => User::ROLE_ADMIN,
        ])->assertUnprocessable()->assertJsonValidationErrors(['role']);

        $this->postJson('/api/users', [
            'name' => 'Mot de passe faible',
            'email' => 'faible@ecole.ma',
            'password' => '123',
            'password_confirmation' => 'different',
        ])->assertUnprocessable()->assertJsonValidationErrors(['password']);
    }

    public function test_admin_cannot_delete_an_admin_or_their_own_account(): void
    {
        $admin = $this->authenticate(User::factory()->create(['role' => User::ROLE_ADMIN]));
        $otherAdmin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $this->deleteJson('/api/users/'.$otherAdmin->id)->assertForbidden();
        $this->deleteJson('/api/users/'.$admin->id)->assertForbidden();

        $this->assertDatabaseHas('users', ['id' => $otherAdmin->id]);
        $this->assertDatabaseHas('users', ['id' => $admin->id]);
    }

    public function test_admin_can_delete_a_teacher_and_revoke_their_tokens(): void
    {
        $this->authenticate(User::factory()->create(['role' => User::ROLE_ADMIN]));
        $teacher = User::factory()->create(['role' => User::ROLE_TEACHER]);
        $teacher->createToken('teacher-app');

        $this->deleteJson('/api/users/'.$teacher->id)
            ->assertOk()
            ->assertJsonPath('message', "Le compte de {$teacher->name} a été supprimé.");

        $this->assertDatabaseMissing('users', ['id' => $teacher->id]);
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }
}
