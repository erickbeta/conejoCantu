<?php

namespace App\Services;

use App\Models\Subscription;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use ZipArchive;

class CredentialGeneratorService
{
    /**
     * Determina si el plan corresponde a Club Elite (o si incluye credencial personalizada Elite).
     */
    public static function isElitePlan(?string $planName): bool
    {
        if (!$planName) {
            return false;
        }

        return str_contains(mb_strtolower($planName, 'UTF-8'), 'elite');
    }

    /**
     * Genera automáticamente la credencial personalizada a partir de "public/credencial elite.pptx"
     * en formatos SVG (alta resolución integrable en web/impresión), PPTX personalizado y PNG (si GD está activo).
     *
     * @return array{svg_path: ?string, pptx_path: ?string, png_path: ?string, svg_url: ?string, pptx_url: ?string, png_url: ?string}
     */
    public function generate(string $memberName, string $memberNumber, string $planLabel = 'CLUB  ELITE'): array
    {
        $templatePath = public_path('credencial elite.pptx');
        if (!is_file($templatePath)) {
            Log::warning('No se encontró la plantilla public/credencial elite.pptx');
            return [
                'svg_path' => null,
                'pptx_path' => null,
                'png_path' => null,
                'svg_url' => null,
                'pptx_url' => null,
                'png_url' => null,
            ];
        }

        $cleanNumber = ltrim(trim($memberNumber), '#');
        $formattedNumber = str_pad($cleanNumber !== '' ? $cleanNumber : '0006', 4, '0', STR_PAD_LEFT);
        $slugName = Str::slug($memberName ?: 'socio') ?: 'socio';
        $dir = 'credentials';

        Storage::disk('public')->makeDirectory($dir);

        $baseName = "credencial-elite-{$formattedNumber}-{$slugName}";
        $svgRelPath = "{$dir}/{$baseName}.svg";
        $pptxRelPath = "{$dir}/{$baseName}.pptx";
        $pngRelPath = "{$dir}/{$baseName}.png";

        $svgFullPath = Storage::disk('public')->path($svgRelPath);
        $pptxFullPath = Storage::disk('public')->path($pptxRelPath);
        $pngFullPath = Storage::disk('public')->path($pngRelPath);

        $svgOk = $this->generatePersonalizedSvg($templatePath, $svgFullPath, $memberName, $formattedNumber, $planLabel);
        $pptxOk = $this->generatePersonalizedPptx($templatePath, $pptxFullPath, $memberName, $formattedNumber, $planLabel);
        $pngOk = function_exists('imagecreatetruecolor')
            ? $this->generatePersonalizedPng($templatePath, $pngFullPath, $memberName, $formattedNumber, $planLabel)
            : false;

        return [
            'svg_path' => $svgOk ? $svgRelPath : null,
            'pptx_path' => $pptxOk ? $pptxRelPath : null,
            'png_path' => $pngOk ? $pngRelPath : null,
            'svg_url' => $svgOk ? asset('storage/' . $svgRelPath) : null,
            'pptx_url' => $pptxOk ? asset('storage/' . $pptxRelPath) : null,
            'png_url' => $pngOk ? asset('storage/' . $pngRelPath) : null,
        ];
    }

    /**
     * Genera la credencial personalizada para una suscripción o usuario.
     */
    public function generateForSubscription(?Subscription $subscription = null, ?User $user = null): array
    {
        $user = $user ?? $subscription?->user;
        $name = $user?->name ?? 'MIEMBRO CLUB ELITE';
        $number = $subscription?->formatted_member_number
            ?? $user?->formatted_member_number
            ?? '0006';

        return $this->generate($name, $number, 'CLUB  ELITE');
    }

