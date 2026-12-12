<?php

namespace Database\Seeders;

use App\Models\Book;
use App\Models\Category;
use Illuminate\Database\Seeder;

class CatalogSeeder extends Seeder
{
    public function run(): void
    {
        $catalog = [
            ['name_ar' => 'روايات', 'name_en' => 'Novels', 'description' => 'Arabic and world novels', 'books' => [
                ['title' => 'رجال في الشمس', 'author' => 'غسان كنفاني', 'quantity' => 5, 'price' => 1500],
                ['title' => 'موسم الهجرة إلى الشمال', 'author' => 'الطيب صالح', 'quantity' => 3, 'price' => 1750],
                ['title' => 'One Hundred Years of Solitude', 'author' => 'Gabriel García Márquez', 'quantity' => 4, 'price' => 2500],
                ['title' => '1984', 'author' => 'George Orwell', 'quantity' => 0, 'price' => 2000],
            ]],
            ['name_ar' => 'علوم الحاسوب', 'name_en' => 'Computer Science', 'description' => 'Programming and software engineering', 'books' => [
                ['title' => 'Clean Code', 'author' => 'Robert C. Martin', 'quantity' => 6, 'price' => 4500],
                ['title' => 'The Pragmatic Programmer', 'author' => 'Andrew Hunt', 'quantity' => 2, 'price' => 4200],
                ['title' => 'مقدمة في الخوارزميات', 'author' => 'توماس كورمن', 'quantity' => 3, 'price' => 5000],
            ]],
            ['name_ar' => 'تاريخ', 'name_en' => 'History', 'description' => 'History and civilizations', 'books' => [
                ['title' => 'مقدمة ابن خلدون', 'author' => 'ابن خلدون', 'quantity' => 4, 'price' => 3000],
                ['title' => 'Sapiens', 'author' => 'Yuval Noah Harari', 'quantity' => 5, 'price' => 3500],
            ]],
            ['name_ar' => 'تنمية ذاتية', 'name_en' => 'Self Development', 'description' => 'Personal growth', 'books' => [
                ['title' => 'Atomic Habits', 'author' => 'James Clear', 'quantity' => 7, 'price' => 2800],
                ['title' => 'فن اللامبالاة', 'author' => 'مارك مانسون', 'quantity' => 4, 'price' => 1800],
            ]],
        ];

        foreach ($catalog as $categoryData) {
            $books = $categoryData['books'];
            unset($categoryData['books']);

            $category = Category::updateOrCreate(['name_en' => $categoryData['name_en']], $categoryData);

            foreach ($books as $book) {
                Book::updateOrCreate(
                    ['title' => $book['title'], 'category_id' => $category->id],
                    $book + ['description' => "{$book['title']} — {$book['author']}"]
                );
            }
        }
    }
}
