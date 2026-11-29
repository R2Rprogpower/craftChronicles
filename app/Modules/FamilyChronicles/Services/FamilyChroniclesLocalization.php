<?php

declare(strict_types=1);

namespace App\Modules\FamilyChronicles\Services;

final class FamilyChroniclesLocalization
{
    /** @var array<string, array<string, string>> */
    private const CATEGORIES = [
        'uk' => [
            'roots' => 'Походження та родовід', 'childhood' => 'Дитинство й дім', 'family' => 'Родичі та сімейні традиції',
            'education' => 'Школа й освіта', 'relationships' => 'Дружба, кохання та стосунки', 'work' => 'Робота й покликання',
            'daily-life' => 'Побут і повсякденність', 'food' => 'Їжа та сімейна кухня', 'culture' => 'Культура, книжки, музика й кіно',
            'society' => 'Суспільство та історичний час', 'places' => 'Місця й подорожі', 'technology' => 'Техніка та зміни',
            'turning-points' => 'Переломні моменти', 'values' => 'Цінності та світогляд', 'legacy' => 'Досвід і спадщина',
        ],
        'en' => [
            'roots' => 'Origins and ancestry', 'childhood' => 'Childhood and home', 'family' => 'Relatives and family traditions',
            'education' => 'School and education', 'relationships' => 'Friendship, love and relationships', 'work' => 'Work and vocation',
            'daily-life' => 'Home and everyday life', 'food' => 'Food and family cooking', 'culture' => 'Culture, books, music and film',
            'society' => 'Society and historical context', 'places' => 'Places and travel', 'technology' => 'Technology and change',
            'turning-points' => 'Turning points', 'values' => 'Values and worldview', 'legacy' => 'Experience and legacy',
        ],
    ];

    /** @var array<string, array<string, string>> */
    private const RELATIONSHIPS = [
        'uk' => [
            'mother' => 'Мама', 'father' => 'Тато', 'parent' => 'Хтось із батьків', 'brother' => 'Брат', 'sister' => 'Сестра',
            'sibling' => 'Брат або сестра', 'spouse' => 'Чоловік або дружина', 'son' => 'Син', 'daughter' => 'Донька',
            'child' => 'Дитина', 'grandmother' => 'Бабуся', 'grandfather' => 'Дідусь', 'grandparent' => 'Бабуся або дідусь',
            'grandson' => 'Онук', 'granddaughter' => 'Онука', 'grandchild' => 'Онук або онука', 'other' => 'Інший зв’язок',
        ],
        'en' => [
            'mother' => 'Mother', 'father' => 'Father', 'parent' => 'Parent', 'brother' => 'Brother', 'sister' => 'Sister',
            'sibling' => 'Sibling', 'spouse' => 'Spouse', 'son' => 'Son', 'daughter' => 'Daughter', 'child' => 'Child',
            'grandmother' => 'Grandmother', 'grandfather' => 'Grandfather', 'grandparent' => 'Grandparent',
            'grandson' => 'Grandson', 'granddaughter' => 'Granddaughter', 'grandchild' => 'Grandchild', 'other' => 'Other relationship',
        ],
    ];

    /**
     * @param  array<string, string>  $russian
     * @return array<string, string>
     */
    public function categories(string $locale, array $russian): array
    {
        return $this->overlay($locale, $russian, self::CATEGORIES);
    }

    /**
     * @param  array<string, string>  $russian
     * @return array<string, string>
     */
    public function relationships(string $locale, array $russian): array
    {
        return $this->overlay($locale, $russian, self::RELATIONSHIPS);
    }

    /**
     * @param  array<string, array{label:string, context:string, min_age:int|null, max_age:int|null}>  $stages
     * @return array<string, string>
     */
    public function stages(string $locale, array $stages): array
    {
        $labels = array_map(static fn (array $stage): string => $stage['label'], $stages);
        if ($locale === 'uk') {
            $labels['early-childhood'] = 'Раннє дитинство';
            $labels['age-76-plus'] = 'Старше 75 років';
            $labels['timeless'] = 'Поза періодом';
        } elseif ($locale === 'en') {
            $labels['early-childhood'] = 'Early childhood';
            $labels['age-76-plus'] = 'Older than 75';
            $labels['timeless'] = 'Any life period';
            foreach ($labels as $key => $label) {
                if (preg_match('/^age-(\d+)-(\d+)$/', $key, $match) === 1) {
                    $labels[$key] = "{$match[1]}–{$match[2]} years";
                }
            }
        }

        return $labels;
    }

    /** @return array{requested:string,interface:string,questions:string,fallback:string|null} */
    public function coverage(string $locale): array
    {
        return [
            'requested' => $locale,
            'interface' => $locale,
            'questions' => 'ru',
            'fallback' => $locale === 'ru' ? null : 'ru',
        ];
    }

    /**
     * @param  array<string, string>  $russian
     * @param  array<string, array<string, string>>  $catalogues
     * @return array<string, string>
     */
    private function overlay(string $locale, array $russian, array $catalogues): array
    {
        $translated = array_intersect_key($catalogues[$locale] ?? [], $russian);

        return [...$russian, ...$translated];
    }
}
