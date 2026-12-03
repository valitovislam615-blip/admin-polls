<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Poll;
use App\Models\Question;
use App\Models\QuestionOption;
use App\Models\User;
use App\Services\ShortLinkService;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['login' => 'admin'],
            [
                'password' => Hash::make('toor'),
                'role' => User::ROLE_ADMIN,
            ]
        );

        User::updateOrCreate(
            ['login' => 'analyst'],
            [
                'password' => Hash::make('an@lyst-2026'),
                'role' => User::ROLE_ANALYST,
            ]
        );

        $categoriesJson = file_get_contents(base_path('media/categories.json'));
        $categoriesData = json_decode($categoriesJson, true) ?? [];
        $categoryMap = [];

        foreach ($categoriesData as $catItem) {
            $title = trim($catItem['title']);
            $cat = Category::firstOrCreate(
                ['normalized_title' => mb_strtolower($title)],
                ['title' => $title]
            );
            $categoryMap[$title] = $cat->id;
        }

        $pollsJson = file_get_contents(base_path('media/polls.json'));
        $pollsData = json_decode($pollsJson, true) ?? [];
        $shortLinkService = app(ShortLinkService::class);

        foreach ($pollsData as $pollItem) {
            $catId = $categoryMap[$pollItem['category']] ?? array_values($categoryMap)[0];

            $poll = Poll::create([
                'category_id' => $catId,
                'title' => $pollItem['title'],
                'description' => $pollItem['description'],
                'status' => $pollItem['status'] ?? Poll::STATUS_DRAFT,
                'starts_at' => !empty($pollItem['starts_at']) ? Carbon::parse($pollItem['starts_at'])->utc() : null,
                'ends_at' => !empty($pollItem['ends_at']) ? Carbon::parse($pollItem['ends_at'])->utc() : null,
            ]);

            foreach ($pollItem['questions'] ?? [] as $qIdx => $qItem) {
                $question = Question::create([
                    'poll_id' => $poll->id,
                    'type' => $qItem['type'],
                    'text' => $qItem['text'],
                    'is_required' => (bool) ($qItem['required'] ?? true),
                    'sort_order' => $qIdx + 1,
                    'min_choices' => $qItem['min_choices'] ?? null,
                    'max_choices' => $qItem['max_choices'] ?? null,
                    'scale_max' => $qItem['scale_max'] ?? null,
                ]);

                foreach ($qItem['options'] ?? [] as $optIdx => $optText) {
                    QuestionOption::create([
                        'question_id' => $question->id,
                        'text' => $optText,
                        'normalized_text' => mb_strtolower(trim($optText)),
                        'sort_order' => $optIdx + 1,
                    ]);
                }
            }

            if ($poll->isPublished()) {
                $shortLinkService->createForPoll($poll, [
                    'name' => 'Основная ссылка',
                    'max_responses' => null,
                    'expires_at' => null,
                ]);
            }
        }
    }
}
