<?php

namespace App\Entity;

use App\Repository\MovimentoRicorrenteRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: MovimentoRicorrenteRepository::class)]
class MovimentoRicorrente
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 255)]
    private ?string $Descrizione = null;

    #[ORM\Column]
    #[Assert\NotNull]
    #[Assert\PositiveOrZero]
    private ?float $Importo = null;

    #[ORM\Column(type: Types::DATETIME_MUTABLE)]
    #[Assert\NotNull]
    private ?\DateTimeInterface $Inizio = null;

    #[ORM\Column(type: Types::DATETIME_MUTABLE, nullable: true)]
    #[Assert\GreaterThanOrEqual(propertyPath: 'Inizio', message: 'La fine non può precedere l\'inizio.')]
    private ?\DateTimeInterface $Fine = null;

    #[ORM\Column(length: 255)]
    #[Assert\NotBlank]
    #[Assert\Choice(['Settimanale', 'Mensile', 'Trimestrale', 'Quadrimestrale', 'Semestrale', 'Annuale'])]
    private ?string $Frequenza = null;

    #[ORM\Column]
    private ?bool $Attivo = null;

    #[ORM\ManyToOne(inversedBy: 'MovimentiRicorrenti')]
    #[ORM\JoinColumn(nullable: false)]
    #[Assert\NotNull]
    private ?Micro $Categoria = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    #[Assert\NotNull]
    private ?TipoPagamento $Tipo = null;

    /** Last day (Europe/Rome) already turned into movements. */
    #[ORM\Column(type: Types::DATE_MUTABLE, nullable: true)]
    private ?\DateTimeInterface $UltimaElaborazione = null;

    public function __construct()
    {
        $this->UltimaElaborazione = self::ieri();
    }

    private static function ieri(): \DateTime
    {
        return new \DateTime((new \DateTimeImmutable('yesterday', new \DateTimeZone('Europe/Rome')))->format('Y-m-d'));
    }

    public function getUltimaElaborazione(): ?\DateTimeInterface
    {
        return $this->UltimaElaborazione;
    }

    public function setUltimaElaborazione(?\DateTimeInterface $data): static
    {
        $this->UltimaElaborazione = $data;

        return $this;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getDescrizione(): ?string
    {
        return $this->Descrizione;
    }

    public function setDescrizione(?string $Descrizione): static
    {
        $this->Descrizione = $Descrizione;

        return $this;
    }

    public function getImporto(): ?float
    {
        return $this->Importo;
    }

    public function setImporto(?float $Importo): static
    {
        $this->Importo = $Importo;

        return $this;
    }

    public function getInizio(): ?\DateTimeInterface
    {
        return $this->Inizio;
    }

    public function setInizio(?\DateTimeInterface $Inizio): static
    {
        $this->Inizio = $Inizio;

        return $this;
    }

    public function getFine(): ?\DateTimeInterface
    {
        return $this->Fine;
    }

    public function setFine(?\DateTimeInterface $fine): static
    {
        $this->Fine = $fine;

        return $this;
    }

    public function getFrequenza(): ?string
    {
        return $this->Frequenza;
    }

    public function setFrequenza(?string $Frequenza): static
    {
        $this->Frequenza = $Frequenza;

        return $this;
    }

    public function isAttivo(): ?bool
    {
        return $this->Attivo;
    }

    public function setAttivo(bool $Attivo): static
    {
        // Reactivation must not generate the payments of the suspended period.
        if ($this->Attivo === false && $Attivo && $this->UltimaElaborazione < self::ieri()) {
            $this->UltimaElaborazione = self::ieri();
        }
        $this->Attivo = $Attivo;

        return $this;
    }

    public function getCategoria(): ?Micro
    {
        return $this->Categoria;
    }

    public function setCategoria(?Micro $Categoria): static
    {
        $this->Categoria = $Categoria;

        return $this;
    }

    public function getTipo(): ?TipoPagamento
    {
        return $this->Tipo;
    }

    public function setTipo(?TipoPagamento $Tipo): static
    {
        $this->Tipo = $Tipo;

        return $this;
    }
}
