#!/usr/bin/env bash
# Situação cadastral do CPF (nome e nascimento) — exemplo com curl
# Página da API: https://getbyte.co/apis/cpf-por-nome-e-nascimento
# Uso: GETBYTE_API_KEY=sua_chave ./curl.sh
#      NOME_MAE="Beltrana Exemplo de Tal" GETBYTE_API_KEY=sua_chave ./curl.sh
set -euo pipefail
: "${GETBYTE_API_KEY:?Defina GETBYTE_API_KEY com a chave da sua conta (https://getbyte.co/cadastro)}"

# Nome e data fictícios. nome_mae é opcional e estreita homônimos (total > 1).
if [[ -n "${NOME_MAE:-}" ]]; then
  corpo=$(NOME_MAE="$NOME_MAE" python3 -c 'import json,os; print(json.dumps({"nome":"Fulano Exemplo de Tal","data_nascimento":"1980-03-05","nome_mae":os.environ["NOME_MAE"]}))')
else
  corpo='{"nome":"Fulano Exemplo de Tal","data_nascimento":"1980-03-05"}'
fi

# -i mostra os cabeçalhos da resposta (é lá que vem o Retry-After).
curl -sS -i --max-time 60 -X POST "https://gateway.getbyte.co/api/v1/cpf/nome-nascimento" \
  -H "Authorization: Bearer ${GETBYTE_API_KEY}" \
  -H "Content-Type: application/json" \
  -d "$corpo"

# Como ler a resposta:
# 200: o resultado está em .data.pessoas (e o consulta_id junto, para guardar).
#   Se .data.total > 1, há homônimos: não escolha o primeiro CPF no automático.
# 400: erro de validação — nome incompleto, data inválida ou campo ausente. Não é cobrado.
#   Corpo: {"errors":{"message":"…","fields":[{"field":"…","message":"…"}]}}. Repetir não resolve.
# 403: empresa sem liberação ou sem aceite do termo de finalidade. Não é cobrado.
# 404 (code "not_found"): nenhuma pessoa com aquele nome e data. Não é cobrado.
# 503 + header Retry-After (code "upstream_unavailable"): a fonte não respondeu agora.
#   NÃO foi cobrado. Repita a MESMA requisição depois de Retry-After segundos,
#   sem trocar o dado enviado.
