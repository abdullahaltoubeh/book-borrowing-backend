<?php

namespace Tests\Feature\Api;

use App\Models\Book;
use App\Models\Category;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class CategoryTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_borrower_lists_categories_with_localized_names_and_book_counts(): void
    {
        $novels = Category::factory()->create(['name_ar' => 'روايات', 'name_en' => 'Novels']);
        Book::factory()->count(2)->for($novels)->create();
        Book::factory()->for($novels)->create()->delete();
        $this->actingAsBorrower();

        $this->withHeader('Accept-Language', 'ar')
            ->getJson(route('v1.categories.index'))
            ->assertOk()
            ->assertJsonPath('data.0.name', 'روايات')
            ->assertJsonPath('data.0.books_count', 2);

        $this->withHeader('Accept-Language', 'en')
            ->getJson(route('v1.categories.index'))
            ->assertJsonPath('data.0.name', 'Novels');
    }

    public function test_categories_can_be_searched_in_both_languages(): void
    {
        Category::factory()->create(['name_ar' => 'تاريخ', 'name_en' => 'History']);
        Category::factory()->create(['name_ar' => 'روايات', 'name_en' => 'Novels']);
        $this->actingAsBorrower();

        $this->getJson(route('v1.categories.index', ['search' => 'تاري']))
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.name_en', 'History');

        $this->getJson(route('v1.categories.index', ['search' => 'nov']))
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.name_en', 'Novels');
    }

    public function test_admin_creates_a_category(): void
    {
        $this->actingAsAdmin();

        $this->postJson(route('v1.admin.categories.store'), [
            'name_ar' => 'فلسفة',
            'name_en' => 'Philosophy',
            'description' => 'Thinking',
        ])->assertCreated()->assertJsonPath('data.name_en', 'Philosophy');

        $this->assertDatabaseHas('categories', ['name_ar' => 'فلسفة', 'name_en' => 'Philosophy']);
    }

    public function test_category_names_must_be_unique(): void
    {
        Category::factory()->create(['name_ar' => 'فلسفة', 'name_en' => 'Philosophy']);
        $this->actingAsAdmin();

        $this->postJson(route('v1.admin.categories.store'), ['name_ar' => 'فلسفة', 'name_en' => 'Philosophy'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name_ar', 'name_en']);
    }

    public function test_admin_updates_a_category_keeping_its_own_name(): void
    {
        $category = Category::factory()->create(['name_ar' => 'فلسفة', 'name_en' => 'Philosophy']);
        $this->actingAsAdmin();

        $this->putJson(route('v1.admin.categories.update', $category), [
            'name_ar' => 'فلسفة',
            'name_en' => 'Philosophy & Logic',
        ])->assertOk();

        $this->assertSame('Philosophy & Logic', $category->fresh()->name_en);
    }

    public function test_admin_deletes_an_empty_category(): void
    {
        $category = Category::factory()->create();
        $this->actingAsAdmin();

        $this->deleteJson(route('v1.admin.categories.destroy', $category))->assertOk();

        $this->assertModelMissing($category);
    }

    public function test_a_category_with_books_cannot_be_deleted(): void
    {
        $book = Book::factory()->create();
        $this->actingAsAdmin();

        $this->deleteJson(route('v1.admin.categories.destroy', $book->category))
            ->assertConflict()
            ->assertJsonPath('code', 'CATEGORY_HAS_BOOKS');

        $this->assertModelExists($book->category);
    }

    public function test_borrower_cannot_manage_categories(): void
    {
        $category = Category::factory()->create();
        $this->actingAsBorrower();

        $this->postJson(route('v1.admin.categories.store'), ['name_ar' => 'س', 'name_en' => 'X'])
            ->assertForbidden()
            ->assertJsonPath('code', 'FORBIDDEN');
        $this->deleteJson(route('v1.admin.categories.destroy', $category))->assertForbidden();

        $this->assertModelExists($category);
    }
}
