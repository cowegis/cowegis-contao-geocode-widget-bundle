<?php

declare(strict_types=1);

namespace Cowegis\Bundle\ContaoGeocodeWidget\Coordinates;

use Cowegis\GeoJson\Position\Coordinates;

/**
 * Converts between the value stored in the data container and the coordinates.
 *
 * The storage is configured by its class name in eval.coordinateStorage. Implementations must not require any
 * constructor arguments.
 */
interface CoordinateStorage
{
    /**
     * Decode the stored value. An empty value results in null.
     *
     * @throws InvalidCoordinates When the stored value does not contain valid coordinates.
     */
    public function decode(mixed $value): Coordinates|null;

    /**
     * Encode the coordinates to the value being stored. Null means that no coordinates are given.
     */
    public function encode(Coordinates|null $coordinates): mixed;
}
