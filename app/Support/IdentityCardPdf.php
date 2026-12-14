<?php

namespace App\Support;

class IdentityCardPdf
{
    /** @param array<string, string> $details */
    public function render(string $title, array $details, ?string $photoPath): string
    {
        $image = $this->photo($photoPath);
        $content = "0.96 0.98 1 rg 0 0 595 440 re f\n0.07 0.35 0.55 rg 0 355 595 85 re f\n";
        $content .= $this->text((string) config('app.name'), 25, 405, 16, true);
        $content .= $this->text($title, 25, 376, 12, true);
        if ($image !== null) {
            $content .= "q 98 0 0 130 25 195 cm /Photo Do Q\n";
        } else {
            $content .= "0.85 0.9 0.95 rg 25 195 98 130 re f\n";
            $content .= $this->text('FOTO', 54, 254, 12);
        }
        $position = 326;
        foreach ($details as $label => $value) {
            $content .= $this->text($label, 145, $position, 9);
            $position -= 17;
            foreach (explode("\n", wordwrap($value, 58)) as $line) {
                $content .= $this->text($line, 145, $position, 11);
                $position -= 14;
            }
            $position -= 6;
        }
        $content .= $this->text('Identitas digital - '.now()->format('d/m/Y'), 25, 20, 8);
        $objects = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 440] /Resources << /Font << /F1 4 0 R >>'.($image !== null ? ' /XObject << /Photo 6 0 R >>' : '').' >> /Contents 5 0 R >>',
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>',
            '<< /Length '.strlen($content).">>\nstream\n".$content.'endstream',
        ];
        if ($image !== null) {
            $objects[] = '<< /Type /XObject /Subtype /Image /Width 294 /Height 390 /ColorSpace /DeviceRGB /BitsPerComponent 8 /Filter /DCTDecode /Length '.strlen($image).">>\nstream\n".$image."\nendstream";
        }
        $document = "%PDF-1.4\n";
        $offsets = [0];
        foreach ($objects as $index => $object) {
            $offsets[] = strlen($document);
            $document .= ($index + 1)." 0 obj\n".$object."\nendobj\n";
        }
        $xref = strlen($document);
        $document .= 'xref'."\n0 ".count($offsets)."\n0000000000 65535 f \n";
        foreach (array_slice($offsets, 1) as $offset) {
            $document .= sprintf("%010d 00000 n \n", $offset);
        }

        return $document.'trailer << /Size '.count($offsets).' /Root 1 0 R >>'."\nstartxref\n".$xref."\n%%EOF\n";
    }

    private function text(string $value, int $x, int $y, int $size, bool $white = false): string
    {
        $encoded = iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $value);
        $escaped = str_replace(['\\', '(', ')', "\r", "\n"], ['\\\\', '\\(', '\\)', ' ', ' '], $encoded === false ? '' : $encoded);

        return ($white ? '1 1 1' : '0.12 0.18 0.26')." rg BT /F1 {$size} Tf {$x} {$y} Td ({$escaped}) Tj ET\n";
    }

    private function photo(?string $path): ?string
    {
        if ($path === null || ! is_file($path) || ! extension_loaded('gd')) {
            return null;
        }
        $source = @imagecreatefromstring(file_get_contents($path));
        if ($source === false) {
            return null;
        }
        $thumbnail = imagecreatetruecolor(294, 390);
        imagefill($thumbnail, 0, 0, imagecolorallocate($thumbnail, 255, 255, 255));
        $scale = min(294 / imagesx($source), 390 / imagesy($source));
        $width = (int) round(imagesx($source) * $scale);
        $height = (int) round(imagesy($source) * $scale);
        imagecopyresampled($thumbnail, $source, (int) ((294 - $width) / 2), (int) ((390 - $height) / 2), 0, 0, $width, $height, imagesx($source), imagesy($source));
        ob_start();
        imagejpeg($thumbnail, null, 90);
        $bytes = ob_get_clean();

        return $bytes === false ? null : $bytes;
    }
}
