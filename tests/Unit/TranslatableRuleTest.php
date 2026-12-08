<?php

use Illuminate\Support\Facades\Validator;
use MahmoudAbdelhamid\Transloquent\Rules\TranslatableRule;

function validateName(mixed $value, ?TranslatableRule $rule = null): array
{
    $validator = Validator::make(['name' => $value], ['name' => [$rule ?? new TranslatableRule()]]);

    return $validator->errors()->get('name');
}

it('passes valid input', function () {
    expect(validateName(['en' => 'Chair', 'ar' => 'كرسي']))->toBe([]);
});

it('rejects null unless nullable', function () {
    expect(validateName(null))->toBe(['The name field is required.'])
        ->and(validateName(null, new TranslatableRule(nullable: true)))->toBe([]);
});

it('rejects non-array values', function () {
    expect(validateName('Chair')[0])->toContain('must be an object with locale keys');
});

it('rejects an empty array', function () {
    expect(validateName([]))->toBe(['The name must contain at least one locale.']);
});

it('requires the default locale', function () {
    expect(validateName(['ar' => 'كرسي']))->toBe(['The name must include the "en" locale.']);

    config()->set('transloquent.default_locale', 'ar');
    expect(validateName(['ar' => 'كرسي']))->toBe([]);
});

it('supports a custom required locale', function () {
    $rule = new TranslatableRule(requiredLocale: 'ar');

    expect(validateName(['en' => 'Chair'], $rule))->toBe(['The name must include the "ar" locale.'])
        ->and(validateName(['ar' => 'كرسي'], $rule))->toBe([]);
});

it('rejects locales outside the whitelist', function () {
    config()->set('transloquent.allowed_locales', ['en', 'ar']);

    expect(validateName(['en' => 'Chair', 'fr' => 'Chaise']))->toBe(['The locale "fr" is not supported in name.'])
        ->and(validateName(['en' => 'Chair', 'ar' => 'كرسي']))->toBe([]);
});

it('rejects non-string values', function () {
    expect(validateName(['en' => 123]))->toBe(['The value for locale "en" in name must be a string.'])
        ->and(validateName(['en' => ['nested']]))->toBe(['The value for locale "en" in name must be a string.']);
});

it('rejects blank values unless nullable', function () {
    expect(validateName(['en' => '   ']))->toBe(['The value for locale "en" in name cannot be empty.'])
        ->and(validateName(['en' => ''], new TranslatableRule(nullable: true)))->toBe([]);
});

it('enforces min and max length', function () {
    $rule = new TranslatableRule(min: 3, max: 5);

    expect(validateName(['en' => 'ab'], $rule))->toBe(['The value for locale "en" in name must be at least 3 characters.'])
        ->and(validateName(['en' => 'abcdef'], $rule))->toBe(['The value for locale "en" in name must not exceed 5 characters.'])
        ->and(validateName(['en' => 'abcd'], $rule))->toBe([]);
});

it('counts multibyte characters correctly', function () {
    // "كرسي" is 4 characters but 8 bytes
    expect(validateName(['en' => 'Chair', 'ar' => 'كرسي'], new TranslatableRule(max: 5)))->toBe([]);
});
