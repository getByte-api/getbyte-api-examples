#!/usr/bin/env bash
# Débitos veiculares (IPVA, multas e licenciamento) — exemplo com curl
# Página da API: https://getbyte.co/apis/consulta-debitos
# Uso: GETBYTE_API_KEY=sua_chave ./curl.sh
set -euo pipefail
: "${GETBYTE_API_KEY:?Defina GETBYTE_API_KEY com a chave da sua conta (https://getbyte.co/cadastro)}"

BASE="https://gateway.getbyte.co/api/v1"
TMP="$(mktemp)"
HDR="$(mktemp)"
trap 'rm -f "$TMP" "$HDR"' EXIT

post() {
  local url="$1" body="$2"
  curl -sS -D "$HDR" -o "$TMP" -w "%{http_code}" --max-time 60 -X POST "$url" \
    -H "Authorization: Bearer ${GETBYTE_API_KEY}" \
    -H "Content-Type: application/json" \
    -d "$body"
}

campo() {
  python3 -c 'import json,sys
try:
    d=json.load(open(sys.argv[1]))
except Exception:
    print("")
    raise SystemExit
cur=d
for k in sys.argv[2].split("."):
    if not isinstance(cur, dict) or k not in cur:
        print("")
        raise SystemExit
    cur=cur[k]
print("" if cur is None else cur)
' "$TMP" "$1"
}

retry_after_header() {
  awk 'BEGIN{IGNORECASE=1} /^Retry-After:/ {gsub("\r",""); print $2; exit}' "$HDR"
}

mostrar() {
  local http="$1"
  echo "HTTP ${http}"
  cat "$TMP"
  echo
}

# 1. Envia a placa: 202 com job_id (ou 200 com o resultado, se a placa foi consultada na última hora).
http="$(post "$BASE/vehicles/debts" '{"plate":"ABC1D23"}')"
mostrar "$http"

if [[ "$http" == "200" ]]; then
  status="$(campo data.status)"
  if [[ -z "$status" || "$status" == "done" ]]; then
    exit 0
  fi
fi

if [[ "$http" != "202" && "$http" != "200" ]]; then
  # 400 placa inválida · 401 chave · 402 sem saldo · 429 consultas em andamento · 503 órgão recusou
  # Nenhum desses é cobrado. No 503, espere o Retry-After e repita a MESMA requisição.
  exit 1
fi

job_id="$(campo data.job_id)"
retry="$(campo data.retry_after)"
status="$(campo data.status)"
retry="${retry:-20}"

if [[ -z "$job_id" ]]; then
  echo "Resposta sem job_id; não há o que consultar no /status." >&2
  exit 1
fi

# 2. Pergunta o resultado a cada retry_after segundos, até sair de "processing".
tentativas=0
while [[ "$status" == "processing" ]]; do
  tentativas=$((tentativas + 1))
  if (( tentativas > 30 )); then
    echo "A consulta ainda estava em processing depois de ${tentativas} tentativas." >&2
    exit 1
  fi
  echo "Ainda processando. Nova consulta de status em ${retry}s…" >&2
  sleep "$retry"
  http="$(post "$BASE/vehicles/debts/status" "{\"job_id\":\"${job_id}\"}")"
  mostrar "$http"

  if [[ "$http" == "503" ]]; then
    espera="$(retry_after_header)"
    retry="${espera:-30}"
    status="processing"
    continue
  fi
  if [[ "$http" != "200" && "$http" != "202" ]]; then
    exit 1
  fi
  status="$(campo data.status)"
  novo="$(campo data.retry_after)"
  retry="${novo:-$retry}"
done

# Como ler a resposta:
# 202: processing + job_id + retry_after. Espere e pergunte em /vehicles/debts/status.
# 200 + status done: o resultado está em .data (total, ipva, multas, licenciamento, outros).
# done é cobrado, inclusive com total 0. failed e expired não são cobrados.
# 400: placa ausente, inválida ou não encontrada. Não é cobrado.
# 429: já há consultas demais em andamento nesta conta. Espere o Retry-After.
# 503 + header Retry-After (code "upstream_unavailable"): o órgão não respondeu agora.
#   NÃO foi cobrado. Repita a MESMA requisição depois de Retry-After segundos.

if [[ "$status" != "done" ]]; then
  echo "Consulta terminou com status ${status:-desconhecido}." >&2
  exit 1
fi
