<?php

namespace App\Actions;

use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\Mail;

class EnviarEmailParaUsuario
{
    /**
     * Enfileira o e-mail para o usuário, se ele tiver um endereço válido.
     *
     * @param  mixed     $user       Usuário destinatário (precisa ter ->email)
     * @param  Mailable  $mailable   E-mail já montado
     * @return bool                  true se enfileirou, false se pulou
     */
    public function execute($user, Mailable $mailable): bool
    {
        $email = trim((string) ($user->email ?? ''));

        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return false;
        }

        Mail::to($email)->queue($mailable);

        return true;
    }
}
