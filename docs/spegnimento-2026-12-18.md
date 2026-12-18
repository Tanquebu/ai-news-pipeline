# Spegnimento del 18/12/2026

Deciso dal titolare il 18/12/2026: **AI News è inutilizzato**. I container e
i job che lo alimentano sono stati fermati. Niente è stato cancellato: dati,
volumi, codice e configurazione sono intatti, e si riaccende in pochi minuti.

## Che cosa è stato fermato

1. **Container Docker**: `docker compose stop` sul `compose.yaml` del
   progetto, cioè `ai-news`, `worker`, `pgsql` e `redis`.
   - Hanno `restart: unless-stopped`, quindi restano fermi anche dopo un
     riavvio della macchina.
   - Volumi e database non sono stati toccati: non si è usato `down`.
2. **Crontab dell'host**: 7 righe commentate col prefisso `#SPENTO 18/12/2026`.
   - lo scheduler Laravel (`schedule:run` ogni minuto);
   - il backup giornaliero del DB (`/home/max/backups/anp/backup-anp-db.sh`);
   - la verifica dei servizi ogni 5 minuti (`scripts/ops/check-anp-services.sh`);
   - pm-agent, raccolta AI-news giornaliera via Claude Code
     (`tasks/scheduled/ai-news-claude-code.yaml`, alle 06:00);
   - pm-agent, raccolta AI-news giornaliera via Codex
     (`tasks/scheduled/ai-news-codex.yaml`, alle 06:20);
   - intake, il bridge feed → RAG (`scripts/feed/push-to-anp.py`, alle 07:30);
   - intake, l'export dei brief ANP approvati (`scripts/feed/export-brief.py`,
     alle 07:15).
3. **Task pm-agent già in coda**: i 3 task `ai-news-codex` in
   `paused_provider`, in attesa della quota Codex, sono passati ad
   `abandoned` su Airtable (`tskzVlfI6einU2uVZ`, `tskmL1bGQimP23Dd8`,
   `tskMNyOKS17WWUHoh`).

## Copie fatte prima di spegnere

- Dump del DB: `/home/max/backups/anp/anp-db-20261218-084531.sql.gz` (6,3 MB).
- Il crontab com'era prima:
  `/home/max/backups/anp/crontab-prima-dello-spegnimento-20261218.txt`.

## Effetti collaterali

- La sezione `/ia/news` di massimilianonicosia.it non riceve articoli nuovi.
  L'import `pnpm ianews:import` fallisce finché l'API è spenta; gli articoli
  già importati restano sul sito.
- Il corpus RAG non riceve più il feed di intake. Intake continua a
  funzionare per il resto.

## Come si riaccende

```
docker compose -f /home/max/projects/ai-news-pipeline/compose.yaml start
crontab -l | sed 's/^#SPENTO 18\/12\/2026 (AI News inutilizzato, riaccendere togliendo #SPENTO) //' | crontab -
```

Si possono anche riattivare solo alcune righe del crontab, a mano con
`crontab -e`. Le due raccolte AI-news di pm-agent ripartono dal giorno dopo.
