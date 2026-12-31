<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\MoonShine\Fields;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use MoonShine\Contracts\Core\TypeCasts\DataWrapperContract;
use MoonShine\Crud\Exceptions\FileFieldException;
use MoonShine\UI\Fields\Image;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Bilder einer Medialibrary-Sammlung (spatie/laravel-medialibrary).
 *
 * Wert des Feldes sind die Media-IDs. Hochladen, Entfernen und Sortieren
 * (Drag & Drop) werden nach dem Speichern des Datensatzes übernommen,
 * damit auch neue Datensätze Bilder bekommen können.
 */
class MediaImages extends Image
{
    /** @var array<int, string> Vorschau-URL je Media-ID */
    protected array $urls = [];

    protected string $collection = 'images';

    protected string $conversion = 'thumb';

    /**
     * @param  array<int, string>  $extensions
     */
    public static function forCollection(string $label, string $collection, array $extensions = ['jpg', 'jpeg', 'png', 'webp', 'gif']): static
    {
        return static::make($label, $collection)
            ->collection($collection)
            ->allowedExtensions($extensions);
    }

    protected function booted(): void
    {
        parent::booted();

        $this->removable();

        // Kein Schreiben in eine Modellspalte – alles passiert in resolveAfterApply().
        $this->onApply(static fn (mixed $item): mixed => $item);
    }

    public function collection(string $collection): static
    {
        $this->collection = $collection;

        return $this;
    }

    /**
     * Konvertierung für die Vorschau; fehlt sie (noch), wird das Original gezeigt.
     */
    public function previewConversion(string $conversion): static
    {
        $this->conversion = $conversion;

        return $this;
    }

    /**
     * @param  array<string, mixed>  $raw
     */
    protected function prepareFill(array $raw = [], ?DataWrapperContract $casted = null): mixed
    {
        $model = $casted?->getOriginal();

        if (! $model instanceof HasMedia) {
            return [];
        }

        $media = $model->getMedia($this->collection);

        $this->urls = $media
            ->mapWithKeys(fn (Media $item): array => [
                (int) $item->getKey() => $item->hasGeneratedConversion($this->conversion)
                    ? $item->getUrl($this->conversion)
                    : $item->getUrl(),
            ])
            ->all();

        $ids = $media->map(static fn (Media $item): string => (string) $item->getKey())->values();

        return $this->isMultiple() ? $ids->all() : $ids->first();
    }

    /**
     * @return string[]
     */
    public function getFullPathValues(): array
    {
        $values = $this->toFormattedValue();

        if (blank($values)) {
            return [];
        }

        return Collection::wrap($values)
            ->map(fn (mixed $id): string => $this->urls[(int) $id] ?? '')
            ->all();
    }

    protected function resolveAfterApply(mixed $data): mixed
    {
        if (! $data instanceof HasMedia) {
            return $data;
        }

        $existing = $data->getMedia($this->collection);

        // Reihenfolge der behaltenen Bilder kommt aus den versteckten Feldern (Drag & Drop).
        $kept = $this->getRemainingValues()
            ->filter(static fn (mixed $id): bool => is_numeric($id))
            ->map(static fn (mixed $id): int => (int) $id)
            ->filter(static fn (int $id): bool => $existing->contains(static fn (Media $item): bool => (int) $item->getKey() === $id))
            ->unique()
            ->values();

        $existing
            ->reject(static fn (Media $item): bool => $kept->contains((int) $item->getKey()))
            ->each(static fn (Media $item): ?bool => $item->delete());

        $added = [];
        $uploads = $this->getRequestValue();

        foreach (Arr::wrap($uploads === false ? [] : $uploads) as $file) {
            if (! $file instanceof UploadedFile) {
                continue;
            }

            $extension = strtolower($file->getClientOriginalExtension());

            if (! $this->isAllowedExtension($extension)) {
                throw FileFieldException::extensionNotAllowed($extension);
            }

            // Original behalten: Laravel braucht die temporäre Datei im weiteren Request noch.
            $added[] = (int) $data->addMedia($file)
                ->preservingOriginal()
                ->usingFileName($file->hashName())
                ->toMediaCollection($this->collection)
                ->getKey();
        }

        $order = $kept->merge($added)->all();

        if (\count($order) > 1) {
            Media::setNewOrder($order);
        }

        if (method_exists($data, 'load')) {
            $data->load('media');
        }

        return $data;
    }

    /**
     * Beim Löschen des Datensatzes entfernt die Medialibrary die Dateien selbst.
     */
    protected function resolveAfterDestroy(mixed $data): mixed
    {
        return $data;
    }
}
