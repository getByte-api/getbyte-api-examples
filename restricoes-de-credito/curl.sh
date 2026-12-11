#!/usr/bin/env bash
# Restrição de crédito de CPF ou CNPJ: Serasa, Boa Vista, protestos e score — exemplo com curl
# Página da API: https://getbyte.co/apis/restricoes-de-credito
# Uso: GETBYTE_API_KEY=sua_chave ./curl.sh
# CNPJ fictício 11222333000181 (o mesmo da consulta CNPJ). Para um CPF com base legal: DOCUMENT=<cpf> ./curl.sh
set -euo pipefail
: "${GETBYTE_API_KEY:?Defina GETBYTE_API_KEY com a chave da sua conta (https://getbyte.co/cadastro)}"
DOCUMENTO="${DOCUMENT:-11222333000181}"

# -i mostra os cabeçalhos da resposta (é lá que vem o Retry-After).
curl -sS -i --max-time 60 -X POST "https://gateway.getbyte.co/api/v1/credito/restricoes" \
  -H "Authorization: Bearer ${GETBYTE_API_KEY}" \
  -H "Content-Type: application/json" \
  -d "{\"document\":\"${DOCUMENTO}\"}"

# Como ler a resposta:
# 200: o resultado está em .data (e o consulta_id junto, para guardar).
# 400: documento ausente ou fora do formato. Não é cobrado. Repetir igual não resolve.
#   A OpenAPI descreve {"error":true,"message":"…"}. Outras consultas usam
#   {"errors":{"message":"…","fields":[{"field":"…","message":"…"}]}}.
# 403: API restrita — falta liberação da empresa ou aceite do termo. Não é cobrado.
# 503 + header Retry-After (code "upstream_unavailable"): a fonte não respondeu agora.
#   NÃO foi cobrado. Repita a MESMA requisição depois de Retry-After segundos,
#   sem trocar o dado enviado.
