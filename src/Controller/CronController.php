<?php

namespace App\Controller;

use App\Service\MovimentoRicorrenteService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/** Called by the hosting scheduler, which can only open a URL. */
class CronController extends AbstractController
{
    #[Route('/cron/ricorrenti/{token}', name: 'app_cron_ricorrenti', methods: ['GET'])]
    public function ricorrenti(
        #[\SensitiveParameter] string $token,
        MovimentoRicorrenteService $ricorrenti,
        #[Autowire('%env(CRON_TOKEN)%')] string $atteso,
    ): Response {
        if ($atteso === '' || !hash_equals($atteso, $token)) {
            throw $this->createNotFoundException();
        }

        $response = new Response(sprintf("OK: %d movimenti creati\n", $ricorrenti->processaMovimentoRicorrente()), 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
        // A cached answer would skip the processing.
        $response->headers->set('Cache-Control', 'no-store');

        return $response;
    }
}
