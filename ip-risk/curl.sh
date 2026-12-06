#!/usr/bin/env bash
# IP risco e anonimato (VPN, proxy, Tor) — exemplo com curl
# Página da API: https://getbyte.co/apis/ip-risk
# Uso: GETBYTE_API_KEY=sua_chave ./curl.sh
set -euo pipefail
: "${GETBYTE_API_KEY:?Defina GETBYTE_API_KEY com a chave da sua conta (https://getbyte.co/cadastro)}"

# -i mostra os cabeçalhos da resposta (é lá que vem o Retry-After).
curl -sS -i --max-time 30 -X POST "https://gateway.getbyte.co/api/v1/ip/risk" \
  -H "Authorization: Bearer ${GETBYTE_API_KEY}" \
  -H "Content-Type: application/json" \
  -d '{"ip":"8.8.8.8"}'

# Como ler a resposta:
# 200: o resultado está em .data (e o consulta_id junto, para guardar).
# 400: erro de validação — IP inválido, privado ou reservado. Aqui o corpo é `{"error":true,"message":"…"}`.
#   Corpo: {"errors":{"message":"…","fields":[{"field":"…","message":"…"}]}}. Repetir não resolve.
# 503: nesta API o 503 significa que não há sinais para este IP ("não sei", que é diferente de "limpo"). Não é cobrado; repetir na hora não ajuda.
