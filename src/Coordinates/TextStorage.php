<?php

declare(strict_types=1);

namespace Cowegis\Bundle\ContaoGeocodeWidget\Coordinates;

use Cowegis\GeoJson\Position\Coordinates;
use Override;

use function is_string;

/**
 * Stores the coordinates as comma separated "latitude,longitude[,altitude]" string.
 */
final class TextStorage implements CoordinateStorage
{
    #[Override]
    public function decode(mixed $value): Coordinates|null
    {
        if ($value === null) {
            return null;
        }

        if (! is_string($value)) {
            throw new InvalidCoordinates('Stored coordinates have to be a string.');
        }

        return LatLng::parse($value);
    }

    #[Override]
    public function encode(Coordinates|null $coordinates): string
    {
        return $coordinates instanceof Coordinates ? LatLng::toString($coordinates) : '';
    }
}
