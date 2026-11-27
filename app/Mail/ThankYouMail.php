<?php

namespace App\Mail;

use App\Models\SubscriptionMedia;
use App\Services\CredentialGeneratorService;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Storage;

class ThankYouMail extends Mailable
{
    use Queueable, SerializesModels;

    public array $data;
    public array $benefits;
    public $mediaItems;
    public ?array $credential = null;

    /**
     * Create a new message instance.
     */
    public function __construct(array $data)
    {
        $this->data = $data;
        $plan = $data['plan'] ?? 'Club Oro';

        $this->benefits = self::getBenefitsForPlan($plan);

        // Si la suscripción es Club Elite, generar automáticamente su credencial personalizada
        if (CredentialGeneratorService::isElitePlan($plan) || !empty($data['include_credential'])) {
            try {
                $memberName = $data['name'] ?? 'MIEMBRO CLUB ELITE';
                $memberNumber = $data['member_number'] ?? '0006';
                $this->credential = (new CredentialGeneratorService())->generate($memberName, (string) $memberNumber, 'CLUB  ELITE');
            } catch (\Throwable $e) {
                $this->credential = null;
            }
        }

        // Si se pasa una colección específica de multimedia (ej. al notificar un nuevo contenido), usarla;
        // de lo contrario, cargar todo el contenido multimedia activo que corresponde a esta suscripción.
        if (isset($data['media_items'])) {
            $this->mediaItems = collect($data['media_items']);
        } else {
            try {
                $this->mediaItems = SubscriptionMedia::where('is_active', true)
                    ->orderBy('sort_order', 'asc')
                    ->orderBy('created_at', 'desc')
                    ->get()
                    ->filter(fn (SubscriptionMedia $item) => $item->isVisibleForPlan($plan));
            } catch (\Throwable $e) {
                $this->mediaItems = collect();
            }
        }
    }

    /**
     * Benefits included in each subscription tier.
     */
    public static function getBenefitsForPlan(string $plan): array
    {
        $normalized = strtolower($plan);

        if (str_contains($normalized, 'elite')) {
            return [
                'Video de bienvenida',
                '# De Socio Conejo Club',
                'Credencial lista para que tú la imprimas',
                'Diploma digital de miembro oficial',
                'Contenido exclusivo de fotos, videos y noticias',
                'Un Conejo Kit al cumplir 1 año con envío gratis en México (costo adicional a otros países)',
                'Acceso a evento exclusivo Anual de Socios',
                'Descuentos exclusivos en Conejo Merch (25% al 50% + 2x1 y 3x2)',
                '¡Video personalizado de cumpleaños!',
                'Participación en sorteo anual de Conejo Merch firmada',
                'Apoyo opcional a tu empresa después de 6 meses: historias en redes, tu nombre en el auto del Conejo, videollamada personal y Conejo Kit VIP',
            ];
        }

        if (str_contains($normalized, 'titanio')) {
            return [
                'Video de bienvenida',
                '# De Socio Conejo Club',
                'Credencial lista para que tú la imprimas',
                'Diploma digital de miembro oficial',
                'Contenido exclusivo de fotos, videos y noticias',
                'Un Conejo Kit al cumplir 1 año con envío gratis en México (costo adicional a otros países)',
                'Acceso a evento exclusivo Anual de Socios',
                'Descuentos exclusivos en Conejo Merch (25% al 50% + 2x1 y 3x2)',
                '¡Video personalizado de cumpleaños!',
                'Participación en sorteo anual de Conejo Merch firmada',
            ];
        }

        if (str_contains($normalized, 'oro')) {
            return [
                'Video de bienvenida',
                '# De Socio Conejo Club',
                'Credencial lista para que tú la imprimas',
                'Diploma digital de miembro oficial',
                'Contenido exclusivo de fotos, videos y noticias',
            ];
        }

        if (str_contains($normalized, 'diamante') || str_contains($normalized, 'mensual')) {
            return [
                '# De Socio Conejo Club',
                'Suscripción de Aportación Mensual Libre activa',
                'Acceso a contenido multimedia y actualizaciones exclusivas del equipo',
            ];
        }

        return [
            'Agradecimiento oficial del equipo Conejo Cantú #88',
            'Acceso al contenido multimedia exclusivo de Conejo Club',
        ];
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        $subject = $this->data['subject']
            ?? ('¡Bienvenido a ' . ($this->data['plan'] ?? 'Conejo Club') . '! - Conejo Cantú #88');

        return new Envelope(
            subject: $subject,
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            view: 'emails.thank_you',
        );
    }

    /**
     * Attach downloadable files (images/documents under 10MB) associated with the subscription's multimedia.
     *
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        $attachments = [];

        // Adjuntar credencial personalizada si se generó para Club Elite (o en correo de prueba)
        if (!empty($this->credential)) {
            $memberNumber = $this->data['member_number'] ?? '0006';
            if (!empty($this->credential['png_path']) && Storage::disk('public')->exists($this->credential['png_path'])) {
                $attachments[] = Attachment::fromPath(Storage::disk('public')->path($this->credential['png_path']))
                    ->as("Credencial-Club-Elite-{$memberNumber}.png")
                    ->withMime('image/png');
            } elseif (!empty($this->credential['svg_path']) && Storage::disk('public')->exists($this->credential['svg_path'])) {
                $attachments[] = Attachment::fromPath(Storage::disk('public')->path($this->credential['svg_path']))
                    ->as("Credencial-Club-Elite-{$memberNumber}.svg")
                    ->withMime('image/svg+xml');
            }
            if (!empty($this->credential['pptx_path']) && Storage::disk('public')->exists($this->credential['pptx_path'])) {
                $attachments[] = Attachment::fromPath(Storage::disk('public')->path($this->credential['pptx_path']))
                    ->as("Credencial-Club-Elite-{$memberNumber}.pptx");
            }
        }

        foreach ($this->mediaItems as $media) {
            if ($media->file_path && in_array($media->media_type, ['document', 'image'], true)) {
                try {
                    if (Storage::disk('public')->exists($media->file_path)) {
                        $fullPath = Storage::disk('public')->path($media->file_path);
                        if (is_file($fullPath) && filesize($fullPath) <= 10 * 1024 * 1024) {
                            $ext = pathinfo($fullPath, PATHINFO_EXTENSION);
                            $safeName = \Illuminate\Support\Str::slug($media->title ?: 'contenido-conejo-club') . ($ext ? '.' . $ext : '');
                            $attachments[] = Attachment::fromPath($fullPath)->as($safeName);
                        }
                    }
                } catch (\Throwable $e) {
                    // Continuar sin adjunto si no se puede leer el archivo
                }
            }
        }

        return $attachments;
    }
}
