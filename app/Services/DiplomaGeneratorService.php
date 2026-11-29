<?php

namespace App\Services;

use App\Models\Subscription;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use ZipArchive;

class DiplomaGeneratorService
{
    /**
     * Genera automáticamente el Diploma Oficial de Conejo Club personalizado con el nombre del suscriptor
     * a partir de la plantilla "public/diploma conejo club.pptx".
     *
     * @return array{svg_path: ?string, pptx_path: ?string, svg_url: ?string, pptx_url: ?string}
     */
    public function generate(string $memberName, string $memberNumber = '0006'): array
    {
        $templatePath = public_path('diploma conejo club.pptx');
        if (!is_file($templatePath)) {
            Log::warning('No se encontró la plantilla public/diploma conejo club.pptx');
            return [
                'svg_path' => null,
                'pptx_path' => null,
                'svg_url' => null,
                'pptx_url' => null,
            ];
        }

        $cleanNumber = ltrim(trim($memberNumber), '#');
        $formattedNumber = str_pad($cleanNumber !== '' ? $cleanNumber : '0006', 4, '0', STR_PAD_LEFT);
        $slugName = Str::slug($memberName ?: 'socio') ?: 'socio';
        $dir = 'diplomas';

        Storage::disk('public')->makeDirectory($dir);

        $baseName = "diploma-conejo-club-{$formattedNumber}-{$slugName}";
        $svgRelPath = "{$dir}/{$baseName}.svg";
        $pptxRelPath = "{$dir}/{$baseName}.pptx";

        $svgFullPath = Storage::disk('public')->path($svgRelPath);
        $pptxFullPath = Storage::disk('public')->path($pptxRelPath);

        $pptxOk = $this->generatePersonalizedPptx($templatePath, $pptxFullPath, $memberName);
        $svgOk = $this->generatePersonalizedSvg($templatePath, $svgFullPath, $memberName);

        return [
            'svg_path' => $svgOk ? $svgRelPath : null,
            'pptx_path' => $pptxOk ? $pptxRelPath : null,
            'svg_url' => $svgOk ? asset('storage/' . $svgRelPath) : null,
            'pptx_url' => $pptxOk ? asset('storage/' . $pptxRelPath) : null,
        ];
    }

    /**
     * Genera el diploma personalizado para una suscripción o usuario.
     */
    public function generateForSubscription(?Subscription $subscription = null, ?User $user = null): array
    {
        $user = $user ?? $subscription?->user;
        $name = $user?->name ?? 'MIEMBRO CONEJO CLUB';
        $number = $subscription?->formatted_member_number
            ?? $user?->formatted_member_number
            ?? '0006';

        return $this->generate($name, $number);
    }

