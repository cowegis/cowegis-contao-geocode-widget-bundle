<?php

declare(strict_types=1);

namespace Cowegis\Bundle\ContaoGeocodeWidget\Coordinates;

use Cowegis\GeoJson\Geometry\GeometryObject;
use Cowegis\GeoJson\Geometry\Point;
use Cowegis\GeoJson\Position\Coordinates;
use JsonException;
use Override;

use function array_is_list;
use function count;
use function is_array;
use function is_string;
use function json_decode;
use function json_encode;
use function trim;

use const JSON_THROW_ON_ERROR;

/**
 * Stores the coordinates as GeoJSON point geometry, e.g. {"type":"Point","coordinates":[longitude,latitude]}.
 *
 * The stored value might be given as JSON string or as already decoded array.
 */
final class GeoJsonStorage implements CoordinateStorage
{
    #[Override]
    public function decode(mixed $value): Coordinates|null
    {
        if ($value === null || (is_string($value) && trim($value) === '')) {
            return null;
        }

        if (is_string($value)) {
            try {
                $value = json_decode($value, true, 512, JSON_THROW_ON_ERROR);
            } catch (JsonException $exception) {
                throw new InvalidCoordinates('Stored coordinates are no valid JSON.', 0, $exception);
            }
        }

        if (! is_array($value) || ($value['type'] ?? null) !== GeometryObject::POINT) {
            throw new InvalidCoordinates('Stored coordinates are no GeoJSON point.');
        }

        $position = $value['coordinates'] ?? null;
        if (! is_array($position) || ! array_is_list($position) || count($position) < 2 || count($position) > 3) {
            throw new InvalidCoordinates('Stored GeoJSON point has no valid position.');
        }

        return LatLng::create($position[1], $position[0], $position[2] ?? null);
    }

    #[Override]
    public function encode(Coordinates|null $coordinates): string|null
    {
        if (! $coordinates instanceof Coordinates) {
            return null;
        }

        return json_encode(new Point($coordinates), JSON_THROW_ON_ERROR);
    }
}
