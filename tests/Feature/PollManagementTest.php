<?php

namespace Tests\Feature;

use App\Models\Poll;
use App\Models\Question;
use App\Models\QuestionOption;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\Feature\Concerns\CreatesPolls;
use Tests\TestCase;

class PollManagementTest extends TestCase
{
    use CreatesPolls, RefreshDatabase;

    public function test_admin_creates_poll_as_draft_with_questions_and_options(): void
    {
        $this->actingAs($this->admin());

        // даже если подсунуть status=published — опрос создаётся черновиком (mass assignment)
        $this->post('/admin/polls', $this->pollPayload(['status' => 'published']))->assertSessionHas('success');

        $poll = Poll::firstOrFail();
        $this->assertSame(Poll::STATUS_DRAFT, $poll->status);
        $this->assertSame(['single', 'scale'], $poll->questions->pluck('type')->all());
        $this->assertSame(['Да', 'Нет'], $poll->questions[0]->options->pluck('text')->all());
        $this->assertSame(10, $poll->questions[1]->scale_max);
    }

    public function test_validation_errors_point_to_specific_question_and_option(): void
    {
        $this->actingAs($this->admin());
        $payload = $this->pollPayload();
        $payload['questions'][0]['options'] = [['text' => 'Да'], ['text' => ' да ']]; // дубль без учёта регистра
        $payload['questions'][1]['scale_max'] = 7;
        $payload['questions'][] = ['type' => 'multiple', 'text' => 'Третий', 'is_required' => '1', 'min_choices' => 3, 'max_choices' => 2, 'options' => [['text' => 'a'], ['text' => 'b']]];

        $this->post('/admin/polls', $payload)->assertSessionHasErrors([
            'questions.0.options.1.text', 'questions.1.scale_max', 'questions.2.max_choices',
        ]);
        $this->assertSame(0, Poll::count());
    }

    public function test_poll_creation_is_rolled_back_entirely_on_error(): void
    {
        $this->actingAs($this->admin());

        // ломаем сохранение на втором варианте ответа
        $calls = 0;
        QuestionOption::creating(function () use (&$calls) {
            if (++$calls === 2) {
                throw new RuntimeException('Сбой БД');
            }
        });

        $this->post('/admin/polls', $this->pollPayload())->assertStatus(500);

        $this->assertSame(0, Poll::withTrashed()->count());
        $this->assertSame(0, Question::count());
        $this->assertSame(0, QuestionOption::count());
    }

    public function test_cannot_add_question_to_published_poll_by_direct_request(): void
    {
        $poll = $this->makePoll(Poll::STATUS_PUBLISHED);
        $questions = $poll->questions()->with('options')->get()->map(fn ($q) => [
            'id' => $q->id, 'type' => $q->type, 'text' => $q->text, 'is_required' => $q->is_required ? '1' : '0',
            'min_choices' => $q->min_choices, 'max_choices' => $q->max_choices, 'scale_max' => $q->scale_max,
            'options' => $q->options->map(fn ($o) => ['id' => $o->id, 'text' => $o->text])->all(),
        ])->all();
        $questions[] = ['type' => 'text', 'text' => 'Лишний вопрос', 'is_required' => '0'];

        $this->actingAs($this->admin())->put("/admin/polls/{$poll->id}", [
            'title' => $poll->title, 'description' => $poll->description, 'category_id' => $poll->category_id,
            'questions' => $questions,
        ])->assertSessionHasErrors('questions');

        $this->assertSame(4, $poll->questions()->count());
    }

    public function test_published_poll_type_change_is_rejected_but_texts_can_be_changed(): void
    {
        $poll = $this->makePoll(Poll::STATUS_PUBLISHED);
        $build = fn (callable $tweak) => $poll->questions()->with('options')->get()->map(function ($q) use ($tweak) {
            $row = [
                'id' => $q->id, 'type' => $q->type, 'text' => $q->text, 'is_required' => $q->is_required ? '1' : '0',
                'min_choices' => $q->min_choices, 'max_choices' => $q->max_choices, 'scale_max' => $q->scale_max,
                'options' => $q->options->map(fn ($o) => ['id' => $o->id, 'text' => $o->text])->all(),
            ];

            return $tweak($row);
        })->all();
        $base = ['title' => $poll->title, 'description' => $poll->description, 'category_id' => $poll->category_id];
        $this->actingAs($this->admin());

        $this->put("/admin/polls/{$poll->id}", $base + ['questions' => $build(fn ($r) => $r['type'] === 'scale' ? ['scale_max' => 10] + $r : $r)])
            ->assertSessionHasErrors('questions.2.scale_max');

        $this->put("/admin/polls/{$poll->id}", $base + ['questions' => $build(fn ($r) => ['text' => $r['text'].' (испр.)'] + $r)])
            ->assertSessionHas('success');
        $this->assertSame('Один вариант? (испр.)', $poll->questions()->first()->text);
    }

    public function test_copy_creates_draft_with_numbered_titles(): void
    {
        $poll = $this->makePoll(Poll::STATUS_PUBLISHED, ['title' => 'Анкета']);
        $this->makeLink($poll);
        $this->actingAs($this->admin());

        $this->post("/admin/polls/{$poll->id}/copy")->assertSessionHas('success');
        $this->post("/admin/polls/{$poll->id}/copy");

        $copy = Poll::where('title', 'Анкета (копия)')->firstOrFail();
        $this->assertTrue(Poll::where('title', 'Анкета (копия 2)')->exists());
        $this->assertSame(Poll::STATUS_DRAFT, $copy->status);
        $this->assertSame(4, $copy->questions()->count());
        $this->assertSame(0, $copy->shortLinks()->count());
    }

    public function test_status_transitions_follow_rules(): void
    {
        $this->actingAs($this->admin());
        $poll = $this->makePoll(Poll::STATUS_CLOSED, ['ends_at' => now()->subDay()]);

        // закрытый опрос с прошедшей датой окончания нельзя опубликовать
        $this->post("/admin/polls/{$poll->id}/status", ['status' => 'published'])->assertSessionHasErrors('status');
        // вернуть в черновик нельзя
        $this->post("/admin/polls/{$poll->id}/status", ['status' => 'draft'])->assertSessionHasErrors('status');
        $this->assertSame(Poll::STATUS_CLOSED, $poll->fresh()->status);

        $draft = $this->makePoll(Poll::STATUS_DRAFT);
        $this->post("/admin/polls/{$draft->id}/status", ['status' => 'published'])->assertSessionHas('success');
        $this->assertSame(Poll::STATUS_PUBLISHED, $draft->fresh()->status);
    }

    public function test_list_filters_are_kept_in_pagination_links(): void
    {
        $this->actingAs($this->admin());
        for ($i = 0; $i < 12; $i++) {
            $this->makePoll(Poll::STATUS_PUBLISHED, ['title' => "Найди меня $i"]);
        }

        $this->get('/admin/polls?q=Найди&status=published')
            ->assertOk()
            ->assertSee('status=published', false)
            ->assertSee('page=2', false);
    }
}