    /**
     * Genera un archivo SVG autónomo de 1400x800 con las imágenes originales de "credencial elite.pptx"
     * incrustadas en base64, el nombre del socio sobre la línea roja y el # de socio dentro del laurel.
     */
    protected function generatePersonalizedSvg(
        string $templatePath,
        string $outputPath,
        string $memberName,
        string $formattedNumber,
        string $planLabel
    ): bool {
        try {
            $zip = new ZipArchive();
            if ($zip->open($templatePath) !== true) {
                return false;
            }

            $img1 = $this->getBase64FromZip($zip, 'ppt/media/image1.png');
            $img3 = $this->getBase64FromZip($zip, 'ppt/media/image3.png');
            $img5 = $this->getBase64FromZip($zip, 'ppt/media/image5.png');
            $img6 = $this->getBase64FromZip($zip, 'ppt/media/image6.png');
            $img7 = $this->getBase64FromZip($zip, 'ppt/media/image7.png');
            $img9 = $this->getBase64FromZip($zip, 'ppt/media/image9.png');

            $zip->close();

            $upperName = htmlspecialchars(mb_strtoupper(trim($memberName), 'UTF-8'), ENT_XML1 | ENT_QUOTES, 'UTF-8');
            $displayNumber = htmlspecialchars('#' . $formattedNumber, ENT_XML1 | ENT_QUOTES, 'UTF-8');
            $cleanPlan = htmlspecialchars(preg_replace('/\s+/', ' ', trim($planLabel)), ENT_XML1 | ENT_QUOTES, 'UTF-8');

            // Ajustar tamaño de fuente según longitud del nombre para que siempre quepa sobre la línea roja (478px de ancho)
            $nameLen = mb_strlen(trim($memberName), 'UTF-8');
            $nameFontSize = 30;
            if ($nameLen > 28) {
                $nameFontSize = 18;
            } elseif ($nameLen > 22) {
                $nameFontSize = 22;
            } elseif ($nameLen > 16) {
                $nameFontSize = 26;
            }

            $svg = <<<SVG
<?xml version="1.0" encoding="UTF-8"?>
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1400 800" width="1400" height="800">
    <defs>
        <style>
            .title-club { font-family: 'Outfit', 'Arial Black', 'Segoe UI', Arial, sans-serif; font-weight: 900; font-size: 74px; fill: #FFFFFF; letter-spacing: 3px; }
            .label-socio { font-family: 'Outfit', 'Segoe UI', Arial, sans-serif; font-weight: 700; font-size: 23px; fill: #FFFFFF; letter-spacing: 1.5px; }
            .num-socio { font-family: 'Outfit', 'Arial Black', 'Segoe UI', Arial, sans-serif; font-weight: 900; font-size: 64px; fill: #FFFFFF; letter-spacing: 2px; }
            .plan-elite { font-family: 'Georgia', 'Times New Roman', serif; font-weight: 700; font-size: 46px; fill: #FFFFFF; letter-spacing: 2px; }
            .member-name { font-family: 'Outfit', 'Arial Black', 'Segoe UI', Arial, sans-serif; font-weight: 800; font-size: {$nameFontSize}px; fill: #FFFFFF; letter-spacing: 1.5px; }
        </style>
    </defs>

    <!-- Fondo negro -->
    <rect width="1400" height="800" fill="#000000"/>

    <!-- Líneas diagonales grises abajo derecha (Freeform 2) -->
    <image x="998" y="515" width="402" height="374" preserveAspectRatio="none" href="{$img1}"/>

    <!-- Corona de laurel dorada derecha (Freeform 3) -->
    <image x="922" y="207" width="438" height="384" preserveAspectRatio="none" href="{$img3}"/>

    <!-- Líneas diagonales rojas arriba izquierda (Freeform 6) -->
    <image x="-19" y="-15" width="365" height="340" preserveAspectRatio="none" href="{$img7}"/>

    <!-- Líneas diagonales verdes arriba izquierda (Freeform 7) -->
    <image x="0" y="0" width="493" height="460" preserveAspectRatio="none" href="{$img9}"/>

    <!-- Logo 88 arriba derecha (Freeform 5) -->
    <image x="1117" y="63" width="167" height="119" preserveAspectRatio="none" href="{$img6}"/>

    <!-- Línea roja horizontal superior (AutoShape 8) -->
    <line x1="120" y1="183" x2="1284" y2="183" stroke="#E00504" stroke-width="4.5"/>

    <!-- Texto CONEJO CLUB (TextBox 11) -->
    <text x="700" y="150" text-anchor="middle" class="title-club">CONEJO CLUB</text>

    <!-- Texto NÚMERO DE SOCIO (TextBox 10) -->
    <text x="1144" y="236" text-anchor="middle" class="label-socio">NÚMERO DE SOCIO</text>

    <!-- Número de Socio personalizado dentro de la corona de laurel -->
    <text x="1141" y="415" text-anchor="middle" class="num-socio">{$displayNumber}</text>

    <!-- Texto CLUB ELITE (TextBox 12) -->
    <text x="461" y="348" text-anchor="middle" class="plan-elite">{$cleanPlan}</text>

    <!-- Nombre del Socio personalizado encima de la línea roja -->
    <text x="461" y="462" text-anchor="middle" class="member-name">{$upperName}</text>

    <!-- Línea roja bajo el nombre del socio (Conector recto 16) -->
    <line x1="222" y1="479" x2="700" y2="479" stroke="#E00504" stroke-width="4.5"/>

    <!-- Auto Fórmula abajo (Freeform 4) -->
    <image x="15" y="430" width="1127" height="385" preserveAspectRatio="xMidYMid meet" href="{$img5}"/>
</svg>
SVG;

            return file_put_contents($outputPath, $svg) !== false;
        } catch (\Throwable $e) {
            Log::error('Error generando SVG de credencial: ' . $e->getMessage());
            return false;
        }
    }

    protected function getBase64FromZip(ZipArchive $zip, string $entryName): string
    {
        $bytes = $zip->getFromName($entryName);
        if ($bytes === false) {
            return '';
        }

        return 'data:image/png;base64,' . base64_encode($bytes);
    }

    /**
     * Clona "public/credencial elite.pptx" e inyecta el nombre del socio sobre la línea roja
     * y el número de socio (#0006) dentro de la corona de laurel.
     */
    protected function generatePersonalizedPptx(
        string $templatePath,
        string $outputPath,
        string $memberName,
        string $formattedNumber,
        string $planLabel
    ): bool {
        try {
            if (!copy($templatePath, $outputPath)) {
                return false;
            }

            $zip = new ZipArchive();
            if ($zip->open($outputPath) !== true) {
                return false;
            }

            $slideXml = $zip->getFromName('ppt/slides/slide1.xml');
            if ($slideXml === false) {
                $zip->close();
                return false;
            }

            $escapedName = htmlspecialchars(mb_strtoupper(trim($memberName), 'UTF-8'), ENT_XML1 | ENT_QUOTES, 'UTF-8');
            $escapedNumber = htmlspecialchars('#' . $formattedNumber, ENT_XML1 | ENT_QUOTES, 'UTF-8');
            $escapedPlan = htmlspecialchars($planLabel, ENT_XML1 | ENT_QUOTES, 'UTF-8');

            $slideXml = str_replace('<a:t>CLUB  ELITE</a:t>', '<a:t>' . $escapedPlan . '</a:t>', $slideXml);

            // TextBox para el Nombre del Socio (justo encima de la línea roja Conector recto 16 en x=507659, y=1095977, cx=1092541)
            $nameShapeXml = '<p:sp>'
                . '<p:nvSpPr><p:cNvPr id="18" name="MemberName"/><p:cNvSpPr txBox="1"/><p:nvPr/></p:nvSpPr>'
                . '<p:spPr><a:xfrm><a:off x="507659" y="935000"/><a:ext cx="1092541" cy="150000"/></a:xfrm>'
                . '<a:prstGeom prst="rect"><a:avLst/></a:prstGeom></p:spPr>'
                . '<p:txBody><a:bodyPr lIns="0" tIns="0" rIns="0" bIns="0" rtlCol="0" anchor="b"><a:spAutoFit/></a:bodyPr>'
                . '<a:lstStyle/>'
                . '<a:p><a:pPr algn="ctr"/>'
                . '<a:r><a:rPr lang="es-MX" sz="950" b="1"><a:solidFill><a:srgbClr val="FFFFFF"/></a:solidFill>'
                . '<a:latin typeface="Stavok Grotesque Bold"/><a:ea typeface="Stavok Grotesque Bold"/><a:cs typeface="Stavok Grotesque Bold"/>'
                . '</a:rPr><a:t>' . $escapedName . '</a:t></a:r>'
                . '</a:p></p:txBody></p:sp>';

            // TextBox para el Número de Socio (centrado dentro de la corona de laurel en x=2178570, y=790000, cx=875942)
            $numberShapeXml = '<p:sp>'
                . '<p:nvSpPr><p:cNvPr id="19" name="MemberNumber"/><p:cNvSpPr txBox="1"/><p:nvPr/></p:nvSpPr>'
                . '<p:spPr><a:xfrm><a:off x="2178570" y="790000"/><a:ext cx="875942" cy="240000"/></a:xfrm>'
                . '<a:prstGeom prst="rect"><a:avLst/></a:prstGeom></p:spPr>'
                . '<p:txBody><a:bodyPr lIns="0" tIns="0" rIns="0" bIns="0" rtlCol="0" anchor="ctr"><a:spAutoFit/></a:bodyPr>'
                . '<a:lstStyle/>'
                . '<a:p><a:pPr algn="ctr"/>'
                . '<a:r><a:rPr lang="es-MX" sz="1600" b="1"><a:solidFill><a:srgbClr val="FFFFFF"/></a:solidFill>'
                . '<a:latin typeface="Stavok Grotesque Bold"/><a:ea typeface="Stavok Grotesque Bold"/><a:cs typeface="Stavok Grotesque Bold"/>'
                . '</a:rPr><a:t>' . $escapedNumber . '</a:t></a:r>'
                . '</a:p></p:txBody></p:sp>';

            $slideXml = str_replace('</p:spTree>', $nameShapeXml . $numberShapeXml . '</p:spTree>', $slideXml);

            $zip->addFromString('ppt/slides/slide1.xml', $slideXml);
            $zip->close();

            return true;
        } catch (\Throwable $e) {
            Log::error('Error generando PPTX de credencial: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Renderiza una imagen PNG de alta resolución (1400x800) si la extensión GD está habilitada en el servidor.
     */
    protected function generatePersonalizedPng(
        string $templatePath,
        string $outputPath,
        string $memberName,
        string $formattedNumber,
        string $planLabel
    ): bool {
        try {
            $zip = new ZipArchive();
            if ($zip->open($templatePath) !== true) {
                return false;
            }

            $width = 1400;
            $height = 800;

            $canvas = imagecreatetruecolor($width, $height);
            imagealphablending($canvas, true);
            imagesavealpha($canvas, true);

            $black = imagecolorallocate($canvas, 0, 0, 0);
            $white = imagecolorallocate($canvas, 255, 255, 255);
            $red = imagecolorallocate($canvas, 224, 5, 4);

            imagefilledrectangle($canvas, 0, 0, $width, $height, $black);

            $sx = $width / 3200400.0;
            $sy = $height / 1828800.0;

            $this->placeZipImage($zip, 'ppt/media/image1.png', $canvas, (int) round(2282339 * $sx), (int) round(1176307 * $sy), (int) round(918061 * $sx), (int) round(856092 * $sy));
            $this->placeZipImage($zip, 'ppt/media/image3.png', $canvas, (int) round(2108808 * $sx), (int) round(472513 * $sy), (int) round(1000720 * $sx), (int) round(878835 * $sy));
            $this->placeZipImage($zip, 'ppt/media/image7.png', $canvas, (int) round(-43123 * $sx), (int) round(-33674 * $sy), (int) round(833929 * $sx), (int) round(777639 * $sy));
            $this->placeZipImage($zip, 'ppt/media/image9.png', $canvas, 0, 0, (int) round(1127730 * $sx), (int) round(1051608 * $sy));
            $this->placeZipImage($zip, 'ppt/media/image6.png', $canvas, (int) round(2554007 * $sx), (int) round(144233 * $sy), (int) round(381811 * $sx), (int) round(272984 * $sy));

            $lineTopY = (int) round(417216 * $sy);
            imagefilledrectangle($canvas, (int) round(274901 * $sx), $lineTopY, (int) round((274901 + 2660916) * $sx), $lineTopY + 4, $red);

            $nameLineX1 = (int) round(507659 * $sx);
            $nameLineX2 = (int) round((507659 + 1092541) * $sx);
            $nameLineY = (int) round(1095977 * $sy);
            imagefilledrectangle($canvas, $nameLineX1, $nameLineY, $nameLineX2, $nameLineY + 4, $red);

            $carX = (int) round(90971 * $sx) - 25;
            $carY = (int) round(1101441 * $sy) - 52;
            $carW = (int) round(2463036 * $sx) + 50;
            $carH = (int) round(717479 * $sy) + 75;
            $this->placeZipImage($zip, 'ppt/media/image5.png', $canvas, $carX, $carY, $carW, $carH);

            $zip->close();

            $boldFont = $this->resolveFont(true);
            $serifFont = $this->resolveFont(false, true);
            $regularFont = $this->resolveFont(false, false);

            $this->drawCenteredText($canvas, $boldFont, 52, $white, 'CONEJO CLUB', 700, 148);

            $laurelCenterX = (int) round((2178570 + 875942 / 2) * $sx);
            $this->drawCenteredText($canvas, $boldFont ?: $regularFont, 15, $white, 'NÚMERO DE SOCIO', $laurelCenterX, (int) round(540000 * $sy));
            $this->drawCenteredText($canvas, $boldFont, 44, $white, '#' . $formattedNumber, $laurelCenterX, (int) round(940000 * $sy));

            $nameCenterX = (int) round(($nameLineX1 + $nameLineX2) / 2);
            $cleanPlan = preg_replace('/\s+/', ' ', trim($planLabel));
            $this->drawCenteredText($canvas, $serifFont ?: $boldFont, 32, $white, $cleanPlan, $nameCenterX, (int) round(785000 * $sy));

            $upperName = mb_strtoupper(trim($memberName), 'UTF-8');
            $maxNameWidth = ($nameLineX2 - $nameLineX1) - 10;
            $fontSize = 24;
            if ($boldFont) {
                while ($fontSize > 12) {
                    $bbox = imagettfbbox($fontSize, 0, $boldFont, $upperName);
                    $textW = abs($bbox[2] - $bbox[0]);
                    if ($textW <= $maxNameWidth) {
                        break;
                    }
                    $fontSize -= 2;
                }
            }
            $this->drawCenteredText($canvas, $boldFont, $fontSize, $white, $upperName, $nameCenterX, $nameLineY - 16);

            imagepng($canvas, $outputPath, 8);
            imagedestroy($canvas);

            return is_file($outputPath);
        } catch (\Throwable $e) {
            Log::error('Error generando PNG de credencial: ' . $e->getMessage());
            return false;
        }
    }

    protected function placeZipImage(ZipArchive $zip, string $entryName, $canvas, int $dstX, int $dstY, int $dstW, int $dstH): void
    {
        $bytes = $zip->getFromName($entryName);
        if ($bytes === false) {
            return;
        }

        $src = @imagecreatefromstring($bytes);
        if (!$src) {
            return;
        }

        $srcW = imagesx($src);
        $srcH = imagesy($src);

        imagecopyresampled($canvas, $src, $dstX, $dstY, 0, 0, $dstW, $dstH, $srcW, $srcH);
        imagedestroy($src);
    }

    protected function drawCenteredText($canvas, ?string $fontPath, int $fontSize, int $color, string $text, int $centerX, int $baselineY): void
    {
        if ($fontPath && is_file($fontPath)) {
            $bbox = imagettfbbox($fontSize, 0, $fontPath, $text);
            $textW = abs($bbox[2] - $bbox[0]);
            $x = (int) round($centerX - ($textW / 2));
            imagettftext($canvas, $fontSize, 0, $x, $baselineY, $color, $fontPath, $text);
        } else {
            $gdFont = 5;
            $textW = imagefontwidth($gdFont) * strlen($text);
            $x = (int) round($centerX - ($textW / 2));
            imagestring($canvas, $gdFont, $x, $baselineY - 15, $text, $color);
        }
    }

    protected function resolveFont(bool $bold = false, bool $serif = false): ?string
    {
        $candidates = $serif
            ? ['C:/Windows/Fonts/georgia.ttf', 'C:/Windows/Fonts/timesbd.ttf', '/usr/share/fonts/truetype/dejavu/DejaVuSerif-Bold.ttf']
            : ($bold
                ? ['C:/Windows/Fonts/arialbd.ttf', 'C:/Windows/Fonts/segoeuib.ttf', '/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf']
                : ['C:/Windows/Fonts/arial.ttf', '/usr/share/fonts/truetype/dejavu/DejaVuSans.ttf']);

        foreach ($candidates as $path) {
            if (is_file($path)) {
                return $path;
            }
        }

        return null;
    }
}
