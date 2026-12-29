<?php

namespace App\Controller;

use App\Support\CancellazioneTrait;
use App\Form\MesoType;
use App\Repository\MesoRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Doctrine\ORM\EntityManagerInterface;

class MesoController extends AbstractController
{
    use CancellazioneTrait;

    #[Route('/admin/meso', name: 'app_categoria_meso_lista')]
    public function Lista(MesoRepository $mesoRepository): Response
    {
        $elementi = $mesoRepository->findAllOrdered();

        return $this->render('meso/lista.html.twig', [
            'lista' => $elementi,
        ]);
    }

    #[Route('/admin/meso/nuovo', name: 'app_categoria_meso_nuovo')]
    public function Nuovo(Request $request, EntityManagerInterface $em): Response
    {
        $elemento = null;
        $form = $this->createForm(MesoType::class);

        $form->handleRequest($request);
        if($form->isSubmitted() && $form->isValid()) {

            $elemento = $form->getData();
            
            $em->persist($elemento);
            $em->flush();
            
            $this->addFlash('success', "Una nuova categoria meso è stato aggiunta");

            return $this->redirectToRoute('app_categoria_meso_lista');
        }

        if($form->isSubmitted() && !$form->isValid()) {
            $this->addFlash('error', "Ci sono degli errori nell'inserimento della categoria meso");
        }

        return $this->render('meso/nuovo.html.twig', [
            'form' => $form->createView(),
        ]);
    }

    #[Route('/admin/meso/modifica/{id}', name: 'app_categoria_meso_modifica')]
    public function Modifica($id, Request $request, EntityManagerInterface $em, MesoRepository $mesoRepository): Response
    {
        $elemento = $mesoRepository->find($id) ?? throw $this->createNotFoundException();

        $form = $this->createForm(MesoType::class, $elemento);

        $form->handleRequest($request);
        if($form->isSubmitted() && $form->isValid()) {

            $elemento = $form->getData();
            
            $em->persist($elemento);
            $em->flush();

            $this->addFlash('success', 'I dati della categoria meso sono stati modificati');
            
            return $this->redirectToRoute('app_categoria_meso_lista', [
                'id' => $elemento->getId(),
            ]);
        }

        if($form->isSubmitted() && !$form->isValid()) {
            $this->addFlash('error', "Ci sono degli errori nella modifica della categoria meso");
        }

        return $this->render('meso/modifica.html.twig', [
            'form' => $form->createView(),
        ]);
    }

    #[Route('/admin/meso/cancella/{id}/ok', name: 'app_categoria_meso_cancella_ok', methods: ['POST'])]
    public function Cancella($id, Request $request, MesoRepository $mesoRepository, EntityManagerInterface $em): Response
    {
        $this->verificaCancellazione($request);
        $elemento = $mesoRepository->findOneBy(['id' => $id]) ?? throw $this->createNotFoundException();
        if (!$elemento->getMicros()->isEmpty()) {
            return $this->rifiutaCancellazione('app_categoria_meso_lista', 'La categoria meso contiene categorie micro: spostale o cancellale prima.');
        }

        $em->remove($elemento);
        $em->flush();
        
        return $this->redirectToRoute('app_categoria_meso_lista');
    }
}
