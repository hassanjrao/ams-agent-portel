<?php

use App\Support\AirlineLogos;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Give the airlines already set up the logo shipped for them (resources/airline-logos),
     * where both the code and the name match. Airlines that already have a logo are left alone.
     */
    public function up(): void
    {
        DB::table('airlines')->whereNull('logo_path')->orderBy('id')->get(['id', 'name', 'code'])
            ->each(function (object $airline): void {
                $file = AirlineLogos::bundledFor($airline->code, $airline->name);
                if ($file === null) {
                    return;
                }

                DB::table('airlines')->where('id', $airline->id)->update([
                    'logo_path' => AirlineLogos::storeBundled($airline->code, $file),
                    'updated_at' => now(),
                ]);
            });
    }

    /**
     * Remove the logos this migration gave out (they're the only ones named <code>-<random>.png
     * that match a bundled logo; uploads keep their own names).
     */
    public function down(): void
    {
        DB::table('airlines')->whereNotNull('logo_path')->orderBy('id')->get(['id', 'code', 'logo_path'])
            ->each(function (object $airline): void {
                if (! preg_match('#^'.AirlineLogos::DIRECTORY.'/'.preg_quote(strtolower($airline->code), '#').'-[a-z0-9]{8}\.png$#', $airline->logo_path)) {
                    return;
                }

                AirlineLogos::delete($airline->logo_path);
                DB::table('airlines')->where('id', $airline->id)->update(['logo_path' => null]);
            });
    }
};
