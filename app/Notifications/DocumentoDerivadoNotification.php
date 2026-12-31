<?php

namespace App\Notifications;

use App\Enums\TipoDestinatario;
use App\Models\Documento;
use App\Models\Trabajador;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Aviso de derivación por correo, en cola (SPEC §19, RF-10). No adjunta el PDF.
 */
class DocumentoDerivadoNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $backoff = 60;

    public function __construct(
        public readonly Documento $documento,
        public readonly string $proveido,
        public readonly TipoDestinatario $papel,
    ) {
        $this->afterCommit();
    }

    /** @return array<int, string> */
    public function via(Trabajador $trabajador): array
    {
        return filled($trabajador->correo) ? ['mail'] : [];
    }

    public function toMail(Trabajador $trabajador): MailMessage
    {
        $esPrincipal = $this->papel === TipoDestinatario::Principal;
        $codigo = $this->documento->codigo_registro;

        return (new MailMessage)
            ->subject("Documento {$codigo} derivado a usted (".($esPrincipal ? 'Principal' : 'Copia informativa').')')
            ->greeting("Hola, {$trabajador->nombreCompleto()}:")
            ->line("Secretaría General le derivó el documento {$codigo}.")
            ->line("Remitente: {$this->documento->remitente}")
            ->line("Asunto: {$this->documento->asunto}")
            ->line("Proveído: {$this->proveido}")
            ->line('Su papel: '.($esPrincipal ? 'Responsable Principal' : 'Destinatario Informativo (no requiere atender ni responder)'))
            ->line($esPrincipal
                ? 'Recoja el original completo en Mesa de Partes.'
                : 'Recoja la copia de la primera cara en Mesa de Partes.')
            ->action('Ver el documento', route('documentos.show', $this->documento))
            ->salutation('Trámite documentario · Cáritas Abancay');
    }

    /** RN-14: agotados los reintentos, el error queda en el log para el Administrador TI. */
    public function failed(Throwable $e): void
    {
        Log::error("Falló el correo de derivación del documento {$this->documento->codigo_registro}.", ['error' => $e->getMessage()]);
    }
}
