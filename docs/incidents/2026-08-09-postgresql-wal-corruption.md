# Incident: API ingestion indisponibile per corruzione WAL PostgreSQL

**Data:** 5-9 agosto 2026

**Rilevato:** 9 agosto 2026, circa 01:45 CEST

**Risolto:** 9 agosto 2026, circa 02:00 CEST

**Stato:** risolto

## Impatto

L'endpoint automatizzato `POST /api/reports/ingest`, usato dagli agent orchestrati
da `pm-agent`, restituiva HTTP 500. Anche le altre richieste applicative dipendenti
dal database erano interessate e il worker Laravel era in ciclo di riavvio.

PostgreSQL non era disponibile; Redis era arrestato per un problema distinto del
runtime Docker. Le ingestion tentate durante l'indisponibilità non sono state
registrate.

Il database è stato ripristinato al backup integro del **4 agosto 2026 alle 05:45
CEST**. Le eventuali scritture successive a quel punto di ripristino devono essere
considerate perse o da ripetere: il volume corrotto non consentiva un recupero
transazionalmente affidabile.

## Segnali osservati

Il container `pgsql` era in restart loop con PostgreSQL 16.14 che terminava durante
la startup:

```text
LOG:  invalid checkpoint record
PANIC: could not locate a valid checkpoint record
```

Il worker non riusciva più a raggiungere il servizio database:

```text
SQLSTATE[08006] [7] could not translate host name "pgsql" to address:
Temporary failure in name resolution
```

I dump schedulati dal 5 all'8 agosto erano file gzip da 20 byte, quindi non
utilizzabili. L'ultimo dump verificato con successo era
`anp-db-20260804-054501.sql.gz`.

Durante il riavvio dello stack, Redis ha inoltre mostrato lo stesso tipo di errore
Docker/runc già osservato nell'incident del 29 luglio:

```text
OCI runtime create failed: runc create failed:
container with given ID already exists
```

## Causa

La causa immediata dei 500 era la corruzione del checkpoint/WAL nel volume
persistente PostgreSQL. Il database non poteva completare il recovery di startup e
rimaneva in restart loop; l'errore applicativo era una conseguenza, non un difetto
del payload inviato da `pm-agent` o del controller di ingestion.

Non è stato possibile determinare con certezza l'evento che ha corrotto il WAL. Il
problema è apparso dopo arresti anomali dei container e anomalie del runtime Docker,
ma i dati disponibili non dimostrano un rapporto causale tra i due eventi.

## Recupero

1. Sono stati fermati `ai-news`, `worker` e `pgsql`.
2. Prima di qualsiasi modifica è stato creato uno snapshot compresso del volume
   corrotto.
3. Il volume è stato clonato e `pg_resetwal` è stato eseguito esclusivamente sul
   clone.
4. Il clone si è avviato e ha prodotto un dump logico, ma il ripristino di prova ha
   rilevato dati incoerenti: `dossiers` era vuota mentre `briefs` conteneva ancora
   riferimenti a dossier mancanti. La creazione del vincolo
   `briefs_dossier_id_foreign` falliva.
5. È stato quindi ripristinato l'ultimo backup integro del 4 agosto in un cluster
   PostgreSQL nuovo. Il restore, la creazione degli indici e tutti i vincoli sono
   terminati senza errori; non risultavano foreign key non validate.
6. Il cluster validato è stato copiato nel volume di produzione, preservando le
   credenziali del ruolo applicativo.
7. Il solo container Redis è stato ricreato, mantenendo il volume persistente.
8. Sono stati riavviati API e worker.

Il confronto ha confermato che il backup era più completo del clone recuperato:

| Tabella | Backup 4 agosto | Clone dopo reset WAL |
|---|---:|---:|
| `reports` | 41 | 32 |
| `news_items` | 438 | 437 |
| `dossiers` | 7 | 0 |
| `clusters` | 381 | 255 |
| `documents` | 214 | 198 |
| `briefs` | 10 | 7 |

## Verifica finale

- `pgsql`: healthy
- `redis`: healthy e `PING` restituisce `PONG`
- `ai-news`: running
- `worker`: running, coda `redis:default` senza job pendenti, ritardati o riservati
- migrazioni Laravel: tutte applicate
- `GET /api/reports`: HTTP 200
- `POST /api/reports/ingest` con payload non valido: HTTP 422
- `POST /api/reports/ingest` con un report già presente: HTTP 200 con
  `{"status":"duplicate"}` e conteggio report invariato

## Artefatti di recovery

Gli artefatti sono conservati in `/home/max/backups/anp/recovery-20260809/`:

| File | SHA-256 |
|---|---|
| `pgsql-volume-corrupt-before-recovery.tar.gz` | `898a1c2d1732978bc004beeb9abca278c922dea2701b94d982ed995e49714845` |
| `ai-news-pipeline-recovered-20260809.dump` | `ec42066a4d5588a65f9f8546a9b3fd6d30fe26dadd2430adc69e70e07f5a48f8` |
| `ai-news-pipeline-restored-20260804-validated.dump` | `c9560f7228c813c4798ad1226c75602fbc46cddaa741c0505a19c177de85b709` |

Sono stati mantenuti anche i volumi Docker temporanei usati per il recupero; i
container temporanei sono stati rimossi.

## Azioni preventive

- Modificare lo script di backup affinché rimuova il file parziale anche quando la
  pipeline `pg_dump | gzip` fallisce prima del controllo `-s`.
- Validare ogni backup con `gzip -t` e, periodicamente, con un restore completo in
  un cluster temporaneo.
- Inviare un alert attivo quando il health check rileva `restarting`, `unhealthy` o
  un servizio mancante; il solo append su `service-health.log` non è sufficiente.
- Inviare un alert separato quando il backup giornaliero fallisce.
- Indagare gli arresti anomali del runtime Docker/rootless e lo stato del filesystem
  host per individuare la causa primaria della corruzione WAL.
- Non usare mai un cluster avviato tramite `pg_resetwal` direttamente in produzione:
  estrarre un dump e verificarne il restore e i vincoli in un cluster nuovo.
