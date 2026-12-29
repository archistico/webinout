<?php

namespace App\Tests\Support;

use App\Entity\Macro;
use App\Entity\Meso;
use App\Entity\Micro;
use App\Entity\Movimento;
use App\Entity\TipoPagamento;
use App\Entity\User;
use App\Kernel;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/** Logged-in browser on a throwaway SQLite database. */
abstract class DatabaseWebTestCase extends WebTestCase
{
    protected KernelBrowser $browser;
    private string $databasePath;
    private array $environment;

    protected static function getKernelClass(): string
    {
        return Kernel::class;
    }

    protected function setUp(): void
    {
        $this->environment = [$_ENV['DATABASE_URL'] ?? null, $_SERVER['DATABASE_URL'] ?? null];
        $this->databasePath = str_replace('\\', '/', dirname(__DIR__, 2)).'/var/web-test-'.bin2hex(random_bytes(8)).'.sqlite';
        $_ENV['DATABASE_URL'] = $_SERVER['DATABASE_URL'] = 'sqlite:///'.$this->databasePath;
        $this->browser = self::createClient();
        $em = $this->em();
        self::assertSame($this->databasePath, str_replace('\\', '/', $em->getConnection()->getParams()['path']));
        (new SchemaTool($em))->createSchema($em->getMetadataFactory()->getAllMetadata());
        $user = (new User())->setEmail('test@example.test')->setNome('Test')->setCognome('Test')->setPassword('unused');
        $em->persist($user);
        $em->flush();
        $this->browser->loginUser($user);
    }

    protected function tearDown(): void
    {
        parent::tearDown();
        foreach (['_ENV', '_SERVER'] as $index => $name) {
            if ($this->environment[$index] === null) {
                unset($GLOBALS[$name]['DATABASE_URL']);
            } else {
                $GLOBALS[$name]['DATABASE_URL'] = $this->environment[$index];
            }
        }
        if (is_file($this->databasePath)) {
            unlink($this->databasePath);
        }
    }

    protected function em(): EntityManagerInterface
    {
        return self::getContainer()->get('doctrine')->getManager();
    }

    /** Saves the entities and forgets them, as a new HTTP request would. */
    protected function salva(object ...$entities): void
    {
        foreach ($entities as $entity) {
            $this->em()->persist($entity);
        }
        $this->em()->flush();
        $this->em()->clear();
    }

    protected function conta(string $class): int
    {
        return $this->em()->getRepository($class)->count([]);
    }

    /** @return array{Movimento, Macro, Meso, Micro, TipoPagamento} */
    protected function movimento(): array
    {
        $macro = (new Macro())->setNome('Uscita')->setInvio(true);
        $meso = (new Meso())->setNome('Casa')->setInvio(true)->setPadre($macro);
        $micro = (new Micro())->setNome('Utenze')->setInvio(true)->setPadre($meso);
        $tipo = (new TipoPagamento())->setDescrizione('Carta');
        $movimento = (new Movimento())->setData(new \DateTime('2026-01-15'))->setCategoria($micro)->setTipo($tipo)->setImporto(10);
        $this->salva($macro, $meso, $micro, $tipo, $movimento);

        return [$movimento, $macro, $meso, $micro, $tipo];
    }
}
