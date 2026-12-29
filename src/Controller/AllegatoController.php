<?php

namespace App\Controller;

use App\Support\CancellazioneTrait;
use App\Repository\AllegatoRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Filesystem\Filesystem;

class AllegatoController extends AbstractController
{
    use CancellazioneTrait;

    #[Route('/admin/allegato', name: 'app_allegato_lista')]
    public function Lista(AllegatoRepository $allegatoRepository): Response
    {
        $elementi = $allegatoRepository->findAll();

        return $this->render('allegato/lista.html.twig', [
            'lista' => $elementi,
        ]);
    }

    #[Route('/admin/allegato/cancella/{id}/ok', name: 'app_allegato_cancella_ok', methods: ['POST'])]
    public function Cancella($id, Request $request, AllegatoRepository $allegatoRepository, EntityManagerInterface $em, Filesystem $filesystem): Response
    {
        $this->verificaCancellazione($request);
        $elemento = $allegatoRepository->findOneBy(['id' => $id]) ?? throw $this->createNotFoundException();

        $file = $this->getParameter('allegati_directory').'/'.$elemento->getNomefile();
        $em->remove($elemento);
        $em->flush();
        $this->rimuoviFile($filesystem, [$file]);
        
        return $this->redirectToRoute('app_allegato_lista');
    }
}
