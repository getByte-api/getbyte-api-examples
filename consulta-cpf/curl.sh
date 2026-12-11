#!/usr/bin/env bash
# Consulta CPF básico — exemplo com curl
# Página da API: https://getbyte.co/apis/consulta-cpf
# Uso: GETBYTE_API_KEY=sua_chave CPF=<cpf_do_titular> ./curl.sh
set -euo pipefail
: "${GETBYTE_API_KEY:?Defina GETBYTE_API_KEY com a chave da sua conta (https://getbyte.co/cadastro)}"
: "${CPF:?Defina CPF com um CPF pelo qual você tenha base legal para consultar}"

# A API confere o dígito verificador e responde 400 para CPF com DV errado ou com todos os dígitos iguais.
# Validar do seu lado, antes do POST, evita a ida e volta e dá a mensagem certa ao usuário no formulário.
# Python, Node.js e PHP nesta pasta já fazem isso.

# -i mostra os cabeçalhos da resposta (é lá que vem o Retry-After).
curl -sS -i --max-time 60 -X POST "https://gateway.getbyte.co/api/v1/cpf/basico" \
  -H "Authorization: Bearer ${GETBYTE_API_KEY}" \
  -H "Content-Type: application/json" \
  -d "{\"cpf\":\"${CPF}\"}"

# Como ler a resposta:
# 200: o resultado está em .data (e o consulta_id junto, para guardar).
# 400: erro de validação — CPF ausente, fora do formato ou não encontrado na base. Não é cobrado.
#   Corpo: {"errors":{"message":"…","fields":[{"field":"…","message":"…"}]}}. Repetir não resolve.
# 503 + header Retry-After (code "upstream_unavailable"): a fonte não respondeu agora.
#   NÃO foi cobrado. Repita a MESMA requisição depois de Retry-After segundos,
#   sem trocar o dado enviado.
