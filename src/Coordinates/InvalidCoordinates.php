<?php

declare(strict_types=1);

namespace Cowegis\Bundle\ContaoGeocodeWidget\Coordinates;

use InvalidArgumentException;

/**
 * Thrown when a value does not contain valid coordinates.
 *
 * @psalm-suppress ClassMustBeFinal
 */
class InvalidCoordinates extends InvalidArgumentException
{
}
