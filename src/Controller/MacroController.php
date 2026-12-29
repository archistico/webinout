<?php

namespace App\Controller;

use App\Support\CancellazioneTrait;
use App\Form\MacroType;
use App\Repository\MacroRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Doctrine\ORM\EntityManagerInterface;


class MacroController extends AbstractController
{
    use CancellazioneTrait;

    #[Route('/admin/macro', name: 'app_categoria_macro_lista')]
    public function Lista(MacroRepository $macroRepository): Response
    {
        $elementi = $macroRepository->findAllOrdered();

        return $this->render('macro/lista.html.twig', [
            'lista' => $elementi,
        ]);
    }

    #[Route('/admin/macro/nuovo', name: 'app_categoria_macro_nuovo')]
    public function Nuovo(Request $request, EntityManagerInterface $em): Response
    {
        $elemento = null;
        $form = $this->createForm(MacroType::class);

        $form->handleRequest($request);
        if($form->isSubmitted() && $form->isValid()) {

            $elemento = $form->getData();
            
            $em->persist($elemento);
            $em->flush();
            
            $this->addFlash('success', "Una nuova categoria macro è stato aggiunta");

            return $this->redirectToRoute('app_categoria_macro_lista');
        }

        if($form->isSubmitted() && !$form->isValid()) {
            $this->addFlash('error', "Ci sono degli errori nell'inserimento della categoria macro");
        }

        return $this->render('macro/nuovo.html.twig', [
            'form' => $form->createView(),
        ]);
    }

    #[Route('/admin/macro/modifica/{id}', name: 'app_categoria_macro_modifica')]
    public function Modifica($id, Request $request, EntityManagerInterface $em, MacroRepository $macroRepository): Response
    {
        $elemento = $macroRepository->find($id) ?? throw $this->createNotFoundException();

        $form = $this->createForm(MacroType::class, $elemento);

        $form->handleRequest($request);
        if($form->isSubmitted() && $form->isValid()) {

            $elemento = $form->getData();
            
            $em->persist($elemento);
            $em->flush();

            $this->addFlash('success', 'I dati della categoria macro sono stati modificati');
            
            return $this->redirectToRoute('app_categoria_macro_lista', [
                'id' => $elemento->getId(),
            ]);
        }

        if($form->isSubmitted() && !$form->isValid()) {
            $this->addFlash('error', "Ci sono degli errori nella modifica della categoria macro");
        }

        return $this->render('macro/modifica.html.twig', [
            'form' => $form->createView(),
        ]);
    }

    #[Route('/admin/macro/cancella/{id}/ok', name: 'app_categoria_macro_cancella_ok', methods: ['POST'])]
    public function Cancella($id, Request $request, MacroRepository $macroRepository, EntityManagerInterface $em): Response
    {
        $this->verificaCancellazione($request);
        $elemento = $macroRepository->findOneBy(['id' => $id]) ?? throw $this->createNotFoundException();
        if (!$elemento->getMesos()->isEmpty()) {
            return $this->rifiutaCancellazione('app_categoria_macro_lista', 'La categoria macro contiene categorie meso: spostale o cancellale prima.');
        }

        $em->remove($elemento);
        $em->flush();
        
        return $this->redirectToRoute('app_categoria_macro_lista');
    }
}
