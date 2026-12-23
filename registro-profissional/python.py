"""Registro profissional (CRM, CRO, CRBM, CRF e OAB) — exemplo em Python (requests).

Página da API: https://getbyte.co/apis/registro-profissional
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


def consultar(corpo, tentativas=3):
    for tentativa in range(1, tentativas + 1):
        r = requests.post(
            f"{BASE_URL}/conselhos/registro",
            json=corpo,
            headers={"Authorization": f"Bearer {API_KEY}"},
            timeout=60,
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

        # 404 `not_found`: não consta na base. É uma resposta, não uma falha. Não é cobrado.
        if r.status_code == 404:
            return None

        # 503 `upstream_unavailable`: a fonte não respondeu agora. NÃO foi cobrado.
        # Repita a MESMA requisição depois do Retry-After — não troque o dado enviado.
        if r.status_code == 503 and tentativa < tentativas:
            espera = int(r.headers.get("Retry-After") or 30)
            print(f"Fonte indisponível (503). Nova tentativa em {espera}s…", file=sys.stderr)
            time.sleep(espera)
            continue

        # 401 chave inválida ou de outro tipo · 402 sem saldo · 403 serviço não liberado · 429 limite
        detalhe = corpo_resposta.get("message") or corpo_resposta.get("error") or "sem detalhe"
        raise RuntimeError(f"Erro {r.status_code}: {detalhe}")
    return None


if __name__ == "__main__":
    try:
        dados = consultar({"council": "crm", "number": "12345", "uf": "PR"})
    except (ValueError, RuntimeError, requests.RequestException) as erro:
        sys.exit(str(erro))
    if dados is None:
        print("Sem resultado (veja o comentário do 404/503).")
    else:
        import json
        print(json.dumps(dados, ensure_ascii=False, indent=2))
