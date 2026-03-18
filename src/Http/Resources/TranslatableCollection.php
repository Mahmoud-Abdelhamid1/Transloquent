<?php

namespace MahmoudAbdelhamid\Transloquent\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\ResourceCollection;

/**
 * Base collection resource for paginated translatable models.
 *
 * Extend this in your app and set $collects to your Resource class.
 *
 * Example:
 *
 *   class ProductCollection extends TranslatableCollection
 *   {
 *       public string $collects = ProductResource::class;
 *   }
 *
 * Usage in controller:
 *   return new ProductCollection(Product::withTranslations()->paginate(15));
 *
 * Or without a dedicated collection class:
 *   return ProductResource::collection(Product::withTranslations()->paginate(15));
 *
 * Both approaches correctly apply translation mode to every item.
 *
 * Response shape (paginated):
 * {
 *   "data": [ { "id": 1, "name": "Chair" }, ... ],
 *   "meta": {
 *     "current_page": 1,
 *     "last_page": 4,
 *     "per_page": 15,
 *     "total": 60,
 *     "translation_mode": "current"    ← reflected for client awareness
 *   },
 *   "links": { "first": "...", "last": "...", "prev": null, "next": "..." }
 * }
 */
abstract class TranslatableCollection extends ResourceCollection
{
    /**
     * Add translation_mode to the pagination meta so the client
     * knows which mode was actually applied.
     */
    public function paginationInformation(Request $request, array $paginated, array $default): array
    {
        $default['meta']['translation_mode'] = $request->attributes->get(
            'translation_mode',
            config('transloquent.default_mode', 'current')
        );

        return $default;
    }

    /**
     * Extend this to add extra meta fields to paginated responses.
     *
     * Example:
     *   public function with(Request $request): array
     *   {
     *       return ['available_locales' => config('transloquent.allowed_locales')];
     *   }
     */
    public function with(Request $request): array
    {
        return [];
    }
}
