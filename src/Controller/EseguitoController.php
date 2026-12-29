<?php

namespace App\Controller;

use App\Support\CancellazioneTrait;
use App\Entity\Eseguito;
use App\Form\EseguitoType;
use App\Form\ScadenzaEseguitoType;
use App\Repository\EseguitoRepository;
use App\Repository\ScadenzaRepository;
use App\Support\Calendario;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Doctrine\ORM\EntityManagerInterface;

class EseguitoController extends AbstractController
{
    use CancellazioneTrait;

    #[Route('/admin/eseguito', name: 'app_eseguito_lista')]
    public function Lista(EseguitoRepository $repo): Response
    {
        $elementi = $repo->findAll();

        return $this->render('eseguito/lista.html.twig', [
            'lista' => $elementi,
        ]);
    }

    #[Route('/admin/eseguito/nuovo', name: 'app_eseguito_nuovo')]
    public function Nuovo(Request $request, EntityManagerInterface $em): Response
    {
        $elemento = null;
        $form = $this->createForm(EseguitoType::class);

        $form->handleRequest($request);
        if($form->isSubmitted() && $form->isValid()) {

            $elemento = $form->getData();
            
            $em->persist($elemento);
            $em->flush();
            
            $this->addFlash('success', "Una nuova scadenza è stata eseguita");

            return $this->redirectToRoute('app_eseguito_lista');
        }

        if($form->isSubmitted() && !$form->isValid()) {
            $this->addFlash('error', "Ci sono degli errori nell'inserimento della scadenza eseguita");
        }

        return $this->render('eseguito/nuovo.html.twig', [
            'form' => $form->createView(),
        ]);
    }

    #[Route('/admin/eseguito/modifica/{id}', name: 'app_eseguito_modifica')]
    public function Modifica($id, Request $request, EntityManagerInterface $em, EseguitoRepository $repo): Response
    {
        $elemento = $repo->find($id) ?? throw $this->createNotFoundException();

        $form = $this->createForm(EseguitoType::class, $elemento);

        $form->handleRequest($request);
        if($form->isSubmitted() && $form->isValid()) {

            $elemento = $form->getData();
            
            $em->persist($elemento);
            $em->flush();

            $this->addFlash('success', 'I dati della scadenza eseguita sono stati modificati');
            
            return $this->redirectToRoute('app_eseguito_lista', [
                'id' => $elemento->getId(),
            ]);
        }

        if($form->isSubmitted() && !$form->isValid()) {
            $this->addFlash('error', "Ci sono degli errori nella modifica della scadenza eseguita");
        }

        return $this->render('eseguito/modifica.html.twig', [
            'form' => $form->createView(),
        ]);
    }

    #[Route('/admin/eseguito/cancella/{id}/ok', name: 'app_eseguito_cancella_ok', methods: ['POST'])]
    public function Cancella($id, Request $request, EseguitoRepository $repo, EntityManagerInterface $em): Response
    {
        $this->verificaCancellazione($request);
        $elemento = $repo->findOneBy(['id' => $id]) ?? throw $this->createNotFoundException();

        $em->remove($elemento);
        $em->flush();
        
        return $this->redirectToRoute('app_eseguito_lista');
    }

    #[Route('/admin/eseguito/mostra/{id}', name: 'app_eseguito_mostra')]
    public function Mostra($id, EseguitoRepository $repo, EntityManagerInterface $em): Response
    {
        $elemento = $repo->findOneBy(['id' => $id]) ?? throw $this->createNotFoundException();

        return $this->render('eseguito/mostra.html.twig', [
            'elemento' => $elemento,
        ]);
    }

    #[Route('/admin/eseguito/nuovo/{id}', name: 'app_eseguito_nuovo_scadenza')]
    public function NuovoDaScadenza($id, Request $request, EntityManagerInterface $em, EseguitoRepository $repo, ScadenzaRepository $repoScadenza): Response
    {
        $elemento = $repoScadenza->find($id) ?? throw $this->createNotFoundException();
        $eseguito = new Eseguito();
        $eseguito
            ->setAttivita($elemento->getAttivita())
            ->setDataScadenza($elemento->getDataScadenza());

        $form = $this->createForm(ScadenzaEseguitoType::class, $eseguito);

        $form->handleRequest($request);
        if($form->isSubmitted() && $form->isValid()) {

            $mesi = match ($form->get('Differisci')->getData()) {
                'Mese' => 1,
                'Semestre' => 6,
                'Anno' => 12,
                'Biennio' => 24,
                'Quadriennio' => 48,
                'Quinquennio' => 60,
                'Decennio' => 120,
                default => 0, // Settimana
            };
            $elemento->setDataScadenza($mesi > 0
                ? Calendario::aggiungiMesi($elemento->getDataScadenza(), $mesi)
                : \DateTime::createFromInterface($elemento->getDataScadenza())->modify('+7 days'));
            $em->persist($elemento);

            $eseguito = $form->getData();
            
            $em->persist($eseguito);
            $em->flush();

            $this->addFlash('success', 'I dati della scadenza eseguita sono stati modificati');
            
            return $this->redirectToRoute('app_eseguito_lista', [
                'id' => $eseguito->getId(),
            ]);
        }

        if($form->isSubmitted() && !$form->isValid()) {
            $this->addFlash('error', "Ci sono degli errori nella modifica della scadenza eseguita");
        }

        return $this->render('eseguito/nuovo.scadenza.html.twig', [
            'form' => $form->createView(),
        ]);
    }
}
