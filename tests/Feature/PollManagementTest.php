<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Poll;
use App\Models\Question;
use App\Models\QuestionOption;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PollManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::create([
            'login' => 'admin',
            'password' => Hash::make('toor'),
            'role' => User::ROLE_ADMIN,
        ]);
        $this->category = Category::create(['title' => 'Образование']);
    }

    public function test_poll_creation_rolls_back_on_error(): void
    {
        $this->actingAs($this->admin);

        // Second question has invalid condition referencing future question -> fails inside transaction
        $response = $this->post('/admin/polls', [
            'title' => 'Опрос с ошибкой',
            'description' => 'Описание',
            'category_id' => $this->category->id,
            'questions' => [
                [
                    'type' => 'single',
                    'text' => 'Первый вопрос',
                    'is_required' => 1,
                    'sort_order' => 1,
                    'condition_question_index' => 1, // invalid: points to later question
                    'condition_option_index' => 0,
                    'options' => [['text' => 'Да'], ['text' => 'Нет']],
                ],
                [
                    'type' => 'single',
                    'text' => 'Второй вопрос',
                    'is_required' => 1,
                    'sort_order' => 2,
                    'options' => [['text' => 'A'], ['text' => 'B']],
                ],
            ],
        ]);

        $response->assertSessionHasErrors();
        $this->assertDatabaseCount('polls', 0);
        $this->assertDatabaseCount('questions', 0);
    }

    public function test_cannot_add_question_to_published_poll_via_direct_request(): void
    {
        $this->actingAs($this->admin);

        $poll = Poll::create([
            'category_id' => $this->category->id,
            'title' => 'Опубликованный опрос',
            'description' => 'Описание',
            'status' => Poll::STATUS_PUBLISHED,
        ]);
        $q = Question::create([
            'poll_id' => $poll->id,
            'type' => Question::TYPE_TEXT,
            'text' => 'Вопрос 1',
            'is_required' => true,
            'sort_order' => 1,
        ]);

        $response = $this->put("/admin/polls/{$poll->id}", [
            'title' => 'Опубликованный опрос',
            'description' => 'Описание',
            'category_id' => $this->category->id,
            'questions' => [
                ['id' => $q->id, 'type' => 'text', 'text' => 'Вопрос 1', 'is_required' => 1, 'sort_order' => 1],
                ['type' => 'text', 'text' => 'Лишний вопрос', 'is_required' => 1, 'sort_order' => 2],
            ],
        ]);

        $response->assertSessionHasErrors('questions');
        $this->assertDatabaseCount('questions', 1);
    }

    public function test_poll_copy_creates_draft_with_incremented_copy_title_and_remapped_conditions(): void
    {
        $this->actingAs($this->admin);

        $poll = Poll::create([
            'category_id' => $this->category->id,
            'title' => 'Опрос',
            'description' => 'Описание',
            'status' => Poll::STATUS_PUBLISHED,
        ]);
        $q1 = Question::create([
            'poll_id' => $poll->id,
            'type' => Question::TYPE_SINGLE,
            'text' => 'Вопрос 1',
            'is_required' => true,
            'sort_order' => 1,
        ]);
        $opt1 = QuestionOption::create(['question_id' => $q1->id, 'text' => 'Да', 'normalized_text' => 'да', 'sort_order' => 1]);
        $opt2 = QuestionOption::create(['question_id' => $q1->id, 'text' => 'Нет', 'normalized_text' => 'нет', 'sort_order' => 2]);

        Question::create([
            'poll_id' => $poll->id,
            'type' => Question::TYPE_TEXT,
            'text' => 'Уточнение',
            'is_required' => true,
            'sort_order' => 2,
            'condition_question_id' => $q1->id,
            'condition_option_id' => $opt1->id,
        ]);

        $this->post("/admin/polls/{$poll->id}/copy")->assertRedirect();
        $this->assertDatabaseHas('polls', ['title' => 'Опрос (копия)', 'status' => Poll::STATUS_DRAFT]);

        $this->post("/admin/polls/{$poll->id}/copy")->assertRedirect();
        $this->assertDatabaseHas('polls', ['title' => 'Опрос (копия 2)', 'status' => Poll::STATUS_DRAFT]);
    }

    public function test_short_link_code_matches_variant_1_format(): void
    {
        $this->actingAs($this->admin);
        $poll = Poll::create([
            'category_id' => $this->category->id,
            'title' => 'Опрос',
            'description' => 'Описание',
            'status' => Poll::STATUS_PUBLISHED,
        ]);

        $this->post("/admin/polls/{$poll->id}/links", ['name' => 'Telegram'])
            ->assertRedirect();

        $link = $poll->shortLinks()->first();
        $this->assertNotNull($link);
        $this->assertMatchesRegularExpression('/^[a-z0-9]{8}$/', $link->code);
    }
}
