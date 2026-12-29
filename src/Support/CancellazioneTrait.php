<?php

namespace App\Support;

use Symfony\Component\Filesystem\Exception\IOException;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/** Shared by the controllers that delete records. */
trait CancellazioneTrait
{
    private function verificaCancellazione(Request $request): void
    {
        if (!$this->isCsrfTokenValid('cancella', $request->request->getString('_token'))) {
            throw $this->createAccessDeniedException('Token CSRF non valido.');
        }
    }

    private function rifiutaCancellazione(string $route, string $messaggio): Response
    {
        $this->addFlash('error', $messaggio);

        return $this->redirectToRoute($route);
    }

    /** @param string[] $files */
    private function rimuoviFile(Filesystem $filesystem, array $files): void
    {
        try {
            $filesystem->remove($files);
        } catch (IOException) {
            $this->addFlash('error', 'I dati sono stati cancellati, ma non è stato possibile eliminare tutti i file allegati.');
        }
    }
}
