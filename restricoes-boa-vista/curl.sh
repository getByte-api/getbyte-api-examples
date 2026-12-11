#!/usr/bin/env bash
# Negativação no Boa Vista (SCPC) por CPF — exemplo com curl
# Página da API: https://getbyte.co/apis/restricoes-boa-vista
# Uso: GETBYTE_API_KEY=sua_chave CPF=<cpf_do_titular> ./curl.sh
set -euo pipefail
: "${GETBYTE_API_KEY:?Defina GETBYTE_API_KEY com a chave da sua conta (https://getbyte.co/cadastro)}"
: "${CPF:?Defina CPF com um CPF pelo qual você tenha base legal para consultar}"

# -i mostra os cabeçalhos da resposta (é lá que vem o Retry-After).
curl -sS -i --max-time 60 -X POST "https://gateway.getbyte.co/api/v1/credito/boa-vista" \
  -H "Authorization: Bearer ${GETBYTE_API_KEY}" \
  -H "Content-Type: application/json" \
  -d "{\"cpf\":\"${CPF}\"}"

# Como ler a resposta:
# 200: o resultado está em .data (e o consulta_id junto, para guardar).
# 400: documento ausente ou fora do formato. Não é cobrado. Repetir igual não resolve.
#   A OpenAPI descreve {"error":true,"message":"…"}. Outras consultas usam
#   {"errors":{"message":"…","fields":[{"field":"…","message":"…"}]}}.
# 403: API restrita — falta liberação da empresa ou aceite do termo. Não é cobrado.
# 503 + header Retry-After (code "upstream_unavailable"): a fonte não respondeu agora.
#   NÃO foi cobrado. Repita a MESMA requisição depois de Retry-After segundos,
#   sem trocar o dado enviado.
