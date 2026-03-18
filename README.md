# Laravel Translatable

Polymorphic, API-friendly translation package for Laravel.

---

## Installation

```bash
composer require mahmoud-abdelhamid1/transloquent
php artisan migrate
```

Optionally publish config:
```bash
php artisan vendor:publish --tag=transloquent-config
```

---

## Setup

### 1. Register the middleware

**Laravel 11+ (`bootstrap/app.php`)**
```php
->withMiddleware(function (Middleware $middleware) {
    $middleware->api(append: [
        \MahmoudAbdelhamid\Transloquent\Http\Middleware\SetLocaleMiddleware::class,
    ]);
})
```

**Laravel 10 (`app/Http/Kernel.php`)**
```php
protected $middlewareGroups = [
    'api' => [
        // ...
        \MahmoudAbdelhamid\Transloquent\Http\Middleware\SetLocaleMiddleware::class,
    ],
];
```

Or apply to specific route groups:
```php
Route::middleware(['api', 'set.locale'])->group(function () {
    // ...
});
```

---

### 2. Add the trait to your model

```php
use MahmoudAbdelhamid\Transloquent\Traits\HasTranslations;

class Product extends Model
{
    use HasTranslations;

    // Declare which fields are translatable
    protected array $translatable = ['name', 'description'];
}
```

---

## Usage

### Storing translations

```php
// Single field, single locale
$product->setTranslation('name', 'en', 'Chair')->save();

// Multiple fields for one locale
$product->setTranslationsForLocale('en', [
    'name'        => 'Chair',
    'description' => 'A comfortable chair',
])->save();

// Multiple locales at once
$product->setTranslationsArray([
    'en' => ['name' => 'Chair',  'description' => 'A comfortable chair'],
    'ar' => ['name' => 'كرسي',   'description' => 'كرسي مريح'],
    'fr' => ['name' => 'Chaise', 'description' => 'Une chaise confortable'],
])->save();
```

### Reading translations

The trait intercepts `getAttribute` transparently. The active locale from `App::getLocale()` is used automatically — set by the middleware from `Accept-Language`.

```php
// Request with: Accept-Language: ar
$product->name;         // "كرسي"
$product->description;  // "كرسي مريح"

// Force a specific locale
$product->getTranslation('name', 'fr'); // "Chaise"

// Get all locales for a key
$product->getTranslations('name');
// ['en' => 'Chair', 'ar' => 'كرسي', 'fr' => 'Chaise']
```

### Eager loading (avoid N+1)

```php
// Load translations for current locale + default locale
$products = Product::withTranslations()->get();

// Load translations for a specific locale only
$products = Product::withTranslations('ar')->get();
```

### Helper function

```php
translatable($product, 'name');         // uses app locale
translatable($product, 'name', 'ar');   // force locale
```

---

## Fallback Chain

```
Requested locale → Default locale (en) → First available locale → null
```

Example: request is `fr`, no French translation exists:
- Try `fr` → not found
- Try `en` → found ✓ → return English value

---

## Config

```php
// config/translatable.php
return [
    'default_locale'  => 'en',
    'allowed_locales' => ['en', 'ar', 'fr'],  // empty = allow all
    'locale_header'   => 'Accept-Language',
    'table'           => 'translations',
];
```

---

## Database Schema

```
translations
─────────────────────────────────────────────────────
id                 bigint      PK
translatable_id    bigint      ─┐ polymorphic
translatable_type  string      ─┘
locale             string(10)  e.g. "en", "ar"
key                string      e.g. "name", "description"
value              text
created_at / updated_at

UNIQUE (translatable_id, translatable_type, locale, key)
```

---

## API Request Example

```http
GET /api/products/1 HTTP/1.1
Accept-Language: ar
```

```json
{
  "id": 1,
  "name": "كرسي",
  "description": "كرسي مريح"
}
```

---

## Translation Modes

Control the shape of translatable fields per request using the `X-Translation-Mode` header.

| Header value | Returns |
|---|---|
| `current` (default) | Resolved value for the active locale |
| `all` | All locales as a nested object |

```http
# mode=current (default) — for list/read pages
GET /api/products/1
Accept-Language: ar

{
  "id": 1,
  "name": "كرسي",
  "description": "كرسي مريح"
}
```

