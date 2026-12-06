"""IP risco e anonimato (VPN, proxy, Tor) — exemplo em Python (requests).

Página da API: https://getbyte.co/apis/ip-risk
Uso: pip install requests && GETBYTE_API_KEY=sua_chave python3 python.py
"""
import os
import sys
import time

import requests

BASE_URL = "https://gateway.getbyte.co/api/v1"
API_KEY = os.environ.get("GETBYTE_API_KEY")
if not API_KEY:
    sys.exit("Defina GETBYTE_API_KEY com a chave da sua conta. Crie a conta em https://getbyte.co/cadastro")


def consultar(corpo, tentativas=1):
    for tentativa in range(1, tentativas + 1):
        r = requests.post(
            f"{BASE_URL}/ip/risk",
            json=corpo,
            headers={"Authorization": f"Bearer {API_KEY}"},
            timeout=30,
        )
        try:
            corpo_resposta = r.json()
        except ValueError:
            corpo_resposta = {}

        if r.ok:
            return corpo_resposta.get("data")

        # 400: erro de validação. O problema é o dado enviado — repetir não resolve.
        # O corpo é {"errors": {"message": "…", "fields": [{"field": "…", "message": "…"}]}}.
        if r.status_code == 400:
            erros = corpo_resposta.get("errors") or {}
            campos = "; ".join(f"{f.get('field')}: {f.get('message')}" for f in erros.get("fields", []))
            raise ValueError(f"Dado inválido (400): {campos or erros.get('message') or corpo_resposta.get('message')}")

        # 503: nesta API o 503 significa que não há sinais para este IP ("não sei", que é diferente de "limpo"). Não é cobrado; repetir na hora não ajuda.
        if r.status_code == 503:
            return None

        # 401 chave inválida ou de outro tipo · 402 sem saldo · 403 serviço não liberado · 429 limite
        detalhe = corpo_resposta.get("message") or corpo_resposta.get("error") or "sem detalhe"
        raise RuntimeError(f"Erro {r.status_code}: {detalhe}")
    return None


if __name__ == "__main__":
    try:
        dados = consultar({"ip": "8.8.8.8"})
    except (ValueError, RuntimeError, requests.RequestException) as erro:
        sys.exit(str(erro))
    if dados is None:
        print("Sem resultado (veja o comentário do 404/503).")
    else:
        import json
        print(json.dumps(dados, ensure_ascii=False, indent=2))
