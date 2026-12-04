<?php

declare(strict_types=1);

namespace Cowegis\Bundle\ContaoGeocodeWidget\Widget;

use Cowegis\Bundle\ContaoGeocodeWidget\Coordinates\IncompleteCoordinates;
use Cowegis\Bundle\ContaoGeocodeWidget\Coordinates\InvalidCoordinates;
use Cowegis\Bundle\ContaoGeocodeWidget\Coordinates\LatLng;
use Cowegis\GeoJson\Position\Coordinates;

use function is_array;
use function is_scalar;
use function trim;

/**
 * Defines how the coordinates are entered in the widget (eval.coordinateInput).
 */
enum CoordinateInput: string
{
    /** One input containing the comma separated "latitude,longitude" value. */
    case Combined = 'combined';

    /** Two inputs, one for the latitude and one for the longitude. */
    case Split = 'split';

    /**
     * Get the inputs of the widget.
     *
     * @return list<array{key: string, name: string, id: string}>
     */
    public function fields(string $name, string $fieldId): array
    {
        return match ($this) {
            self::Combined => [['key' => 'combined', 'name' => $name, 'id' => $fieldId]],
            self::Split => [
                ['key' => 'latitude', 'name' => $name . '[latitude]', 'id' => $fieldId],
                ['key' => 'longitude', 'name' => $name . '[longitude]', 'id' => $fieldId . '_longitude'],
            ],
        };
    }

    /**
     * Get the input values for the given coordinates.
     *
     * @return array<string, string>
     */
    public function format(Coordinates|null $coordinates): array
    {
        return match ($this) {
            self::Combined => ['combined' => $coordinates instanceof Coordinates ? LatLng::toString($coordinates) : ''],
            self::Split => [
                'latitude'  => $coordinates instanceof Coordinates ? LatLng::format($coordinates->latitude()) : '',
                'longitude' => $coordinates instanceof Coordinates ? LatLng::format($coordinates->longitude()) : '',
            ],
        };
    }

    /**
     * Normalize the submitted value to the input values.
     *
     * @return array<string, string>
     */
    public function normalize(mixed $submitted): array
    {
        return match ($this) {
            self::Combined => ['combined' => self::toString($submitted)],
            self::Split => [
                'latitude'  => self::toString(is_array($submitted) ? ($submitted['latitude'] ?? '') : ''),
                'longitude' => self::toString(is_array($submitted) ? ($submitted['longitude'] ?? '') : ''),
            ],
        };
    }

    /**
     * Parse the normalized input values.
     *
     * @param array<string, string> $values
     *
     * @throws InvalidCoordinates When the values are invalid or incomplete.
     */
    public function parse(array $values): Coordinates|null
    {
        if ($this === self::Combined) {
            return LatLng::parse($values['combined'] ?? '');
        }

        $latitude  = $values['latitude'] ?? '';
        $longitude = $values['longitude'] ?? '';

        if ($latitude === '' && $longitude === '') {
            return null;
        }

        if ($latitude === '' || $longitude === '') {
            throw new IncompleteCoordinates('Latitude and longitude have to be given.');
        }

        return LatLng::create($latitude, $longitude);
    }

    private static function toString(mixed $value): string
    {
        return is_scalar($value) ? trim((string) $value) : '';
    }
}
