<?php

use App\Support\PageCopy;

it('shapes stored copy for the API and omits empty values', function () {
    $shape = PageCopy::apiShape([
        'copy.hero.eyebrow' => 'Hi',
        'copy.hero.intro' => '',
        'copy.aboutIntro.paragraphs' => ['A', 'B'],
        'copy.contact.body' => null,
        'copy.philosophy.body' => [],
    ]);

    expect($shape)->toBe([
        'hero' => ['eyebrow' => 'Hi'],
        'aboutIntro' => ['paragraphs' => ['A', 'B']],
    ]);
});

it('converts form input into one setting per registry field', function () {
    $settings = PageCopy::toSettings(['copy' => [
        'hero' => ['eyebrow' => '  Hello  ', 'intro' => ''],
        'aboutIntro' => ['paragraphs' => "One\n\nTwo\n\n\nThree"],
        'bogus' => ['field' => 'ignored'],
    ]]);

    $fieldCount = collect(PageCopy::sections())->sum(fn (array $section) => count($section['fields']));

    expect($settings)->toHaveCount($fieldCount)
        ->and($settings['copy.hero.eyebrow'])->toBe('Hello')
        ->and($settings['copy.hero.intro'])->toBeNull()
        ->and($settings['copy.aboutIntro.paragraphs'])->toBe(['One', 'Two', 'Three'])
        ->and($settings)->not->toHaveKey('copy.bogus.field');
});

it('lists defaults without empty values and the full tree with them', function () {
    expect(PageCopy::defaults())
        ->toHaveKey('copy.hero.eyebrow', 'Developer · Designer · Creator · Traveler')
        ->not->toHaveKey('copy.notes.footnote')
        ->and(PageCopy::defaultTree()['notes']['footnote'])->toBe('');
});

it('joins paragraphs with a blank line for editing', function () {
    $values = PageCopy::formValues(['copy.aboutIntro.paragraphs' => ['One', 'Two'], 'copy.hero.eyebrow' => 'Hi']);

    expect($values['aboutIntro']['paragraphs'])->toBe("One\n\nTwo")
        ->and($values['hero']['eyebrow'])->toBe('Hi')
        ->and($values['hero']['intro'])->toBe('');
});

it('builds validation rules for every field', function () {
    $rules = PageCopy::rules();

    expect($rules['copy.hero.eyebrow'])->toBe(['nullable', 'string', 'max:255'])
        ->and($rules['copy.aboutIntro.paragraphs'])->toBe(['nullable', 'string', 'max:4000']);
});

it('ships a default heading for the story gallery', function () {
    expect(PageCopy::defaultTree()['travelPage']['galleryTitle'])->toBe('Gallery');
});
