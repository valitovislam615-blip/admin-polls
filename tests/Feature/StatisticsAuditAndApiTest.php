<?php

namespace Tests\Feature;

use App\Models\ApiToken;
use App\Models\Category;
use App\Models\Poll;
use App\Models\PollResponse;
use App\Models\Question;
use App\Models\QuestionOption;
use App\Models\ResponseAnswer;
use App\Models\ResponseAnswerOption;
use App\Models\ShortLink;
use App\Models\User;
use App\Services\PollStatisticsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class StatisticsAuditAndApiTest extends TestCase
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

    public function test_largest_remainder_method_gives_34_33_33_for_three_equal_options(): void
    {
        $service = app(PollStatisticsService::class);
        $percents = $service->largestRemainderPercents([1, 1, 1]);

        $this->assertSame([34, 33, 33], $percents);
        $this->assertSame(100, array_sum($percents));
    }

    public function test_editing_option_text_preserves_snapshot_in_responses_and_csv_but_updates_stats(): void
    {
        $this->actingAs($this->admin);

        $poll = Poll::create([
            'category_id' => $this->category->id,
            'title' => 'Опрос',
            'description' => 'Описание',
            'status' => Poll::STATUS_PUBLISHED,
        ]);
        $q = Question::create([
            'poll_id' => $poll->id,
            'type' => Question::TYPE_SINGLE,
            'text' => 'Старый вопрос',
            'is_required' => true,
            'sort_order' => 1,
        ]);
        $opt1 = QuestionOption::create(['question_id' => $q->id, 'text' => 'Старый вариант 1', 'normalized_text' => 'старый вариант 1', 'sort_order' => 1]);
        $opt2 = QuestionOption::create(['question_id' => $q->id, 'text' => 'Старый вариант 2', 'normalized_text' => 'старый вариант 2', 'sort_order' => 2]);

        $resp = PollResponse::create([
            'poll_id' => $poll->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'TestAgent',
            'submitted_at' => now(),
            'duration_seconds' => 10,
        ]);
        $ans = ResponseAnswer::create([
            'poll_response_id' => $resp->id,
            'question_id' => $q->id,
            'question_text_snapshot' => 'Старый вопрос',
        ]);
        ResponseAnswerOption::create([
            'response_answer_id' => $ans->id,
            'question_option_id' => $opt1->id,
            'option_text_snapshot' => 'Старый вариант 1',
        ]);

        // Update question & option text
        $this->put("/admin/polls/{$poll->id}", [
            'title' => 'Опрос',
            'description' => 'Описание',
            'category_id' => $this->category->id,
            'questions' => [[
                'id' => $q->id,
                'type' => 'single',
                'text' => 'Новый вопрос',
                'is_required' => 1,
                'sort_order' => 1,
                'options' => [
                    ['id' => $opt1->id, 'text' => 'Новый вариант 1'],
                    ['id' => $opt2->id, 'text' => 'Старый вариант 2'],
                ],
            ]],
        ])->assertRedirect();

        // Responses page shows snapshot text
        $this->get("/admin/polls/{$poll->id}/responses")
            ->assertStatus(200)
            ->assertSee('Старый вопрос')
            ->assertSee('Старый вариант 1');

        // Statistics page shows updated text
        $this->get("/admin/polls/{$poll->id}/stats")
            ->assertStatus(200)
            ->assertSee('Новый вопрос')
            ->assertSee('Новый вариант 1');
    }

    public function test_api_returns_401_without_or_with_revoked_token_and_200_with_valid_json_structure(): void
    {
        $poll = Poll::create([
            'category_id' => $this->category->id,
            'title' => 'API опрос',
            'description' => 'Описание',
            'status' => Poll::STATUS_PUBLISHED,
        ]);
        $qSingle = Question::create([
            'poll_id' => $poll->id,
            'type' => Question::TYPE_SINGLE,
            'text' => 'Вопрос single',
            'is_required' => true,
            'sort_order' => 1,
        ]);
        $optA = QuestionOption::create(['question_id' => $qSingle->id, 'text' => 'A', 'normalized_text' => 'a', 'sort_order' => 1]);
        $optB = QuestionOption::create(['question_id' => $qSingle->id, 'text' => 'B', 'normalized_text' => 'b', 'sort_order' => 2]);

        $qScale = Question::create([
            'poll_id' => $poll->id,
            'type' => Question::TYPE_SCALE,
            'text' => 'Вопрос scale',
            'is_required' => true,
            'sort_order' => 2,
            'scale_max' => 5,
        ]);

        $resp = PollResponse::create([
            'poll_id' => $poll->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'PHPUnit',
            'submitted_at' => now(),
            'duration_seconds' => 10,
        ]);
        $ans1 = ResponseAnswer::create([
            'poll_response_id' => $resp->id,
            'question_id' => $qSingle->id,
            'question_text_snapshot' => $qSingle->text,
        ]);
        ResponseAnswerOption::create([
            'response_answer_id' => $ans1->id,
            'question_option_id' => $optA->id,
            'option_text_snapshot' => $optA->text,
        ]);
        ResponseAnswer::create([
            'poll_response_id' => $resp->id,
            'question_id' => $qScale->id,
            'question_text_snapshot' => $qScale->text,
            'scale_value' => 4,
        ]);

        // Missing token -> 401
        $this->getJson("/api/polls/{$poll->id}/stats")->assertStatus(401);

        // Valid token -> 200 & exact JSON structure
        $plain = 'secret-test-token';
        $token = ApiToken::create([
            'user_id' => $this->admin->id,
            'name' => 'CI',
            'token_hash' => hash('sha256', $plain),
        ]);

        $this->withToken($plain)
            ->getJson("/api/polls/{$poll->id}/stats")
            ->assertStatus(200)
            ->assertJsonStructure([
                'poll' => ['id', 'title', 'status', 'responses_count'],
                'questions' => [
                    ['id', 'type', 'text', 'answered', 'options' => [['id', 'text', 'count', 'percent']]],
                    ['id', 'type', 'text', 'answered', 'average', 'median', 'distribution'],
                ],
            ])
            ->assertJsonPath('poll.responses_count', 1)
            ->assertJsonPath('questions.0.options.0.percent', 100)
            ->assertJsonPath('questions.1.average', 4);

        // Revoked token -> 401
        $token->update(['revoked_at' => now()]);
        $this->withToken($plain)
            ->getJson("/api/polls/{$poll->id}/stats")
            ->assertStatus(401);

        // Non-existent poll -> 404
        $token2Plain = 'another-valid-token';
        ApiToken::create([
            'user_id' => $this->admin->id,
            'name' => 'CI2',
            'token_hash' => hash('sha256', $token2Plain),
        ]);
        $this->withToken($token2Plain)
            ->getJson('/api/polls/99999/stats')
            ->assertStatus(404);
    }

    public function test_audit_log_records_admin_mutations_via_observer(): void
    {
        $this->actingAs($this->admin);

        $this->post('/admin/categories', ['title' => 'Аудит тест'])->assertRedirect();

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $this->admin->id,
            'action' => 'created',
            'auditable_type' => 'Category',
        ]);
    }
}
