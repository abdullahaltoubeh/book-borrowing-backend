<?php

namespace Tests\Unit;

use Illuminate\Support\Arr;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Every user-facing string must exist in both Arabic and English, and every
 * placeholder (:name) must appear in both translations of the same line.
 */
class TranslationParityTest extends TestCase
{
    /**
     * @return array<string, array{string}>
     */
    public static function translationFiles(): array
    {
        return [
            'messages' => ['messages'],
            'enums' => ['enums'],
            'notifications' => ['notifications'],
            'validation' => ['validation'],
            'auth' => ['auth'],
            'pagination' => ['pagination'],
        ];
    }

    #[DataProvider('translationFiles')]
    public function test_arabic_and_english_define_the_same_keys(string $file): void
    {
        $arabic = Arr::dot($this->load('ar', $file));
        $english = Arr::dot($this->load('en', $file));

        $this->assertSame([], array_keys(array_diff_key($english, $arabic)), "Missing in lang/ar/{$file}.php");
        $this->assertSame([], array_keys(array_diff_key($arabic, $english)), "Missing in lang/en/{$file}.php");
    }

    #[DataProvider('translationFiles')]
    public function test_placeholders_match_between_languages(string $file): void
    {
        $arabic = Arr::dot($this->load('ar', $file));
        $english = Arr::dot($this->load('en', $file));

        foreach (array_intersect_key($english, $arabic) as $key => $englishLine) {
            $this->assertSame(
                $this->placeholders($englishLine),
                $this->placeholders($arabic[$key]),
                "Placeholders differ for {$file}.{$key}",
            );
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function load(string $locale, string $file): array
    {
        return require dirname(__DIR__, 2)."/lang/{$locale}/{$file}.php";
    }

    /**
     * @return list<string>
     */
    private function placeholders(mixed $line): array
    {
        preg_match_all('/:([a-z_]+)/i', (string) $line, $matches);
        $names = array_unique($matches[1]);
        sort($names);

        return $names;
    }
}
