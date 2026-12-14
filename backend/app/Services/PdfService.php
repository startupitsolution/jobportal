<?php

namespace App\Services;

use Illuminate\Http\Response;

/**
 * HTML → PDF generation. Uses dompdf when installed
 * (`composer require barryvdh/laravel-dompdf` or dompdf/dompdf).
 * Graceful fallback: returns the printable HTML page with a print prompt.
 */
class PdfService
{
    public function fromHtml(string $html, string $filename = 'document.pdf')
    {
        if (class_exists(\Barryvdh\DomPDF\Facade\Pdf::class)) {
            return \Barryvdh\DomPDF\Facade\Pdf::loadHTML($html)
                ->setPaper('a4')
                ->download($filename);
        }

        if (class_exists(\Dompdf\Dompdf::class)) {
            $dompdf = new \Dompdf\Dompdf();
            $dompdf->loadHtml($html);
            $dompdf->setPaper('A4');
            $dompdf->render();
            return response($dompdf->output(), 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            ]);
        }

        // Fallback: printable HTML — user can Ctrl+P → Save as PDF
        $printable = str_replace('</body>',
            '<script>window.onload=function(){window.print();}</script></body>', $html);
        return response($printable, 200, ['Content-Type' => 'text/html']);
    }
}
