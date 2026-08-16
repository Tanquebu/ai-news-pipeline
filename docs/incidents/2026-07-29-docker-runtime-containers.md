# Incident: servizi ANP indisponibili per stato Docker/runc incoerente

**Data:** 29 luglio 2026, circa 07:00 CEST  
**Stato:** risolto

## Impatto

Il frontend restituiva errori HTTP 500 per le richieste che richiedevano il database.
Anche il worker Laravel era in ciclo di riavvio.

## Causa osservata

I container `pgsql` e `redis` si erano arrestati contemporaneamente. Al tentativo di
riavvio Docker riportava:

```text
OCI runtime create failed: runc create failed: container with given ID already exists
```

L'errore avviene prima dell'avvio dei processi PostgreSQL e Redis: è quindi uno stato
incoerente del runtime Docker/runc, non un errore applicativo. I volumi
`ai-news-pipeline_sail-pgsql` e `ai-news-pipeline_sail-redis` erano presenti e i log
mostravano PostgreSQL funzionante fino a poco prima dell'arresto.

Il commit di deploy HTTPS con Tailscale Serve non modifica Docker Compose o la
configurazione del database. Le ingestion automatiche Claude e Codex erano entrambe
concluse rispettivamente entro le 06:05 e le 06:25; dalle 06:25 alle 08:00 il loro
processore non aveva task in esecuzione.

## Risoluzione

Sono stati rimossi e ricreati esclusivamente i container arrestati `pgsql` e `redis`,
senza rimuovere i volumi persistenti. Al termine:

- PostgreSQL e Redis: `healthy`
- worker Laravel: operativo
- frontend: `HTTP 200`

## Prevenzione e rilevamento

- Il controllo `scripts/ops/check-anp-services.sh` verifica ogni cinque minuti che
  `ai-news`, `pgsql`, `redis` e `worker` siano in esecuzione e che PostgreSQL/Redis
  siano healthy.
- Le anomalie vengono aggiunte a `/home/max/backups/anp/service-health.log`.
- Dopo un deploy, eseguire `docker compose up -d` sull'intero stack e controllare
  `docker compose ps`; non avviare solo app/worker senza verificarne le dipendenze.
