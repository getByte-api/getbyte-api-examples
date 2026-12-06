"""WhatsApp OTP (código de verificação pelo canal oficial do WhatsApp) — exemplo em Python (requests).

Página da API: https://getbyte.co/apis/whatsapp-otp

Uso:
  pip install requests
  GETBYTE_API_KEY=sua_chave python3 python.py enviar 5511999999999
  GETBYTE_API_KEY=sua_chave python3 python.py verificar <token> <codigo>

Erros que este exemplo trata:
  422 validação (número, token ou código inválido). Nos serviços de OTP o erro de validação é 422
      com {"error":true,"message":"…"} — diferente das consultas (placa, CPF), que usam 400 com errors.fields.
  429 reenvio antes da espera mínima: traz retry_after no corpo e o header Retry-After. Não é cobrado.
  503 indisponível agora: NÃO foi cobrado. Espere o Retry-After e repita com o MESMO número.
      Se a nova tentativa voltar 429, espere o retry_after dela (a janela de reenvio pode já ter aberto).
"""
import os
import sys

import requests

BASE_URL = "https://gateway.getbyte.co/api/v1"
API_KEY = os.environ.get("GETBYTE_API_KEY")
if not API_KEY:
    sys.exit("Defina GETBYTE_API_KEY com a chave da sua conta. Crie a conta em https://getbyte.co/cadastro")


def chamar(caminho, corpo):
    r = requests.post(
        f"{BASE_URL}{caminho}",
        json=corpo,
        headers={"Authorization": f"Bearer {API_KEY}"},
        timeout=30,
    )
    try:
        j = r.json()
    except ValueError:
        j = {}
    if r.ok:
        return j.get("data")

    if r.status_code == 429:
        espera = j.get("retry_after") or r.headers.get("Retry-After")
        raise RuntimeError(f"Aguarde {espera}s para reenviar (429, não cobrado).")
    if r.status_code == 503:
        espera = r.headers.get("Retry-After") or 30
        raise RuntimeError(f"Indisponível agora (503, não cobrado). Repita com o MESMO número em {espera}s.")
    # 422 validação · 401 chave inválida ou de outro tipo · 404 token não encontrado · 402 sem saldo
    detalhe = j.get("message") or j.get("error") or "sem detalhe"
    raise RuntimeError(f"Erro {r.status_code}: {detalhe}")


if __name__ == "__main__":
    args = sys.argv[1:]
    try:
        if len(args) == 2 and args[0] == "enviar":
            # Número internacional, só dígitos: 55 + DDD + número.
            d = chamar("/whatsapp-otp/otp/send", {"number": args[1]})
            # Guarde o token no SEU servidor (nunca no navegador): ele é a chave do /verify.
            print(f"Enviado. token={d['token']} expira={d['expires_at']} reenviar_apos={d['resend_after']}s")
        elif len(args) == 3 and args[0] == "verificar":
            d = chamar("/whatsapp-otp/otp/verify", {"token": args[1], "code": args[2]})
            print(f"Código verificado em {d['verified_at']}")
        else:
            sys.exit("Uso: python3 python.py enviar <numero> | python3 python.py verificar <token> <codigo>")
    except (RuntimeError, requests.RequestException) as erro:
        sys.exit(str(erro))
