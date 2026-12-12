<?php

namespace App\Services;

use Illuminate\Http\Response;
use Mpdf\Config\ConfigVariables;
use Mpdf\Config\FontVariables;
use Mpdf\Mpdf;

class PdfExport
{
    public function download(string $html, string $filename, string $title, array $options = []): Response
    {
        $statement = (bool) ($options['statement'] ?? false);

        $tempDir = storage_path('app/mpdf');
        if (! is_dir($tempDir)) {
            mkdir($tempDir, 0775, true);
        }

        $fontDirs = (new ConfigVariables())->getDefaults()['fontDir'];
        $fontData = (new FontVariables())->getDefaults()['fontdata'];

        $mpdf = new Mpdf([
            'mode' => 'utf-8',
            'format' => $statement ? 'A4-L' : 'A4',
            'margin_left' => 12,
            'margin_right' => 12,
            'margin_top' => 12,
            'margin_bottom' => $statement ? 16 : 12,
            'margin_footer' => 6,
            'default_font' => 'cairo',

            'default_font_size' => 10,
            'fontDir' => array_merge($fontDirs, [storage_path('fonts')]),
            'fontdata' => $fontData + [
                'cairo' => [
                    'R' => 'Cairo-Regular.ttf',
                    'B' => 'Cairo-Bold.ttf',
                    'useOTL' => 0xFF,
                    'useKashida' => 75,
                ],
            ],
            'tempDir' => $tempDir,
            'autoScriptToLang' => true,
            'autoLangToFont' => true,
        ]);

        $mpdf->SetCreator(config('app.name'));
        $mpdf->SetTitle($title);
        $mpdf->SetDirectionality('rtl');
        $mpdf->shrink_tables_to_fit = 1;

        if ($statement) {
            $mpdf->SetHTMLFooter(
                '<div style="text-align:center; font-size:8pt; color:#607d73; border-top:1px solid #cbd5d0; padding-top:3px;">'
                .'صفحة {PAGENO} من {nbpg}</div>'
            );
        }

        $mpdf->WriteHTML($html);
        $content = $mpdf->Output($filename, 'S');

        return response($content, 200, [
            'Content-Type' => 'application/pdf',

            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'Content-Length' => (string) strlen($content),
        ]);
    }
}