<?php

namespace Tests\Feature;

use App\Models\Poll;
use App\Models\PollResponse;
use App\Services\PollStatsService;
use App\Support\Percent;
use App\Support\Plural;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Feature\Concerns\CreatesPolls;
use Tests\TestCase;

class StatsTest extends TestCase
{
    use CreatesPolls, RefreshDatabase;

    private function answerSingle(Poll $poll, $link, int $optionIndex): void
    {
        $answers = $this->validAnswers($poll);
        $q = $poll->questions()->with('options')->first();
        $answers[$q->id] = $q->options[$optionIndex]->id;
        $this->flushSession();
        $this->submitPoll($link, $answers);
    }

    public function test_largest_remainder_three_equal_options_give_34_33_33(): void
    {
        $this->assertSame([1 => 34, 2 => 33, 3 => 33], Percent::largestRemainder([1 => 1, 2 => 1, 3 => 1], 3));

        $poll = $this->makePoll();
        foreach ([0, 1, 2] as $i) {
            $this->answerSingle($poll, $this->makeLink($poll), $i);
        }

        $stats = app(PollStatsService::class)->build($poll);
        $this->assertSame([34, 33, 33], array_column($stats['questions'][0]['options'], 'percent'));
        $this->assertSame(100, array_sum(array_column($stats['questions'][0]['options'], 'percent')));
    }

    public function test_example_from_task_sums_to_100(): void
    {
        $this->assertSame([26, 53, 13, 8], array_values(Percent::largestRemainder([10, 20, 5, 3], 38)));
    }

    public function test_excluded_responses_are_not_counted_and_scale_median(): void
    {
        $poll = $this->makePoll();
        foreach ([0, 0, 1] as $i) {
            $this->answerSingle($poll, $this->makeLink($poll), $i);
        }
        PollResponse::latest('id')->first()->forceFill(['is_excluded' => true])->save();

        $stats = app(PollStatsService::class)->build($poll);
        $this->assertSame(2, $stats['poll']['responses_count']);
        $this->assertSame([2, 0, 0], array_column($stats['questions'][0]['options'], 'count'));

        $scale = $stats['questions'][2];
        $this->assertSame(4.0, $scale['average']);
        $this->assertSame(4, $scale['median']);
    }

    public function test_number_of_queries_does_not_depend_on_data_size(): void
    {
        $poll = $this->makePoll();
        $link = $this->makeLink($poll);
        $this->answerSingle($poll, $link, 0);

        DB::enableQueryLog();
        app(PollStatsService::class)->build($poll);
        $small = count(DB::getQueryLog());
        DB::flushQueryLog();

        for ($i = 0; $i < 5; $i++) {
            $this->answerSingle($poll, $this->makeLink($poll), $i % 3);
        }
        DB::flushQueryLog();
        app(PollStatsService::class)->build($poll);
        $this->assertSame($small, count(DB::getQueryLog()));
    }

    public function test_russian_plural_forms(): void
    {
        $this->assertSame('1 ответ', Plural::answers(1));
        $this->assertSame('3 ответа', Plural::answers(3));
        $this->assertSame('5 ответов', Plural::answers(5));
        $this->assertSame('11 ответов', Plural::answers(11));
        $this->assertSame('21 ответ', Plural::answers(21));
        $this->assertSame('111 ответов', Plural::answers(111));
    }
}
