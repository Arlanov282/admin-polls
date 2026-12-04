<?php

namespace Tests\Feature;

use App\Models\Category;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Feature\Concerns\CreatesPolls;
use Tests\TestCase;

class CategoryTest extends TestCase
{
    use CreatesPolls, RefreshDatabase;

    public function test_title_is_unique_ignoring_case_and_spaces(): void
    {
        $this->actingAs($this->admin());
        $this->post('/admin/categories', ['title' => 'Спорт'])->assertRedirect('/admin/categories');
        $this->post('/admin/categories', ['title' => '  спорт '])->assertSessionHasErrors('title');

        $this->assertSame(1, Category::count());
    }

    public function test_category_with_soft_deleted_poll_cannot_be_deleted(): void
    {
        $poll = $this->makePoll();
        $poll->delete(); // мягко удалён — но всё равно считается
        $category = $poll->category;

        $this->actingAs($this->admin())
            ->delete("/admin/categories/{$category->id}")
            ->assertSessionHas('error', fn ($m) => str_contains($m, '1 опрос'));

        $this->assertModelExists($category);
    }

    public function test_database_foreign_key_restricts_category_deletion(): void
    {
        $poll = $this->makePoll();

        $this->expectException(\Illuminate\Database\QueryException::class);
        DB::table('categories')->where('id', $poll->category_id)->delete();
    }

    public function test_empty_category_can_be_deleted_and_list_counts_polls(): void
    {
        $this->actingAs($this->admin());
        $this->makePoll(); // категория «Тест» с 1 опросом
        $empty = Category::create(['title' => 'Пустая']);

        $this->get('/admin/categories')->assertOk()->assertSeeInOrder(['Пустая', '0', 'Тест', '1']);
        $this->delete("/admin/categories/{$empty->id}")->assertSessionHas('success');
        $this->assertModelMissing($empty);
    }
}
