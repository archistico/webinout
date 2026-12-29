# Server: pubblicazione e manutenzione

Percorso dell'applicazione: `/home/sites/inout/`. La cartella pubblica del sito deve essere `public/`, mai la radice del progetto.

## Da fare per questo aggiornamento (Symfony 7.4)

Prima, dal computer di sviluppo: commit di **tutti** i file, compresi quelli nuovi (`git add -A`), e push.

Poi sul server:

- [ ] **Controllare PHP**: serve la versione 8.3 o successiva, sia da riga di comando (`php -v`) sia per il sito.
- [ ] **Controllare `.env.local`**. Se non esiste lo crea `update.sh`. Se esiste deve contenere:
  ```dotenv
  APP_ENV=prod
  APP_SECRET=un-valore-lungo-e-casuale
  ```
  Per generare il segreto: `php -r 'echo bin2hex(random_bytes(32)), PHP_EOL;'`.
  Non riutilizzare quello che era in `.env`: è nella cronologia di Git.
- [ ] **Impostare il proxy**, solo se il sito è dietro un reverse proxy con IP diverso da `127.0.0.1`. In `.env.local`:
  ```dotenv
  TRUSTED_PROXIES=10.0.0.5
  ```
  Più indirizzi si separano con la virgola. Non usare mai `REMOTE_ADDR`: permette di aggirare il blocco dei tentativi di login.
- [ ] **Aggiornare**. Solo questa volta `git pull` va lanciato a parte, così parte lo script nuovo:
  ```bash
  cd /home/sites/inout/
  git pull --ff-only
  bash update.sh
  ```
- [ ] **Verificare i permessi**: l'utente del server web deve poter scrivere in `var/` (anche `var/inout.db`) e in `public/uploads/allegati/`.
- [ ] **Cambiare l'indirizzo nel pannello dell'hosting** con quello stampato alla fine da `update.sh`, una volta al giorno. Il vecchio indirizzo non esiste più: finché non lo si cambia, i ricorrenti non vengono creati.
- [ ] **Aprire una volta il nuovo indirizzo** nel browser: deve rispondere `OK: N movimenti creati`.
- [ ] **Cercare gli allegati senza file** (vedi sotto). Nella copia locale sono 29 su 140.
- [ ] **Provare il sito**:
  - la pagina di login mostra la favicon e il pulsante "mostra password" funziona;
  - dopo il login l'indirizzo resta in `https`; se passa a `http`, `TRUSTED_PROXIES` non è corretto;
  - Home, Movimenti, Ricorrenti e il PDF dei movimenti si aprono;
  - `/_profiler` risponde 404.

## Aggiornamenti successivi

```bash
bash /home/sites/inout/update.sh
```

Lo script si ferma al primo errore. Nell'ordine: scarica il codice, controlla `.env.local` e aggiunge `CRON_TOKEN` se manca, salva il database, svuota la cache, installa le dipendenze di produzione, esegue le migrazioni, compila gli asset e stampa l'indirizzo per i ricorrenti.

Se segnala `.env.local.php`, spostare i valori in `.env.local` e cancellare quel file, perché ha la precedenza su tutti i file `.env`.

## Movimenti ricorrenti

L'hosting non ha cron, ma può chiamare un indirizzo a orari stabiliti. L'indirizzo è:

```
https://inout.supercat.dev/cron/ricorrenti/VALORE_DI_CRON_TOKEN
```

`CRON_TOKEN` sta in `.env.local`. Lo genera `update.sh`, che alla fine stampa l'indirizzo completo.

- Se funziona risponde `OK: N movimenti creati`. Con un token sbagliato o non impostato risponde 404.
- L'indirizzo è segreto: non va scritto nel repository. Per cambiarlo, cancellare la riga `CRON_TOKEN` da `.env.local`, rilanciare `update.sh` e aggiornare il pannello dell'hosting.
- Da terminale si può usare anche `php bin/console app:processa-ricorrenti`.

- Basta una volta al giorno. Più esecuzioni non creano doppioni e i giorni saltati vengono recuperati.
- Il giorno è quello di Roma, qualunque sia il fuso del server.
- Un ricorrente sospeso e poi riattivato non recupera i pagamenti del periodo di sospensione.
- Un ricorrente nuovo con data di inizio passata non genera i pagamenti arretrati.

## Backup e ripristino

`update.sh` conserva le ultime 10 copie del database in `var/backup/`. Sono sullo stesso server e **non comprendono gli allegati**: copiare regolarmente altrove `var/backup/` e `public/uploads/allegati/`.

Per ripristinare una copia, a sito fermo:

```bash
cd /home/sites/inout/
cp var/inout.db var/inout-prima-del-ripristino.db
cp var/backup/inout-AAAAMMGG-HHMMSS.db var/inout.db
```

I movimenti inseriti dopo quella copia non saranno presenti.

## Allegati senza file

Elenca gli allegati registrati nel database il cui file non esiste. Non modifica nulla:

```bash
cd /home/sites/inout/
php -r '$d = new PDO("sqlite:var/inout.db"); foreach ($d->query("SELECT movimento_id, nomefile FROM allegato") as $r) if (!is_file("public/uploads/allegati/".$r[1])) echo "movimento $r[0]: $r[1]\n";'
```

Recuperare i file da un backup, oppure cancellare la voce dalla pagina Allegati.

## Problemi aperti

- **Allegati pubblici**: chi conosce l'indirizzo di un file in `public/uploads/allegati/` lo scarica senza login.
