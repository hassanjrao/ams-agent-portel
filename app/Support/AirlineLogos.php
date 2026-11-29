<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Logos shipped with the portal (resources/airline-logos/<CODE>.png, taken from each airline's
 * Wikipedia article and trimmed to a 400x160 transparent canvas), and where an airline's logo
 * lives once set: the public disk, under airlines/.
 *
 * A bundled logo is only given to an airline whose name matches as well as its code, because
 * codes get reused: RX is Riyadh Air's, but an airline saved as "South Air" with RX must not
 * get the Riyadh Air logo.
 */
class AirlineLogos
{
    public const DISK = 'public';

    public const DIRECTORY = 'airlines';

    /**
     * IATA code => names the bundled logo may be given to.
     *
     * @var array<string, list<string>>
     */
    public const BUNDLED = [
        'SV' => ['Saudia', 'Saudi Arabian Airlines', 'Saudi Airlines'],
        'PF' => ['AirSial', 'Air Sial'],
        'PK' => ['PIA', 'Pakistan International Airlines', 'Pakistan International'],
        'PA' => ['Airblue', 'Air Blue'],
        '9P' => ['Fly Jinnah', 'FlyJinnah'],
        'OV' => ['SalamAir', 'Salam Air'],
        'G9' => ['Air Arabia'],
        'FZ' => ['flydubai', 'Fly Dubai'],
        'XY' => ['flynas', 'Fly Nas'],
        'F3' => ['flyadeal', 'Fly Adeal'],
        'QR' => ['Qatar Airways', 'Qatar'],
        'EK' => ['Emirates', 'Emirates Airline'],
        'RX' => ['Riyadh Air'],
        'ER' => ['Serene Air', 'SereneAir'],
        'EY' => ['Etihad', 'Etihad Airways'],
        'WY' => ['Oman Air'],
        'GF' => ['Gulf Air'],
        'TK' => ['Turkish Airlines', 'Turkish'],
        'KU' => ['Kuwait Airways'],
        'J9' => ['Jazeera Airways', 'Jazeera'],
        'BA' => ['British Airways'],
        'VS' => ['Virgin Atlantic'],
    ];

    /**
     * The bundled logo file for this airline, or null when there is none or the name doesn't match.
     */
    public static function bundledFor(string $code, string $name): ?string
    {
        $code = strtoupper(trim($code));
        $names = self::BUNDLED[$code] ?? null;
        $path = resource_path("airline-logos/{$code}.png");
        if ($names === null || ! is_file($path)) {
            return null;
        }

        $given = self::normalise($name);
        foreach ($names as $known) {
            if ($given !== '' && $given === self::normalise($known)) {
                return $path;
            }
        }

        return null;
    }

    /**
     * Copy a bundled logo onto the public disk. Returns the stored path, for airlines.logo_path.
     */
    public static function storeBundled(string $code, string $file): string
    {
        $path = self::DIRECTORY.'/'.strtolower($code).'-'.Str::lower(Str::random(8)).'.png';
        Storage::disk(self::DISK)->put($path, (string) file_get_contents($file));

        return $path;
    }

    public static function url(?string $path): ?string
    {
        return $path ? Storage::disk(self::DISK)->url($path) : null;
    }

    public static function delete(?string $path): void
    {
        if ($path) {
            Storage::disk(self::DISK)->delete($path);
        }
    }

    // "Saudia", "SAUDIA " and "saudia." all match.
    private static function normalise(string $name): string
    {
        return (string) preg_replace('/[^a-z0-9]/', '', strtolower($name));
    }
}
