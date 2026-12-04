<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Category;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\CreatesPolls;
use Tests\TestCase;

class ExportAndAuditTest extends TestCase
{
    use CreatesPolls, RefreshDatabase;

    public function test_csv_export_has_bom_semicolons_and_one_column_per_question(): void
    {
        $poll = $this->makePoll();
        $this->submitPoll($this->makeLink($poll), $this->validAnswers($poll));

        $response = $this->actingAs($this->admin())->get("/admin/polls/{$poll->id}/responses/export");
        $response->assertOk();
        $csv = $response->streamedContent();

        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);
        $lines = array_values(array_filter(explode("\n", trim(substr($csv, 3)))));
        $this->assertCount(2, $lines); // заголовок + одно прохождение
        $header = str_getcsv($lines[0], ';');
        $row = str_getcsv($lines[1], ';');
        $this->assertSame(9 + 4, count($header));
        $this->assertContains('Несколько?', $header);
        $this->assertContains('X | Y', $row);
    }

    public function test_csv_export_respects_link_filter(): void
    {
        $poll = $this->makePoll();
        $linkA = $this->makeLink($poll);
        $linkB = $this->makeLink($poll);
        $this->submitPoll($linkA, $this->validAnswers($poll));
        $this->flushSession();
        $this->submitPoll($linkB, $this->validAnswers($poll));

        $csv = $this->actingAs($this->admin())
            ->get("/admin/polls/{$poll->id}/responses/export?link={$linkB->id}")
            ->streamedContent();

        $this->assertStringContainsString($linkB->code, $csv);
        $this->assertStringNotContainsString($linkA->code, $csv);
    }

    public function test_admin_actions_are_written_to_audit_log_with_changed_fields_only(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)->post('/admin/categories', ['title' => 'Старое']);
        $category = Category::firstOrFail();
        $this->put("/admin/categories/{$category->id}", ['title' => 'Новое']);

        $log = AuditLog::where('action', 'updated')->firstOrFail();
        $this->assertSame($admin->id, $log->user_id);
        $this->assertSame('Category', $log->entity_type);
        $this->assertSame(['title' => 'Старое'], $log->old_values);
        $this->assertSame(['title' => 'Новое'], $log->new_values);

        // журнал нельзя изменить
        $this->expectException(\LogicException::class);
        $log->update(['action' => 'hack']);
    }
}
