#!/usr/bin/env bash

# Emits a timestamped line only when an ANP Docker service is unavailable or unhealthy.
# Designed to run from cron; stdout should be appended to a persistent operations log.

set -uo pipefail

readonly compose_file="/home/max/projects/ai-news-pipeline/compose.yaml"
readonly services=(ai-news pgsql redis worker)

issues=()

for service in "${services[@]}"; do
    container_id="$(docker compose -f "$compose_file" ps -q "$service" 2>/dev/null)"

    if [[ -z "$container_id" ]]; then
        issues+=("$service=missing")
        continue
    fi

    state="$(docker inspect --format '{{.State.Status}} {{if .State.Health}}{{.State.Health.Status}}{{end}}' "$container_id" 2>/dev/null)"

    if [[ -z "$state" ]]; then
        issues+=("$service=uninspectable")
        continue
    fi

    read -r runtime_state health_state <<< "$state"

    if [[ "$runtime_state" != "running" ]]; then
        issues+=("$service=$runtime_state")
    elif [[ "$service" == "pgsql" || "$service" == "redis" ]] && [[ "$health_state" != "healthy" ]]; then
        issues+=("$service=running/$health_state")
    fi
done

if ((${#issues[@]} > 0)); then
    printf '[%(%F %T %Z)T] ANP service health check failed: %s\n' -1 "${issues[*]}"
    exit 1
fi
