<?php

namespace App\Controller;

use App\Support\CancellazioneTrait;
use App\Entity\MovimentoRicorrente;
use App\Form\TipoPagamentoType;
use App\Repository\TipoPagamentoRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Doctrine\ORM\EntityManagerInterface;

class TipoPagamentoController extends AbstractController
{
    use CancellazioneTrait;

    #[Route('/admin/tipopagamento', name: 'app_tipopagamento_lista')]
    public function Lista(TipoPagamentoRepository $tipoPagamentoRepository): Response
    {
        $elementi = $tipoPagamentoRepository->findAll();

        return $this->render('tipopagamento/lista.html.twig', [
            'lista' => $elementi,
        ]);
    }

    #[Route('/admin/tipopagamento/nuovo', name: 'app_tipopagamento_nuovo')]
    public function Nuovo(Request $request, EntityManagerInterface $em): Response
    {
        $elemento = null;
        $form = $this->createForm(TipoPagamentoType::class);

        $form->handleRequest($request);
        if($form->isSubmitted() && $form->isValid()) {

            $elemento = $form->getData();
            
            $em->persist($elemento);
            $em->flush();
            
            $this->addFlash('success', "Un nuovo tipo di pagamento è stato aggiunto");

            return $this->redirectToRoute('app_tipopagamento_lista');
        }

        if($form->isSubmitted() && !$form->isValid()) {
            $this->addFlash('error', "Ci sono degli errori nell'inserimento del tipo di pagamento");
        }

        return $this->render('tipopagamento/nuovo.html.twig', [
            'form' => $form->createView(),
        ]);
    }

    #[Route('/admin/tipopagamento/modifica/{id}', name: 'app_tipopagamento_modifica')]
    public function Modifica($id, Request $request, EntityManagerInterface $em, TipoPagamentoRepository $tipoPagamentoRepository): Response
    {
        $elemento = $tipoPagamentoRepository->find($id) ?? throw $this->createNotFoundException();

        $form = $this->createForm(TipoPagamentoType::class, $elemento);

        $form->handleRequest($request);
        if($form->isSubmitted() && $form->isValid()) {

            $elemento = $form->getData();
            
            $em->persist($elemento);
            $em->flush();

            $this->addFlash('success', 'I dati del tipo di pagamento sono stati modificati');
            
            return $this->redirectToRoute('app_tipopagamento_lista', [
                'id' => $elemento->getId(),
            ]);
        }

        if($form->isSubmitted() && !$form->isValid()) {
            $this->addFlash('error', "Ci sono degli errori nella modifica del tipo di pagamento");
        }

        return $this->render('tipopagamento/modifica.html.twig', [
            'form' => $form->createView(),
        ]);
    }

    #[Route('/admin/tipopagamento/cancella/{id}/ok', name: 'app_tipopagamento_cancella_ok', methods: ['POST'])]
    public function Cancella($id, Request $request, TipoPagamentoRepository $tipoPagamentoRepository, EntityManagerInterface $em): Response
    {
        $this->verificaCancellazione($request);
        $elemento = $tipoPagamentoRepository->findOneBy(['id' => $id]) ?? throw $this->createNotFoundException();
        if (!$elemento->getMovimenti()->isEmpty() || $em->getRepository(MovimentoRicorrente::class)->count(['Tipo' => $elemento]) > 0) {
            return $this->rifiutaCancellazione('app_tipopagamento_lista', 'Il tipo di pagamento è usato da movimenti o ricorrenti e non può essere cancellato.');
        }

        $em->remove($elemento);
        $em->flush();
        
        return $this->redirectToRoute('app_tipopagamento_lista');
    }
}
