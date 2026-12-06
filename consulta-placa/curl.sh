#!/usr/bin/env bash
# Consulta de placa (dados do veículo) — exemplo com curl
# Página da API: https://getbyte.co/apis/consulta-veiculos
# Uso: GETBYTE_API_KEY=sua_chave ./curl.sh
set -euo pipefail
: "${GETBYTE_API_KEY:?Defina GETBYTE_API_KEY com a chave da sua conta (https://getbyte.co/cadastro)}"

# -i mostra os cabeçalhos da resposta (é lá que vem o Retry-After).
curl -sS -i --max-time 60 -X POST "https://gateway.getbyte.co/api/v1/vehicles/data-v2" \
  -H "Authorization: Bearer ${GETBYTE_API_KEY}" \
  -H "Content-Type: application/json" \
  -d '{"plate":"ABC1D23"}'

# Como ler a resposta:
# 200: o resultado está em .data (e o consulta_id junto, para guardar).
# 400: erro de validação — placa ausente, inválida ou não encontrada na base. A mensagem dentro de `errors.fields` diz qual dos casos. Não é cobrado.
#   Corpo: {"errors":{"message":"…","fields":[{"field":"…","message":"…"}]}}. Repetir não resolve.
# 503 + header Retry-After (code "upstream_unavailable"): a fonte não respondeu agora.
#   NÃO foi cobrado. Repita a MESMA requisição depois de Retry-After segundos,
#   sem trocar o dado enviado.
