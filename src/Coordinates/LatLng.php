<?php

declare(strict_types=1);

namespace Cowegis\Bundle\ContaoGeocodeWidget\Coordinates;

use Cowegis\GeoJson\Position\Coordinates;

use function count;
use function explode;
use function implode;
use function is_float;
use function is_int;
use function is_numeric;
use function is_string;
use function rtrim;
use function sprintf;
use function str_contains;
use function strtolower;
use function trim;
use function var_export;

/**
 * Creates validated coordinates and converts them from and to the "latitude,longitude[,altitude]" notation.
 */
final class LatLng
{
    /**
     * Create coordinates and validate that latitude and longitude are in the valid range.
     *
     * @throws InvalidCoordinates When a value is not numeric or not in the valid range.
     */
    public static function create(mixed $latitude, mixed $longitude, mixed $altitude = null): Coordinates
    {
        $latitude  = self::toFloat($latitude);
        $longitude = self::toFloat($longitude);

        if ($latitude < -90 || $latitude > 90) {
            throw new InvalidCoordinates(sprintf('Latitude "%s" is out of range.', $latitude));
        }

        if ($longitude < -180 || $longitude > 180) {
            throw new InvalidCoordinates(sprintf('Longitude "%s" is out of range.', $longitude));
        }

        return new Coordinates($longitude, $latitude, $altitude === null ? null : self::toFloat($altitude));
    }

    /**
     * Parse the "latitude,longitude[,altitude]" notation. An empty string results in null.
     *
     * @throws InvalidCoordinates When the value is not a valid notation.
     */
    public static function parse(string $value): Coordinates|null
    {
        $value = trim($value);
        if ($value === '') {
            return null;
        }

        $parts = explode(',', $value);
        if (count($parts) < 2 || count($parts) > 3) {
            throw new InvalidCoordinates(sprintf('Invalid coordinates "%s" given.', $value));
        }

        return self::create($parts[0], $parts[1], $parts[2] ?? null);
    }

    /**
     * Convert the coordinates to the "latitude,longitude[,altitude]" notation.
     */
    public static function toString(Coordinates $coordinates): string
    {
        $parts = [self::format($coordinates->latitude()), self::format($coordinates->longitude())];

        $altitude = $coordinates->altitude();
        if ($altitude !== null) {
            $parts[] = self::format($altitude);
        }

        return implode(',', $parts);
    }

    /**
     * Format a coordinate value as decimal number without exponent and without loss of precision.
     */
    public static function format(float $value): string
    {
        $formatted = var_export($value, true);

        if (str_contains(strtolower($formatted), 'e')) {
            $formatted = rtrim(rtrim(sprintf('%.15F', $value), '0'), '.');
        }

        if (str_contains($formatted, '.')) {
            $formatted = rtrim(rtrim($formatted, '0'), '.');
        }

        return $formatted === '-0' ? '0' : $formatted;
    }

    /** @throws InvalidCoordinates When the value is not numeric. */
    private static function toFloat(mixed $value): float
    {
        if (is_string($value)) {
            $value = trim($value);
        }

        if (is_int($value) || is_float($value) || (is_string($value) && is_numeric($value))) {
            return (float) $value;
        }

        throw new InvalidCoordinates('Coordinate value has to be numeric.');
    }
}
