<?php

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\File;

/**
 * @return array<string, string>
 */
function loadFlattenedLanguageKeys(string $locale): array
{
    $directory = lang_path($locale);
    $keys = [];

    if (! File::isDirectory($directory)) {
        return $keys;
    }

    foreach (File::allFiles($directory) as $file) {
        if ($file->getExtension() !== 'php') {
            continue;
        }

        $group = str_replace(
            ['/', '\\', '.php'],
            ['.', '.', ''],
            $file->getRelativePathname(),
        );

        /** @var array<string, mixed> $lines */
        $lines = require $file->getPathname();

        foreach (Arr::dot($lines) as $key => $value) {
            $keys["{$group}.{$key}"] = is_string($value) ? $value : '';
        }
    }

    ksort($keys);

    return $keys;
}

test('en and ka translation files contain the exact same keys with non-empty strings', function () {
    $enKeys = loadFlattenedLanguageKeys('en');
    $kaKeys = loadFlattenedLanguageKeys('ka');

    $missingInKa = array_values(array_diff_key($enKeys, $kaKeys));
    $missingInEn = array_values(array_diff_key($kaKeys, $enKeys));

    expect($enKeys)->not->toBeEmpty()
        ->and(array_keys(array_diff_key($enKeys, $kaKeys)))->toBe([], 'Keys missing in lang/ka')
        ->and(array_keys(array_diff_key($kaKeys, $enKeys)))->toBe([], 'Keys missing in lang/en')
        ->and($missingInKa)->toBe([])
        ->and($missingInEn)->toBe([]);

    foreach ($enKeys as $key => $value) {
        expect(trim($value))->not->toBe('', "Empty English translation for [{$key}]");
    }

    foreach ($kaKeys as $key => $value) {
        expect(trim($value))->not->toBe('', "Empty Georgian translation for [{$key}]");
    }
});
