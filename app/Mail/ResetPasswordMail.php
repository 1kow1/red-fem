<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Equivalente ao email montado pelo EmailService do Spring a partir do
 * template `email.html` (variáveis `nome` e `mensagem`).
 *
 * O assunto é definido pelo chamador ("Configuração inicial de senha" em
 * UsuarioService.criar e "Redefinição de senha" em solicitarResetSenha).
 */
class ResetPasswordMail extends Mailable
{
    use Queueable;
    use SerializesModels;

    public function __construct(
        public readonly string $nome,
        public readonly string $mensagem,
        public readonly string $assunto,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->assunto);
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.reset-password',
            with: [
                'nome' => $this->nome,
                'mensagem' => $this->mensagem,
            ],
        );
    }
}
