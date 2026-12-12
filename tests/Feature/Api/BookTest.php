<?php

namespace Tests\Feature\Api;

use App\Models\Book;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BookTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_admin_adds_a_book_with_every_required_detail(): void
    {
        $category = Category::factory()->create();
        $this->actingAsAdmin();

        $this->postJson(route('v1.admin.books.store'), [
            'title' => 'Clean Code',
            'author' => 'Robert C. Martin',
            'category_id' => $category->id,
            'quantity' => 5,
            'price' => 4500.50,
            'description' => 'A handbook of agile software craftsmanship.',
        ])
            ->assertCreated()
            ->assertJsonPath('data.title', 'Clean Code')
            ->assertJsonPath('data.available_quantity', 5)
            ->assertJsonPath('data.price', 4500.5)
            ->assertJsonPath('data.category.id', $category->id);

        $this->assertDatabaseHas('books', [
            'title' => 'Clean Code',
            'author' => 'Robert C. Martin',
            'category_id' => $category->id,
            'quantity' => 5,
            'price' => 4500.50,
            'description' => 'A handbook of agile software craftsmanship.',
        ]);
    }

    public function test_adding_a_book_validates_its_fields(): void
    {
        $this->actingAsAdmin();

        $this->postJson(route('v1.admin.books.store'), [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['title', 'author', 'category_id', 'quantity', 'price']);

        $this->postJson(route('v1.admin.books.store'), [
            'title' => 'X', 'author' => 'Y', 'category_id' => 999, 'quantity' => -1, 'price' => -5,
        ])->assertUnprocessable()->assertJsonValidationErrors(['category_id', 'quantity', 'price']);
    }

    public function test_admin_can_upload_a_cover_image(): void
    {
        Storage::fake('public');
        $category = Category::factory()->create();
        $this->actingAsAdmin();

        $response = $this->post(route('v1.admin.books.store'), [
            'title' => 'Sapiens', 'author' => 'Harari', 'category_id' => $category->id,
            'quantity' => 1, 'price' => 100,
            'cover_image' => UploadedFile::fake()->image('cover.jpg'),
        ], ['Accept' => 'application/json'])->assertCreated();

        $path = Book::sole()->cover_image;
        Storage::disk('public')->assertExists($path);
        $this->assertStringContainsString($path, $response->json('data.cover_image_url'));
    }

    public function test_admin_updates_a_book(): void
    {
        $book = Book::factory()->create(['price' => 100]);
        $this->actingAsAdmin();

        $this->putJson(route('v1.admin.books.update', $book), ['price' => 250, 'title' => 'Renamed'])
            ->assertOk()
            ->assertJsonPath('data.title', 'Renamed')
            ->assertJsonPath('data.price', 250);

        $this->assertDatabaseHas('books', ['id' => $book->id, 'price' => 250, 'title' => 'Renamed']);
    }

    public function test_admin_sets_the_available_quantity(): void
    {
        $book = Book::factory()->create(['quantity' => 2]);
        $this->actingAsAdmin();

        $this->patchJson(route('v1.admin.books.stock', $book), ['quantity' => 9])
            ->assertOk()->assertJsonPath('data.available_quantity', 9);

        $this->patchJson(route('v1.admin.books.stock', $book), ['quantity' => -1])
            ->assertUnprocessable()->assertJsonValidationErrors(['quantity']);

        $this->assertSame(9, $book->fresh()->quantity);
    }

    public function test_admin_deletes_a_book_softly_so_history_remains(): void
    {
        $item = OrderItem::factory()->for(Order::factory()->received())->create();
        $this->actingAsAdmin();

        $this->deleteJson(route('v1.admin.books.destroy', $item->book))->assertOk();

        $this->assertSoftDeleted($item->book);
        $this->getJson(route('v1.books.show', $item->book_id))->assertNotFound();
    }

    public function test_a_book_in_an_order_being_prepared_cannot_be_deleted(): void
    {
        $item = OrderItem::factory()->create();
        $this->actingAsAdmin();

        $this->deleteJson(route('v1.admin.books.destroy', $item->book))
            ->assertConflict()
            ->assertJsonPath('code', 'BOOK_HAS_PENDING_ORDERS');

        $this->assertNotSoftDeleted($item->book);
    }

    public function test_borrower_cannot_manage_books(): void
    {
        $book = Book::factory()->create();
        $this->actingAsBorrower();

        $this->postJson(route('v1.admin.books.store'), [])->assertForbidden();
        $this->putJson(route('v1.admin.books.update', $book), ['price' => 1])->assertForbidden();
        $this->patchJson(route('v1.admin.books.stock', $book), ['quantity' => 0])->assertForbidden();
        $this->deleteJson(route('v1.admin.books.destroy', $book))->assertForbidden();

        $this->assertNotSoftDeleted($book);
    }

    public function test_books_are_listed_with_pagination(): void
    {
        Book::factory()->count(5)->create();
        $this->actingAsBorrower();

        $this->getJson(route('v1.books.index', ['per_page' => 2]))
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.total', 5)
            ->assertJsonPath('meta.last_page', 3)
            ->assertJsonStructure(['data' => [['id', 'title', 'author', 'available_quantity', 'is_available', 'price', 'category']]]);
    }

    public function test_borrower_browses_books_by_category(): void
    {
        [$novels, $history] = Category::factory()->count(2)->create();
        Book::factory()->count(2)->for($novels)->create();
        Book::factory()->for($history)->create();
        $this->actingAsBorrower();

        $this->getJson(route('v1.books.index', ['category_id' => $novels->id]))
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.category.id', $novels->id)
            ->assertJsonPath('data.1.category.id', $novels->id);
    }

    public function test_search_matches_title_author_or_category_name(): void
    {
        $category = Category::factory()->create(['name_ar' => 'علوم الحاسوب', 'name_en' => 'Computer Science']);
        $byTitle = Book::factory()->create(['title' => 'Clean Architecture', 'author' => 'Someone']);
        $byAuthor = Book::factory()->create(['title' => 'Untitled', 'author' => 'غسان كنفاني']);
        $byCategory = Book::factory()->for($category)->create(['title' => 'Algorithms', 'author' => 'Cormen']);
        Book::factory()->create(['title' => 'Unrelated', 'author' => 'Nobody']);
        $this->actingAsBorrower();

        $this->assertSearchFinds('architecture', $byTitle);
        $this->assertSearchFinds('كنفاني', $byAuthor);
        $this->assertSearchFinds('الحاسوب', $byCategory);
    }

    public function test_admin_can_search_too(): void
    {
        $book = Book::factory()->create(['title' => 'Atomic Habits']);
        Book::factory()->create(['title' => 'Other']);
        $this->actingAsAdmin();

        $this->assertSearchFinds('atomic', $book);
    }

    public function test_books_filter_by_author_and_availability(): void
    {
        $available = Book::factory()->create(['author' => 'George Orwell', 'quantity' => 2]);
        Book::factory()->outOfStock()->create(['author' => 'George Orwell']);
        Book::factory()->create(['author' => 'Someone Else']);
        $this->actingAsBorrower();

        $this->getJson(route('v1.books.index', ['author' => 'orwell']))->assertJsonCount(2, 'data');

        $this->getJson(route('v1.books.index', ['author' => 'orwell', 'available_only' => 1]))
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $available->id);
    }

    public function test_books_can_be_sorted_by_price(): void
    {
        Book::factory()->create(['price' => 300]);
        Book::factory()->create(['price' => 100]);
        Book::factory()->create(['price' => 200]);
        $this->actingAsBorrower();

        $prices = $this->getJson(route('v1.books.index', ['sort' => 'price_asc']))->json('data.*.price');

        $this->assertSame([100, 200, 300], array_map('intval', $prices));
    }

    public function test_invalid_filters_are_rejected(): void
    {
        $this->actingAsBorrower();

        $this->getJson(route('v1.books.index', ['sort' => 'drop table', 'per_page' => 500, 'category_id' => 999]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['sort', 'per_page', 'category_id']);
    }

    public function test_book_details_show_available_quantity_and_category(): void
    {
        $book = Book::factory()->create(['quantity' => 0]);
        $this->actingAsBorrower();

        $this->getJson(route('v1.books.show', $book))
            ->assertOk()
            ->assertJsonPath('data.id', $book->id)
            ->assertJsonPath('data.description', $book->description)
            ->assertJsonPath('data.available_quantity', 0)
            ->assertJsonPath('data.is_available', false)
            ->assertJsonPath('data.category.id', $book->category_id);
    }

    public function test_unknown_book_returns_not_found_in_the_unified_format(): void
    {
        $this->actingAsBorrower();

        $this->withHeader('Accept-Language', 'en')
            ->getJson(route('v1.books.show', 999))
            ->assertNotFound()
            ->assertJsonPath('success', false)
            ->assertJsonPath('code', 'NOT_FOUND')
            ->assertJsonPath('message', 'The requested resource was not found.');
    }

    private function assertSearchFinds(string $term, Book $expected): void
    {
        $this->getJson(route('v1.books.index', ['search' => $term]))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $expected->id);
    }
}
