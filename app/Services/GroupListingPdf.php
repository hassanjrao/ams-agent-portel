<?php

namespace App\Services;

use App\Models\Airline;
use App\Support\AirlineLogos;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Support\Facades\Storage;

/**
 * The "Find groups" list as an A4 landscape PDF: one table per airline and route, with the
 * airline's logo, every flight, seats left and the adult fare.
 */
class GroupListingPdf
{
    private const TIMEZONE = 'Asia/Karachi';

    public function filename(): string
    {
        return 'AMS-Group-Tickets_'.now()->timezone(self::TIMEZONE)->format('d-M-Y').'.pdf';
    }

    /**
     * @param  list<array<string, mixed>>  $blocks  GroupListing::blocks()
     * @param  array<string, mixed>  $filters  GroupListing::filters()
     */
    public function render(array $blocks, array $filters): string
    {
        $options = new Options;
        $options->set('defaultFont', 'DejaVu Sans');
        // Logos are inlined as data URIs: nothing is fetched from the web.
        $options->set('isRemoteEnabled', false);
        $options->set('isPhpEnabled', false);

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml(view('pdf.groups', $this->data($blocks, $filters))->render());
        $dompdf->setPaper('A4', 'landscape');
        $dompdf->render();

        return (string) $dompdf->output();
    }

    /**
     * @param  list<array<string, mixed>>  $blocks
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function data(array $blocks, array $filters): array
    {
        $logo = public_path('images/ams-logo.png');
        $disk = Storage::disk(AirlineLogos::DISK);
        // Each airline's logo file, read off the disk and inlined (the URL is for browsers).
        $logos = Airline::query()
            ->whereIn('code', array_unique(array_map(fn ($b) => $b['airline']['code'], $blocks)))
            ->whereNotNull('logo_path')
            ->pluck('logo_path', 'code')
            ->filter(fn (string $path) => $disk->exists($path))
            ->map(fn (string $path) => 'data:'.($disk->mimeType($path) ?: 'image/png').';base64,'.base64_encode((string) $disk->get($path)));

        foreach ($blocks as $i => $block) {
            $blocks[$i]['logo'] = $logos[$block['airline']['code']] ?? null;
        }

        return [
            'blocks' => $blocks,
            'total' => array_sum(array_map(fn ($b) => count($b['groups']), $blocks)),
            'filtered' => (bool) ($filters['type'] || $filters['airlines'] || $filters['sectors'] || $filters['date'] || $filters['search']),
            'amsLogo' => is_file($logo) ? 'data:image/png;base64,'.base64_encode((string) file_get_contents($logo)) : null,
            'issuedAt' => now()->timezone(self::TIMEZONE)->format('d M Y, H:i'),
        ];
    }
}
