<a id="readme-top"></a>

<!-- PROJECT LOGO -->
<br />
<div align="center">
  <a href="https://github.com/archistico/webinout">
    <img src="https://github.com/archistico/webinout/raw/refs/heads/main/public/logo.svg" alt="Logo" width="80" height="80">
  </a>

  <h1 align="center">INOUT</h1>
  <p align="center">
    Gestionale dei movimenti di entrata/uscita personali!
  </p>
</div>

<!-- ABOUT THE PROJECT -->
## About The Project

Gestionale dei movimenti di entrata/uscita personali.  
![screenshot1](https://github.com/archistico/webinout/raw/refs/heads/main/screenshot1.png)

![screenshot2](https://github.com/archistico/webinout/raw/refs/heads/main/screenshot2.png)

<p align="right">(<a href="#readme-top">torna su</a>)</p>

<!-- GETTING STARTED -->
## Getting Started

### Prerequisiti

* PHP 8.3 o successivo, con le estensioni `pdo_sqlite`, `intl`, `curl`, `mbstring` e `xml`
* Composer
* Symfony CLI (per il server locale)

Il database è un file SQLite: `var/inout.db`.

### Installazione

```bash
git clone https://github.com/archistico/webinout.git
cd webinout
composer install
php bin/console doctrine:migrations:migrate
```

### Dati demo

> **Attenzione:** questo comando cancella tutti i dati presenti nel database. Usarlo solo su un'installazione nuova.

```bash
php bin/console doctrine:fixtures:load
```

Crea le categorie e l'utente demo: email `demo@demo.com`, password `demo`.

<p align="right">(<a href="#readme-top">torna su</a>)</p>

<!-- USAGE EXAMPLES -->
## Utilizzo

```bash
symfony server:start
symfony server:stop
```

Il sito risponde su <a href="https://127.0.0.1:8000">https://127.0.0.1:8000</a>.

In sviluppo non serve compilare gli asset. Se esiste `public/assets/`, le modifiche a CSS e JavaScript non si vedono: cancellare quella cartella.

### Regole da conoscere

* **Importi**: `1.234,56`, `1234,56` e `12.50` sono validi; `1.234` vale milleduecentotrentaquattro. Si inseriscono senza segno.
* **Entrate e uscite** dipendono dal nome della categoria macro, `Entrata` o `Uscita`: rinominarla azzera i totali.
* **Cancellazioni**: categorie, tipi di pagamento, progetti e tipologie si cancellano solo se non sono in uso.
* **Fine mese**: un ricorrente del 31 cade l'ultimo giorno nei mesi più corti.
* **Ricorrenti**: i movimenti li crea l'indirizzo `/cron/ricorrenti/<CRON_TOKEN>`, da chiamare ogni giorno, oppure il comando `php bin/console app:processa-ricorrenti`.
* **PDF**: usa `tc-lib-pdf` con i font DejaVu già pronti in `resources/fonts/`. I file `.json` e `.z` di quella cartella vanno tenuti insieme.
* **Interfaccia**: Tabler 1.8.7, jQuery 3.7.1, Select2 4.2.0 e List.js 2.3.1 sono copiati in `assets/lib/`, senza CDN: per aggiornarli si sostituiscono i file. Chart.js e Turbo si aggiornano con `php bin/console importmap:update`. I colori sono in `assets/styles/theme.css`.

### Configurazione

| Variabile | Significato |
|---|---|
| `APP_ENV` | `dev` in locale, `prod` sul server |
| `APP_SECRET` | segreto dell'applicazione; quello vero va solo in `.env.local` |
| `DATABASE_URL` | percorso del database |
| `TRUSTED_PROXIES` | IP del reverse proxy, separati da virgola; mai `REMOTE_ADDR` |
| `CRON_TOKEN` | segreto dell'indirizzo che crea i ricorrenti; lo genera `update.sh` in `.env.local` |

I valori locali o riservati vanno in `.env.local`, che non è versionato.

### Test

```bash
php bin/phpunit
```

I test usano database temporanei e la cartella `var/test-uploads/`, non i dati reali. Il comando può terminare con codice 1 anche se i test passano, per gli avvisi di deprecazione: conta la riga `OK`.

### Pubblicazione sul server

Aggiornamento, ricorrenti, backup e lista delle cose da fare sono in [docs/SERVER.md](docs/SERVER.md).

<p align="right">(<a href="#readme-top">torna su</a>)</p>

<!-- ROADMAP -->
## Roadmap

- [ ] Multi linguaggio
- [ ] Somme per anni
- [ ] notifiche js
- [ ] movimenti filtrabili
- [ ] paginazione
- [x] select2
- [x] pdf export
- [x] confronto anno passato
- [x] spese ricorrenti
- [ ] gestione utenti e primo login

See the [open issues](https://github.com/archistico/webinout/issues) for a full list of proposed features (and known issues).

<p align="right">(<a href="#readme-top">torna su</a>)</p>

<!-- LICENSE -->
## License

Distributed under the Unlicense License. See `LICENSE.txt` for more information.

<p align="right">(<a href="#readme-top">torna su</a>)</p>

<!-- CONTACT -->
## Contact

Emilie Rollandin - [@Linkedin](https://www.linkedin.com/in/emilie-rollandin-a8a5831a6/) - info@archistico.com

Project Link: [https://github.com/archistico/webinout](https://github.com/archistico/webinout)

<p align="right">(<a href="#readme-top">torna su</a>)</p>
