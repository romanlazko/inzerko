<?php

namespace App\Facades;

use Illuminate\Support\Facades\Facade;

class RapidApiTranslator extends Facade
{
    protected static function getFacadeAccessor()
    {
        return 'rapid-api-translator';
    }

    public static function translateToMultipleLanguages(string $text)
    {
        $instance = static::getFacadeRoot();

        foreach (config('translate.languages') as $key => $locale) {
            $translated[$key] = static::translateInParts($instance, $text, $key);
        }
        
        return $translated;
    }

    // The text travels in the URL, which the provider limits to 8 KB, so long texts are sent in parts.
    // A part is the whole rest of the text, or ends with a sentence or line, or with a word, or is cut.
    private const PARTS = '/\S(?:.{0,998}\S)?(?=\s*\z)'
        .'|\S.{0,999}(?:(?<=[.!?…])(?=\s)|(?<=\S)(?=\h*\R))'
        .'|\S(?:.{0,998}\S)?(?=\s)'
        .'|\S{1,1000}/su';

    private static function translateInParts($instance, string $text, string $language): string
    {
        return preg_replace_callback(self::PARTS, function ($part) use ($instance, $language) {
            return $instance->text($part[0])->to($language)->translate()->getTranslatedText()
                ?? throw new \RuntimeException("Translation service returned no translation for \"{$language}\"");
        }, $text);
    }
}
