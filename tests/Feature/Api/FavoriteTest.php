<?php

namespace Tests\Feature\Api;

use App\Models\Book;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class FavoriteTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_borrower_adds_a_book_to_favorites(): void
    {
        $borrower = $this->actingAsBorrower();
        $book = Book::factory()->create();

        $this->postJson(route('v1.favorites.store', $book))
            ->assertOk()
            ->assertJsonPath('data.id', $book->id)
            ->assertJsonPath('data.is_favorite', true);

        $this->assertDatabaseHas('favorites', ['user_id' => $borrower->id, 'book_id' => $book->id]);
    }

    public function test_adding_the_same_book_twice_keeps_a_single_favorite(): void
    {
        $this->actingAsBorrower();
        $book = Book::factory()->create();

        $this->postJson(route('v1.favorites.store', $book))->assertOk();
        $this->postJson(route('v1.favorites.store', $book))->assertOk();

        $this->assertDatabaseCount('favorites', 1);
    }

    public function test_borrower_removes_a_book_from_favorites(): void
    {
        $borrower = $this->actingAsBorrower();
        $book = Book::factory()->create();
        $borrower->favoriteBooks()->attach($book);

        $this->deleteJson(route('v1.favorites.destroy', $book))->assertOk();

        $this->assertDatabaseCount('favorites', 0);
    }

    public function test_borrower_lists_only_their_favorites_newest_first(): void
    {
        $borrower = $this->actingAsBorrower();
        [$older, $newer, $notMine] = Book::factory()->count(3)->create();
        $borrower->favoriteBooks()->attach($older, ['created_at' => now()->subDay()]);
        $borrower->favoriteBooks()->attach($newer, ['created_at' => now()]);
        User::factory()->create()->favoriteBooks()->attach($notMine);

        $this->getJson(route('v1.favorites.index'))
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $newer->id)
            ->assertJsonPath('data.1.id', $older->id)
            ->assertJsonPath('data.0.is_favorite', true)
            ->assertJsonPath('meta.total', 2);
    }

    public function test_deleted_books_disappear_from_favorites(): void
    {
        $borrower = $this->actingAsBorrower();
        $book = Book::factory()->create();
        $borrower->favoriteBooks()->attach($book);

        $book->delete();

        $this->getJson(route('v1.favorites.index'))->assertJsonCount(0, 'data');
    }

    public function test_catalog_marks_the_borrowers_favorites(): void
    {
        $borrower = $this->actingAsBorrower();
        $favorite = Book::factory()->create();
        $other = Book::factory()->create();
        $borrower->favoriteBooks()->attach($favorite);

        $this->getJson(route('v1.books.show', $favorite))->assertJsonPath('data.is_favorite', true);
        $this->getJson(route('v1.books.show', $other))->assertJsonPath('data.is_favorite', false);

        $flags = collect($this->getJson(route('v1.books.index'))->json('data'))->pluck('is_favorite', 'id');
        $this->assertTrue($flags[$favorite->id]);
        $this->assertFalse($flags[$other->id]);
    }

    public function test_unknown_book_cannot_be_favorited(): void
    {
        $this->actingAsBorrower();

        $this->postJson(route('v1.favorites.store', 999))->assertNotFound();
    }

    public function test_admin_has_no_favorites(): void
    {
        $this->actingAsAdmin();
        $book = Book::factory()->create();

        $this->postJson(route('v1.favorites.store', $book))->assertForbidden();
        $this->getJson(route('v1.books.show', $book))->assertJsonMissingPath('data.is_favorite');
    }
}