    /**
     * Clona "public/diploma conejo club.pptx" e inyecta el nombre del suscriptor
     * justo debajo de "Otorgado a:" y encima de la línea dorada (AutoShape 5 en y=3244646).
     */
    protected function generatePersonalizedPptx(string $templatePath, string $outputPath, string $memberName): bool
    {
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

            $displayName = mb_strtoupper(trim($memberName), 'UTF-8');
            $escapedName = htmlspecialchars($displayName, ENT_XML1 | ENT_QUOTES, 'UTF-8');

            // Ajustar tamaño de fuente en centésimas de punto según longitud del nombre
            $len = mb_strlen($displayName, 'UTF-8');
            $sz = 2600; // 26 pt
            if ($len > 30) {
                $sz = 1800;
            } elseif ($len > 22) {
                $sz = 2200;
            }

            // TextBox para el nombre del socio entre "Otorgado a:" (termina en y=2701721) y la línea dorada AutoShape 5 (y=3244646)
            $nameShapeXml = '<p:sp>'
                . '<p:nvSpPr><p:cNvPr id="99" name="RecipientName"/><p:cNvSpPr txBox="true"/><p:nvPr/></p:nvSpPr>'
                . '<p:spPr><a:xfrm rot="0"><a:off x="2520239" y="2720000"/><a:ext cx="7025478" cy="490000"/></a:xfrm>'
                . '<a:prstGeom prst="rect"><a:avLst/></a:prstGeom></p:spPr>'
                . '<p:txBody><a:bodyPr anchor="b" rtlCol="false" tIns="0" lIns="0" bIns="0" rIns="0"><a:spAutoFit/></a:bodyPr>'
                . '<a:lstStyle/>'
                . '<a:p><a:pPr algn="ctr"/>'
                . '<a:r><a:rPr lang="es-MX" b="true" sz="' . $sz . '"><a:solidFill><a:srgbClr val="262262"/></a:solidFill>'
                . '<a:latin typeface="Poppins Bold"/><a:ea typeface="Poppins Bold"/><a:cs typeface="Poppins Bold"/><a:sym typeface="Poppins Bold"/>'
                . '</a:rPr><a:t>' . $escapedName . '</a:t></a:r>'
                . '</a:p></p:txBody></p:sp>';

            $slideXml = str_replace('</p:spTree>', $nameShapeXml . '</p:spTree>', $slideXml);

            $zip->addFromString('ppt/slides/slide1.xml', $slideXml);
            $zip->close();

            return true;
        } catch (\Throwable $e) {
            Log::error('Error generando PPTX del diploma: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Genera un archivo SVG autónomo en alta resolución (1415x1000, proporción exacta 10693400x7556500)
     * con todas las imágenes y vectores originales de "diploma conejo club.pptx" y el nombre del socio.
     */
    protected function generatePersonalizedSvg(string $templatePath, string $outputPath, string $memberName): bool
    {
        try {
            $zip = new ZipArchive();
            if ($zip->open($templatePath) !== true) {
                return false;
            }

            $img1 = $this->getBase64FromZip($zip, 'ppt/media/image1.png', 'image/png');
            $img3 = $this->getBase64FromZip($zip, 'ppt/media/image3.png', 'image/png');
            $img4 = $this->getBase64FromZip($zip, 'ppt/media/image4.png', 'image/png');
            $img5 = $this->getBase64FromZip($zip, 'ppt/media/image5.png', 'image/png');

            $zip->close();

            $displayName = mb_strtoupper(trim($memberName), 'UTF-8');
            $escapedName = htmlspecialchars($displayName, ENT_XML1 | ENT_QUOTES, 'UTF-8');

            $len = mb_strlen($displayName, 'UTF-8');
            $nameFontSize = 36;
            if ($len > 30) {
                $nameFontSize = 24;
            } elseif ($len > 22) {
                $nameFontSize = 30;
            }

            // Escala desde EMUs (10693400 x 7556500) a 1415 x 1000
            $svg = <<<SVG
<?xml version="1.0" encoding="UTF-8"?>
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1415 1000" width="1415" height="1000">
    <defs>
        <style>
            .header-gold { font-family: 'Poppins', 'Outfit', 'Segoe UI', Arial, sans-serif; font-weight: 800; font-size: 36px; fill: #A27430; letter-spacing: 1px; }
            .sub-rye { font-family: 'Georgia', 'Times New Roman', serif; font-weight: 700; font-size: 30px; fill: #E1AB39; letter-spacing: 1px; }
            .title-navy { font-family: 'Poppins', 'Outfit', 'Segoe UI', Arial, sans-serif; font-weight: 900; font-size: 41px; fill: #262262; letter-spacing: 1px; }
            .thanks-gold { font-family: 'Poppins', 'Outfit', 'Segoe UI', Arial, sans-serif; font-weight: 800; font-size: 24px; fill: #A27430; letter-spacing: 0.5px; }
            .otorgado { font-family: 'Poppins', 'Outfit', 'Segoe UI', Arial, sans-serif; font-weight: 800; font-size: 29px; fill: #0B1322; }
            .recipient-name { font-family: 'Poppins', 'Outfit', 'Arial Black', 'Segoe UI', Arial, sans-serif; font-weight: 900; font-size: {$nameFontSize}px; fill: #262262; letter-spacing: 1px; }
            .body-text { font-family: 'Poppins', 'Outfit', 'Segoe UI', Arial, sans-serif; font-weight: 700; font-size: 20px; fill: #262262; }
            .sig-name { font-family: 'Poppins', 'Outfit', 'Segoe UI', Arial, sans-serif; font-weight: 800; font-size: 19px; fill: #262262; }
            .sig-role { font-family: 'Poppins', 'Outfit', 'Segoe UI', Arial, sans-serif; font-weight: 500; font-size: 17px; fill: #262262; }
        </style>
    </defs>

    <!-- Fondo azul marino (#262262) -->
    <rect width="1415" height="1000" fill="#262262"/>

    <!-- Tarjeta blanca interior con bordes redondeados (Group 2: x=527950, y=256420, cx=10017985, cy=7047160) -->
    <rect x="70" y="34" width="1325" height="932" rx="14" ry="14" fill="#FFFFFF"/>

    <!-- Franja decorativa izquierda azul y dorada (Freeform 6: x=0, y=256420, cx=3386205, cy=7303580) -->
    <image x="0" y="34" width="448" height="966" preserveAspectRatio="none" href="{$img1}"/>

    <!-- Medalla / Sello dorado arriba izquierda (Freeform 7: x=756000, y=462560, cx=1408789, cy=1792733) -->
    <image x="100" y="61" width="186" height="237" preserveAspectRatio="xMidYMid meet" href="{$img3}"/>

    <!-- Logo 88 rojo abajo izquierda (Freeform 8: x=527950, y=6257382, cx=1292776, cy=923099) -->
    <image x="70" y="828" width="171" height="122" preserveAspectRatio="xMidYMid meet" href="{$img4}"/>

    <!-- Encabezados Superiores (centrados en x ≈ 870) -->
    <text x="871" y="96" text-anchor="middle" class="header-gold">MIEMBRO OFICIAL CONEJO CLUB</text>
    <text x="862" y="158" text-anchor="middle" class="sub-rye">Formas parte del camino</text>

    <!-- Línea dorada superior (AutoShape 35: x=3293361, y=1389622, cx=6336219) -->
    <line x1="436" y1="184" x2="1274" y2="184" stroke="#A27430" stroke-width="5" stroke-linecap="round"/>

    <!-- Título principal DIPLOMA DE RECONOCIMIENTO (TextBox 9) -->
    <text x="862" y="236" text-anchor="middle" class="title-navy">DIPLOMA DE RECONOCIMIENTO</text>

    <!-- Subtítulo EN AGRADECIMIENTO POR TU CONFIANZA Y APOYO (TextBox 34) -->
    <text x="854" y="294" text-anchor="middle" class="thanks-gold">EN AGRADECIMIENTO POR TU CONFIANZA Y APOYO</text>

    <!-- Otorgado a: (TextBox 36) -->
    <text x="801" y="344" text-anchor="middle" class="otorgado">Otorgado a:</text>

    <!-- Nombre del Socio Personalizado (encima de la línea dorada AutoShape 5) -->
    <text x="800" y="410" text-anchor="middle" class="recipient-name">{$escapedName}</text>

    <!-- Línea dorada bajo el nombre (AutoShape 5: x=2520239, y=3244646, cx=7025478) -->
    <line x1="333" y1="429" x2="1263" y2="429" stroke="#A27430" stroke-width="5" stroke-linecap="round"/>

    <!-- Cuerpo del mensaje (TextBox 13) -->
    <text x="827" y="478" text-anchor="middle" class="body-text">Gracias por sumarte y ser parte de este camino.</text>

    <text x="827" y="532" text-anchor="middle" class="body-text">Los grandes objetivos no se construyen de un día para otro.</text>
    <text x="827" y="560" text-anchor="middle" class="body-text">Se construyen con esfuerzo, constancia y personas que deciden</text>
    <text x="827" y="588" text-anchor="middle" class="body-text">estar presentes durante el proceso.</text>

    <text x="827" y="642" text-anchor="middle" class="body-text">La diferencia entre ver la historia y hacerla es una decisión y</text>
    <text x="827" y="670" text-anchor="middle" class="body-text">hoy tu haces la diferencia</text>

    <text x="827" y="724" text-anchor="middle" class="body-text">¡Construyamos un legado y hagamos historia!</text>

    <!-- Firma de Cristian "Conejo" Cantú (Group 15) -->
    <g transform="translate(685, 785) scale(0.85)">
        <path d="M 28 50 C 12 52 3 66 5 76 C 8 88 32 92 65 82 C 110 68 185 32 235 6 C 210 22 130 62 72 82 C 35 94 10 92 4 78 C 0 66 10 52 28 50 Z" fill="#000000"/>
        <path d="M 95 95 C 98 55 104 48 112 52 C 118 55 125 42 135 24 C 142 12 185 4 215 0 C 185 8 145 18 136 32 C 128 45 118 58 106 58 C 102 65 98 85 95 95 Z" fill="#000000"/>
        <path d="M 145 68 C 165 62 195 62 205 65 C 190 66 160 68 145 68 Z" fill="#000000"/>
        <path d="M 148 76 C 170 70 195 70 202 73 C 188 74 162 76 148 76 Z" fill="#000000"/>
    </g>

    <!-- Línea dorada de firma (AutoShape 16) -->
    <line x1="654" y1="882" x2="908" y2="882" stroke="#A27430" stroke-width="5"/>

    <!-- Nombre y cargo bajo la firma (TextBox 11 y TextBox 12) -->
    <text x="781" y="914" text-anchor="middle" class="sig-name">CRISTIAN “CONEJO” CANTÚ</text>
    <text x="781" y="948" text-anchor="middle" class="sig-role">Piloto Profesional de Fórmula 3</text>

    <!-- Foto de Cristian "Conejo" Cantú abajo derecha (Freeform 33: x=8416828, y=4319336, cx=1946650, cy=2919975) -->
    <image x="1114" y="572" width="258" height="386" preserveAspectRatio="xMidYMid meet" href="{$img5}"/>
</svg>
SVG;

            return file_put_contents($outputPath, $svg) !== false;
        } catch (\Throwable $e) {
            Log::error('Error generando SVG del diploma: ' . $e->getMessage());
            return false;
        }
    }

    protected function getBase64FromZip(ZipArchive $zip, string $entryName, string $mime): string
    {
        $bytes = $zip->getFromName($entryName);
        if ($bytes === false) {
            return '';
        }

        return "data:{$mime};base64," . base64_encode($bytes);
    }
}
