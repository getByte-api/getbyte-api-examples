#!/usr/bin/env bash
# Quadro societário (QSA) — exemplo com curl
# Página da API: https://getbyte.co/apis/quadro-societario
# Uso: GETBYTE_API_KEY=sua_chave ./curl.sh
set -euo pipefail
: "${GETBYTE_API_KEY:?Defina GETBYTE_API_KEY com a chave da sua conta (https://getbyte.co/cadastro)}"

# -i mostra os cabeçalhos da resposta (é lá que vem o Retry-After).
curl -sS -i --max-time 60 -X POST "https://gateway.getbyte.co/api/v1/cnpj/qsa" \
  -H "Authorization: Bearer ${GETBYTE_API_KEY}" \
  -H "Content-Type: application/json" \
  -d '{"cnpj":"11222333000181"}'

# Como ler a resposta:
# 200: o resultado está em .data.socios (e o consulta_id junto, para guardar).
# 400: erro de validação — CNPJ ausente, fora do formato ou com dígito verificador inválido. Não é cobrado.
#   Corpo: {"errors":{"message":"…","fields":[{"field":"…","message":"…"}]}}. Repetir não resolve.
# 404 (code "not_found"): CNPJ inexistente. Não é cobrado.
# 503 + header Retry-After (code "upstream_unavailable"): a fonte não respondeu agora.
#   NÃO foi cobrado. Repita a MESMA requisição depois de Retry-After segundos,
#   sem trocar o dado enviado.
