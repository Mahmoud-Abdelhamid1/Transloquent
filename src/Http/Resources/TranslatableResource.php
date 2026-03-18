<?php

namespace MahmoudAbdelhamid\Transloquent\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use MahmoudAbdelhamid\Transloquent\Http\Middleware\TranslationModeMiddleware;
use MahmoudAbdelhamid\Transloquent\Traits\HasTranslations;

/**
 * Base resource for models that use HasTranslations.
 *
 * Extend this in your app and define $translatableFields, or use the
 * resolveTranslatableFields() override for dynamic field lists.
 *
 * Example:
 *
 *   class ProductResource extends TranslatableResource
 *   {
 *       public function toArray(Request $request): array
 *       {
 *           return [
 *               'id'    => $this->id,
 *               'price' => $this->price,
 *               ...$this->translationFields($request),
 *           ];
 *       }
 *   }
 */
abstract class TranslatableResource extends JsonResource
{
    /**
     * Resolve the translation fields for the current request mode.
     *
     * mode=current → ['name' => 'Chair', 'description' => '...']
     * mode=all     → ['name' => ['en' => 'Chair', 'ar' => 'كرسي'], ...]
     */
    protected function translationFields(Request $request): array
    {
        /** @var \Illuminate\Database\Eloquent\Model $model */
        $model = $this->resource;

        if (! in_array(HasTranslations::class, class_uses_recursive($model))) {
            return [];
        }

        $fields = $model->getTranslatableAttributes();
        $mode   = TranslationModeMiddleware::modeFromRequest($request);

        if ($mode === TranslationModeMiddleware::MODE_ALL) {
            return $this->resolveAllLocales($model, $fields);
        }

        return $this->resolveCurrentLocale($model, $fields);
    }

    // -------------------------------------------------------------------------
    // Internal resolvers
    // -------------------------------------------------------------------------

    private function resolveCurrentLocale(object $model, array $fields): array
    {
        $result = [];
        foreach ($fields as $field) {
            // getAttribute is already intercepted by the trait — just call it
            $result[$field] = $model->getAttribute($field);
        }
        return $result;
    }

    private function resolveAllLocales(object $model, array $fields): array
    {
        $result = [];
        foreach ($fields as $field) {
            // getTranslations returns ['en' => 'Chair', 'ar' => 'كرسي']
            $translations = $model->getTranslations($field);
            $result[$field] = empty($translations) ? (object) [] : $translations;
        }
        return $result;
    }
}