```http
# mode=all — for edit/admin pages
GET /api/products/1
X-Translation-Mode: all

{
  "id": 1,
  "name": { "en": "Chair", "ar": "كرسي", "fr": "Chaise" },
  "description": { "en": "A comfortable chair", "ar": "كرسي مريح" }
}
```

The default mode when the header is absent is set in config:
```php
'default_mode' => 'current',  // or 'all'
```

---

## Setup — Middleware

Register both middlewares. They are independent and can be applied separately.

**Laravel 11+ (`bootstrap/app.php`)**
```php
->withMiddleware(function (Middleware $middleware) {
    $middleware->api(append: [
        \MahmoudAbdelhamid\Transloquent\Http\Middleware\SetLocaleMiddleware::class,
        \MahmoudAbdelhamid\Transloquent\Http\Middleware\TranslationModeMiddleware::class,
    ]);
})
```

Or use aliases on specific route groups:
```php
Route::middleware(['api', 'set.locale', 'translation.mode'])->group(function () {
    // ...
});
```

---

## API Resources

Extend `TranslatableResource` and spread `translationFields()` for your translatable fields:

```php
use MahmoudAbdelhamid\Transloquent\Http\Resources\TranslatableResource;

class ProductResource extends TranslatableResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'         => $this->id,
            'price'      => $this->price,
            'created_at' => $this->created_at,

            // Automatically returns current or all based on X-Translation-Mode
            ...$this->translationFields($request),
        ];
    }
}
```

---

## Validation

Use `TranslatableRule` in any `FormRequest` for translatable fields.

```php
use MahmoudAbdelhamid\Transloquent\Rules\TranslatableRule;

class StoreProductRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'price'       => ['required', 'numeric'],

            // Required: must include 'en', at least one locale
            'name'        => ['required', new TranslatableRule()],

            // Optional field, values can be empty strings
            'description' => ['nullable', new TranslatableRule(nullable: true)],

            // With length constraints
            'slug'        => ['required', new TranslatableRule(min: 3, max: 80)],
        ];
    }
}
```

**Expected request body:**
```json
{
  "price": 99,
  "name": {
    "en": "Chair",
    "ar": "كرسي"
  },
  "description": {
    "en": "A comfortable chair"
  }
}
```

**Validation errors:**
```json
{
  "errors": {
    "name": ["The name must include the \"en\" locale."],
    "slug": ["The value for locale \"ar\" in slug must be at least 3 characters."]
  }
}
```

**In your controller, store translations directly:**
```php
public function store(StoreProductRequest $request)
{
    $product = Product::create($request->only('price'));

    $product->setTranslationsArray([
        ...$request->only(['name', 'description'])
    ])->save();

    return new ProductResource($product);
}
```

---

## Pagination

`ResourceCollection` handles pagination natively — translation mode is applied to every item automatically.

### Option A — No dedicated collection class (simplest)

```php
// Controller
public function index()
{
    $products = Product::withTranslations()->paginate(15);
    return ProductResource::collection($products);
}
```

Laravel wraps each item in `ProductResource`, so `translationFields()` runs per item. ✅

### Option B — Dedicated collection class (recommended for custom meta)

```php
use MahmoudAbdelhamid\Transloquent\Http\Resources\TranslatableCollection;

class ProductCollection extends TranslatableCollection
{
    public string $collects = ProductResource::class;
}
```

```php
// Controller
public function index()
{
    return new ProductCollection(Product::withTranslations()->paginate(15));
}
```

**Response shape:**
```json
{
  "data": [
    { "id": 1, "name": "Chair", "price": 99 },
    { "id": 2, "name": "Table", "price": 199 }
  ],
  "meta": {
    "current_page": 1,
    "last_page": 4,
    "per_page": 15,
    "total": 60,
    "translation_mode": "current"
  },
  "links": {
    "first": "http://api.example.com/products?page=1",
    "last":  "http://api.example.com/products?page=4",
    "prev":  null,
    "next":  "http://api.example.com/products?page=2"
  }
}
```

The `translation_mode` in `meta` reflects what was actually applied — useful for the frontend to know whether it received resolved values or all-locale objects.

### ⚠️ What NOT to do

```php
// ❌ Bypasses TranslatableResource entirely — mode=all ignored
return response()->json(Product::paginate(15));

// ❌ Same problem — toArray() on the paginator skips Resources
return Product::paginate(15);
```

Always return through a Resource or ResourceCollection.
