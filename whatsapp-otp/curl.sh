#!/usr/bin/env bash
# WhatsApp OTP (código de verificação pelo canal oficial do WhatsApp) — exemplo com curl
# Página da API: https://getbyte.co/apis/whatsapp-otp
#
# Uso:
#   GETBYTE_API_KEY=sua_chave ./curl.sh enviar 5511999999999
#   GETBYTE_API_KEY=sua_chave ./curl.sh verificar <token> <codigo>
#
# Erros que este exemplo trata:
#   422 validação (número, token ou código inválido). Nos serviços de OTP o erro de validação é 422
#       com {"error":true,"message":"…"} — diferente das consultas (placa, CPF), que usam 400 com errors.fields.
#   429 reenvio antes da espera mínima: traz retry_after no corpo e o header Retry-After. Não é cobrado.
#   503 indisponível agora: NÃO foi cobrado. Espere o Retry-After e repita com o MESMO número.
#       Se a nova tentativa voltar 429, espere o retry_after dela (a janela de reenvio pode já ter aberto).
set -euo pipefail
: "${GETBYTE_API_KEY:?Defina GETBYTE_API_KEY com a chave da sua conta (https://getbyte.co/cadastro)}"

BASE_URL="https://gateway.getbyte.co/api/v1"

case "${1:-}" in
  enviar)
    : "${2:?Informe o número: ./curl.sh enviar 5511999999999}"
    # -i mostra os cabeçalhos (Retry-After vem lá). Guarde o data.token no SEU servidor.
    curl -sS -i --max-time 30 -X POST "$BASE_URL/whatsapp-otp/otp/send" \
      -H "Authorization: Bearer ${GETBYTE_API_KEY}" \
      -H "Content-Type: application/json" \
      -d "{\"number\":\"$2\"}"
    ;;
  verificar)
    : "${2:?Informe o token}"
    : "${3:?Informe o código}"
    curl -sS -i --max-time 30 -X POST "$BASE_URL/whatsapp-otp/otp/verify" \
      -H "Authorization: Bearer ${GETBYTE_API_KEY}" \
      -H "Content-Type: application/json" \
      -d "{\"token\":\"$2\",\"code\":\"$3\"}"
    ;;
  *)
    echo "Uso: ./curl.sh enviar <numero> | ./curl.sh verificar <token> <codigo>" >&2
    exit 1
    ;;
esac
