<?php

namespace App\Controller;

use App\Support\CancellazioneTrait;
use App\Entity\Allegato;
use App\Entity\Movimento;
use App\Form\MovimentoType;
use App\Pdf\PdfMovimentoService;
use App\Repository\AllegatoRepository;
use App\Repository\MovimentoRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\File\Exception\FileException;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\String\Slugger\SluggerInterface;

class MovimentoController extends AbstractController
{
    use CancellazioneTrait;

    #[Route('/admin/movimento/totali', name: 'app_movimento_totali')]
    public function Totali(MovimentoRepository $movimentoRepository): Response
    {
        $elementi = $movimentoRepository->SommaImportiAnni();

        return $this->render('movimento/totali.html.twig', [
            'lista' => $elementi,
        ]);
    }

    #[Route('/admin/movimento', name: 'app_movimento_lista')]
    public function Lista(MovimentoRepository $movimentoRepository): Response
    {
        $elementi = $movimentoRepository->lista();
        
        return $this->render('movimento/lista.html.twig', [
            'lista' => $elementi,
        ]);
    }

    #[Route('/admin/movimento/nuovo', name: 'app_movimento_nuovo')]
    public function Nuovo(Request $request, EntityManagerInterface $em, SluggerInterface $slugger): Response
    {
        $elemento = (new Movimento())->setData(new \DateTime((new \DateTimeImmutable('now', new \DateTimeZone('Europe/Rome')))->format('Y-m-d')));
        $form = $this->createForm(MovimentoType::class, $elemento);

        $form->handleRequest($request);
        if($form->isSubmitted() && $form->isValid()) {

            $elemento = $form->getData();
            $allegati = $form->get('Allegati')->getData();
            
            $em->persist($elemento);
            $em->flush();

            $this->salvaAllegati($elemento, $allegati, $em, $slugger);
            
            $this->addFlash('success', "Un nuovo movimento è stato aggiunto");

            return $this->redirectToRoute('app_movimento_lista');
        }

        if($form->isSubmitted() && !$form->isValid()) {
            $this->addFlash('error', "Ci sono degli errori nell'inserimento del movimento");
        }

        return $this->render('movimento/nuovo.html.twig', [
            'form' => $form->createView(),
        ]);
    }

    #[Route('/admin/movimento/modifica/{id}', name: 'app_movimento_modifica')]
    public function Modifica($id, Request $request, EntityManagerInterface $em, MovimentoRepository $movimentoRepository, SluggerInterface $slugger): Response
    {
        $elemento = $movimentoRepository->find($id) ?? throw $this->createNotFoundException();

        $form = $this->createForm(MovimentoType::class, $elemento);

        $form->handleRequest($request);
        if($form->isSubmitted() && $form->isValid()) {

            $elemento = $form->getData();
            $allegati = $form->get('Allegati')->getData();
            
            $em->persist($elemento);
            $em->flush();

            $this->salvaAllegati($elemento, $allegati, $em, $slugger);

            $this->addFlash('success', 'I dati del movimento sono stati modificati');
            
            return $this->redirectToRoute('app_movimento_lista', [
                'id' => $elemento->getId(),
            ]);
        }

        if($form->isSubmitted() && !$form->isValid()) {
            $this->addFlash('error', "Ci sono degli errori nella modifica del movimento");
        }

        return $this->render('movimento/modifica.html.twig', [
            'form' => $form->createView(),
            'elementoid' => $id,
        ]);
    }

    #[Route('/admin/movimento/cancella/ok/{id}', name: 'app_movimento_cancella_ok')]
    public function CancellaOK($id, MovimentoRepository $movimentoRepository, EntityManagerInterface $em, Filesystem $filesystem): Response
    {
        $movimento = $movimentoRepository->findOneBy(['id' => $id]) ?? throw $this->createNotFoundException();
        $allegati_directory = $this->getParameter('allegati_directory');

        return $this->render('movimento/cancella.html.twig', [
            'movimento' => $movimento,
            'allegati_directory' => $allegati_directory,
        ]);
    }

    #[Route('/admin/movimento/cancella/{id}', name: 'app_movimento_cancella', methods: ['POST'])]
    public function Cancella($id, Request $request, MovimentoRepository $movimentoRepository, EntityManagerInterface $em, Filesystem $filesystem): Response
    {
        $this->verificaCancellazione($request);
        $elemento = $movimentoRepository->findOneBy(['id' => $id]) ?? throw $this->createNotFoundException();
        $files = [];
        foreach ($elemento->getAllegati() as $allegato) {
            $files[] = $this->getParameter('allegati_directory').'/'.$allegato->getNomefile();
        }

        $em->remove($elemento);
        $em->flush();
        $this->rimuoviFile($filesystem, $files);
        
        return $this->redirectToRoute('app_movimento_lista');
    }

    #[Route('/admin/movimento/mostra/{id}', name: 'app_movimento_mostra')]
    public function Mostra($id, MovimentoRepository $movimentoRepository, AllegatoRepository $allegatoRepository, EntityManagerInterface $em): Response
    {
        $movimento = $movimentoRepository->findOneBy(['id' => $id]) ?? throw $this->createNotFoundException();
        $allegati_directory = $this->getParameter('allegati_directory');

        return $this->render('movimento/mostra.html.twig', [
            'movimento' => $movimento,
            'allegati_directory' => $allegati_directory,
        ]);
    }

    #[Route('/admin/movimento/pdf', name: 'app_movimento_lista_pdf')]
    public function ListaPdf(MovimentoRepository $movimentoRepository, PdfMovimentoService $pdfMovimentoService): Response
    {
        /** @var array $movimenti */
        $movimenti = $movimentoRepository->lista();
        $data = new \DateTime('now', new \DateTimeZone('Europe/Rome'));

        $pdf = $pdfMovimentoService->creaPdf($movimenti, $data);
        $nome_file_pdf = $data->format('Y-m-d'). " Lista_movimenti.pdf";
        $nome_file_pdf = str_replace(" ", "_", $nome_file_pdf);
        $attachment = 'attachment; filename="'.$nome_file_pdf.'"';

        $response = new Response($pdf->Output($nome_file_pdf, 'S'), 200, array('content-type' => 'application/pdf') );
        $response->headers->set('Content-Disposition', $attachment);
        return $response;
    }

    /** @param UploadedFile[] $allegati */
    private function salvaAllegati(Movimento $movimento, array $allegati, EntityManagerInterface $em, SluggerInterface $slugger): void
    {
        $anno = $movimento->getData()->format('Y');
        $micro = $movimento->getCategoria();
        $meso = $micro->getPadre();
        foreach (array_values($allegati) as $indice => $allegato) {
            $base = $slugger->slug(sprintf(
                '%s-%s-%s-%s-Importo-%s-Mov-%d-N-%d',
                $movimento->getData()->format('Y-m-d'), $meso->getPadre()->getNome(), $meso->getNome(), $micro->getNome(),
                $movimento->getImporto(), $movimento->getId(), $indice
            ));
            $nome = $base.'-'.uniqid().'.'.($allegato->guessExtension() ?? 'bin');

            // Register the attachment only once its file is really in place.
            try {
                $allegato->move($this->getParameter('allegati_directory').'/'.$anno, $nome);
            } catch (FileException) {
                $this->addFlash('error', sprintf('Il movimento è stato salvato, ma l\'allegato "%s" non è stato caricato.', $allegato->getClientOriginalName()));
                continue;
            }
            $em->persist((new Allegato())->setMovimento($movimento)->setNomefile($anno.'/'.$nome));
        }
        $em->flush();
    }
}
