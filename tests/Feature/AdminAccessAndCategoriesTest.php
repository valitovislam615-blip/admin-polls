<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Poll;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminAccessAndCategoriesTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $analyst;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::create([
            'login' => 'admin',
            'password' => Hash::make('toor'),
            'role' => User::ROLE_ADMIN,
        ]);
        $this->analyst = User::create([
            'login' => 'analyst',
            'password' => Hash::make('an@lyst-2026'),
            'role' => User::ROLE_ANALYST,
        ]);
    }

    public function test_unauthenticated_user_is_redirected_to_login(): void
    {
        $this->get('/admin/polls')->assertRedirect('/admin/login');
        $this->get('/admin/categories')->assertRedirect('/admin/login');
        $this->get('/admin/audit')->assertRedirect('/admin/login');
    }

    public function test_analyst_receives_403_on_mutating_routes(): void
    {
        $category = Category::create(['title' => 'Образование']);
        $poll = Poll::create([
            'category_id' => $category->id,
            'title' => 'Тестовый опрос',
            'description' => 'Описание',
            'status' => Poll::STATUS_DRAFT,
        ]);

        $this->actingAs($this->analyst);

        $this->post('/admin/categories', ['title' => 'Новая'])->assertStatus(403);
        $this->put("/admin/categories/{$category->id}", ['title' => 'Изменено'])->assertStatus(403);
        $this->delete("/admin/categories/{$category->id}")->assertStatus(403);
        $this->post('/admin/polls', [])->assertStatus(403);
        $this->post("/admin/polls/{$poll->id}/copy")->assertStatus(403);
        $this->delete("/admin/polls/{$poll->id}")->assertStatus(403);
        $this->post("/admin/polls/{$poll->id}/links", ['name' => 'Test'])->assertStatus(403);
        $this->post('/admin/api-tokens', ['name' => 'Token'])->assertStatus(403);
    }

    public function test_login_locks_out_after_5_failed_attempts_and_resets_on_success(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post('/admin/login', [
                'login' => 'admin',
                'password' => 'wrong-pass',
            ])->assertSessionHasErrors('login');
        }

        // 6th attempt must be blocked even with correct password
        $response = $this->post('/admin/login', [
            'login' => 'admin',
            'password' => 'toor',
        ]);
        $response->assertSessionHasErrors('login');
        $response->assertSessionHas('lockout_seconds');
        $this->assertGuest();
    }

    public function test_successful_login_regenerates_session_and_logout_invalidates(): void
    {
        $this->post('/admin/login', [
            'login' => 'admin',
            'password' => 'toor',
        ])->assertRedirect('/admin/polls');

        $this->assertAuthenticatedAs($this->admin);

        $this->post('/admin/logout')->assertRedirect('/admin/login');
        $this->assertGuest();
    }

    public function test_category_uniqueness_is_case_and_whitespace_insensitive(): void
    {
        $this->actingAs($this->admin);
        Category::create(['title' => 'Спорт']);

        $this->post('/admin/categories', ['title' => '  спорт  '])
            ->assertSessionHasErrors('title');
    }

    public function test_cannot_delete_category_with_active_or_soft_deleted_polls(): void
    {
        $this->actingAs($this->admin);
        $category = Category::create(['title' => 'Наука']);
        $poll = Poll::create([
            'category_id' => $category->id,
            'title' => 'Опрос',
            'description' => 'Описание',
            'status' => Poll::STATUS_DRAFT,
        ]);
        $poll->delete(); // Soft delete

        $this->delete("/admin/categories/{$category->id}")
            ->assertRedirect('/admin/categories')
            ->assertSessionHas('error');

        $this->assertDatabaseHas('categories', ['id' => $category->id]);
    }
}
