<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Poll;
use App\Models\PollResponse;
use App\Models\Question;
use App\Models\QuestionOption;
use App\Models\ShortLink;
use App\Services\PollSubmissionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicPollSubmissionTest extends TestCase
{
    use RefreshDatabase;

    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();
        $this->category = Category::create(['title' => 'IT']);
    }

    private function createPublishedPollWithLink(array $pollOverrides = [], array $linkOverrides = []): array
    {
        $poll = Poll::create(array_merge([
            'category_id' => $this->category->id,
            'title' => 'Публичный опрос',
            'description' => 'Описание',
            'status' => Poll::STATUS_PUBLISHED,
        ], $pollOverrides));

        $q1 = Question::create([
            'poll_id' => $poll->id,
            'type' => Question::TYPE_SINGLE,
            'text' => 'Используете ли вы Laravel?',
            'is_required' => true,
            'sort_order' => 1,
        ]);
        $optYes = QuestionOption::create(['question_id' => $q1->id, 'text' => 'Да', 'normalized_text' => 'да', 'sort_order' => 1]);
        $optNo = QuestionOption::create(['question_id' => $q1->id, 'text' => 'Нет', 'normalized_text' => 'нет', 'sort_order' => 2]);

        $q2 = Question::create([
            'poll_id' => $poll->id,
            'type' => Question::TYPE_TEXT,
            'text' => 'Какая версия Laravel?',
            'is_required' => true,
            'sort_order' => 2,
            'condition_question_id' => $q1->id,
            'condition_option_id' => $optYes->id,
        ]);

        $link = ShortLink::create(array_merge([
            'poll_id' => $poll->id,
            'code' => 'abcd1234',
            'name' => 'Тест',
            'is_active' => true,
        ], $linkOverrides));

        return compact('poll', 'q1', 'optYes', 'optNo', 'q2', 'link');
    }

    public function test_nonexistent_code_returns_404(): void
    {
        $this->get('/zzzz9999')->assertStatus(404);
    }

    public function test_draft_poll_returns_404(): void
    {
        ['link' => $link] = $this->createPublishedPollWithLink(['status' => Poll::STATUS_DRAFT]);
        $this->get("/{$link->code}")->assertStatus(404);
    }

    public function test_deleted_link_or_deleted_poll_returns_410(): void
    {
        ['link' => $link] = $this->createPublishedPollWithLink();
        $link->delete();

        $this->get("/{$link->code}")
            ->assertStatus(410)
            ->assertSee('Опрос больше не доступен');

        ['poll' => $poll2, 'link' => $link2] = $this->createPublishedPollWithLink([], ['code' => 'wxyz5678']);
        $poll2->delete();

        $this->get("/{$link2->code}")
            ->assertStatus(410)
            ->assertSee('Опрос больше не доступен');
    }

    public function test_deactivated_or_expired_link_returns_403(): void
    {
        ['link' => $link] = $this->createPublishedPollWithLink([], ['is_active' => false]);
        $this->get("/{$link->code}")
            ->assertStatus(403)
            ->assertSee('Ссылка недействительна');

        ['link' => $link2] = $this->createPublishedPollWithLink([], [
            'code' => 'exp12345',
            'expires_at' => now()->subMinute(),
        ]);
        $this->get("/{$link2->code}")
            ->assertStatus(403)
            ->assertSee('Ссылка недействительна');
    }

    public function test_closed_poll_or_outside_period_returns_403(): void
    {
        ['link' => $link] = $this->createPublishedPollWithLink(['status' => Poll::STATUS_CLOSED]);
        $this->get("/{$link->code}")
            ->assertStatus(403)
            ->assertSee('Опрос не проводится');

        ['link' => $link2] = $this->createPublishedPollWithLink([
            'starts_at' => now()->addDays(2),
            'ends_at' => now()->addDays(5),
        ], ['code' => 'fut12345']);
        $this->get("/{$link2->code}")
            ->assertStatus(403)
            ->assertSee('Опрос не проводится');
    }

    public function test_limit_reached_returns_403(): void
    {
        ['link' => $link] = $this->createPublishedPollWithLink([], [
            'max_responses' => 1,
            'responses_count' => 1,
        ]);

        $this->get("/{$link->code}")
            ->assertStatus(403)
            ->assertSee('Лимит прохождений по ссылке исчерпан');
    }

    public function test_already_completed_cookie_returns_200_notice(): void
    {
        ['link' => $link] = $this->createPublishedPollWithLink();

        $this->withCookie(PollSubmissionService::COMPLETED_COOKIE, json_encode([$link->id]))
            ->get("/{$link->code}")
            ->assertStatus(200)
            ->assertSee('Вы уже прошли этот опрос');
    }

    public function test_option_from_other_question_causes_validation_error(): void
    {
        ['q1' => $q1, 'link' => $link] = $this->createPublishedPollWithLink();
        ['optYes' => $foreignOpt] = $this->createPublishedPollWithLink([], ['code' => 'other123']);

        $this->get("/{$link->code}")->assertStatus(200);
        $tokenKey = collect(session()->all())->keys()->first(fn ($k) => str_starts_with($k, "poll_form_token_{$link->code}_"));
        $token = str_replace("poll_form_token_{$link->code}_", '', $tokenKey);

        $this->post("/{$link->code}", [
            '_form_token' => $token,
            'answers' => [$q1->id => $foreignOpt->id],
        ])->assertSessionHasErrors("answers.{$q1->id}");

        $this->assertDatabaseCount('poll_responses', 0);
    }

    public function test_link_limit_cannot_be_exceeded_and_repeat_completion_is_blocked(): void
    {
        ['q1' => $q1, 'optNo' => $optNo, 'link' => $link] = $this->createPublishedPollWithLink([], [
            'max_responses' => 1,
        ]);

        $this->get("/{$link->code}")->assertStatus(200);
        $tokenKey = collect(session()->all())->keys()->first(fn ($k) => str_starts_with($k, "poll_form_token_{$link->code}_"));
        $token = str_replace("poll_form_token_{$link->code}_", '', $tokenKey);

        $response = $this->post("/{$link->code}", [
            '_form_token' => $token,
            'answers' => [$q1->id => $optNo->id],
        ]);
        $response->assertRedirect("/{$link->code}/thanks");

        $this->assertDatabaseCount('poll_responses', 1);
        $this->assertEquals(1, $link->fresh()->responses_count);

        // Second submission hits limit (403)
        $this->get("/{$link->code}")->assertStatus(403);
    }

    public function test_variant_1_hidden_conditional_question_is_not_required_and_ignored_on_server(): void
    {
        ['q1' => $q1, 'optNo' => $optNo, 'q2' => $q2, 'link' => $link] = $this->createPublishedPollWithLink();

        $this->get("/{$link->code}")->assertStatus(200);
        $tokenKey = collect(session()->all())->keys()->first(fn ($k) => str_starts_with($k, "poll_form_token_{$link->code}_"));
        $token = str_replace("poll_form_token_{$link->code}_", '', $tokenKey);

        // Select "Нет" (q2 should be hidden) AND maliciously send an answer for q2
        $this->post("/{$link->code}", [
            '_form_token' => $token,
            'answers' => [
                $q1->id => $optNo->id,
                $q2->id => 'Laravel 11 (spoofed)',
            ],
        ])->assertRedirect("/{$link->code}/thanks");

        $this->assertDatabaseCount('poll_responses', 1);
        $this->assertDatabaseCount('response_answers', 1);
        $this->assertDatabaseMissing('response_answers', ['question_id' => $q2->id]);
    }
}
