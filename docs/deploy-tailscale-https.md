# Deploy HTTPS privato via Tailscale Serve

## Scopo

La UI e l'API di AI News Pipeline sono accessibili nella tailnet tramite un URL HTTPS MagicDNS configurato sul nodo di deploy:

```text
https://<host>.<tailnet>.ts.net:<https-port>
```

La porta 443 dello stesso hostname resta riservata a n8n e pubblicata tramite Tailscale Funnel. Non aggiungere route ANP su quella porta o sotto il suo path root.

## Configurazione attuale

Il container ANP è pubblicato su un indirizzo privato della macchina. Tailscale Serve termina TLS su una porta HTTPS privata e fa proxy verso quel backend. I valori esatti restano nella configurazione non versionata del nodo o nel control plane Tailscale, non nel repository:

```bash
tailscale serve --bg --https=<https-port> http://<private-backend-host>:<backend-port>
```

Verificare senza modificare la configurazione:

```bash
tailscale serve status
sudo ss -ltnp '( sport = :<https-port> )'
curl -I https://<host>.<tailnet>.ts.net:<https-port>
```

Per disabilitare soltanto questa route:

```bash
tailscale serve --https=<https-port> off
```

## Laravel dietro TLS termination

Tailscale inoltra la richiesta al container in HTTP. In produzione `AppServiceProvider` forza quindi lo schema HTTPS per ogni URL generato da Laravel. Questo evita asset Vite con URL `http://...` e il conseguente blocco mixed content nel browser.

La scelta non richiede di fidarsi indiscriminatamente degli header `X-Forwarded-*` inviabili dai client.

## Evoluzione desiderata

Il bind corrente esiste per compatibilita con consumatori preesistenti. Quando tutti i consumer saranno migrati all'URL HTTPS sopra, cambiare `APP_PORT` in `127.0.0.1:8080`, ricreare il servizio `ai-news`, quindi ripuntare Serve a `http://127.0.0.1:8080`.

In quel momento Tailscale Serve restera l'unico ingresso remoto per ANP.
