"""Situação cadastral do CPF (nome e nascimento) — exemplo em Python (requests).

Página da API: https://getbyte.co/apis/cpf-por-nome-e-nascimento
Uso: pip install requests && GETBYTE_API_KEY=sua_chave python3 python.py
     NOME_MAE="Beltrana Exemplo de Tal" GETBYTE_API_KEY=sua_chave python3 python.py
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
            f"{BASE_URL}/cpf/nome-nascimento",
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

        # 403: empresa sem liberação ou sem aceite do termo de finalidade. Não é cobrado.
        if r.status_code == 403:
            detalhe = corpo_resposta.get("message") or "Peça o acesso no painel ou em hey@getbyte.co."
            raise RuntimeError(
                "Sem liberação (403): esta API exige liberação da empresa e aceite do termo de finalidade. "
                + str(detalhe)
            )

        # 404 `not_found`: nenhuma pessoa com aquele nome e data. Não é cobrado.
        if r.status_code == 404:
            return None

        # 503 `upstream_unavailable`: a fonte não respondeu agora. NÃO foi cobrado.
        # Repita a MESMA requisição depois do Retry-After — não troque o dado enviado.
        if r.status_code == 503 and tentativa < tentativas:
            espera = int(r.headers.get("Retry-After") or 30)
            print(f"Fonte indisponível (503). Nova tentativa em {espera}s…", file=sys.stderr)
            time.sleep(espera)
            continue

        # 401 chave inválida ou de outro tipo · 402 sem saldo · 429 limite
        detalhe = corpo_resposta.get("message") or corpo_resposta.get("error") or "sem detalhe"
        raise RuntimeError(f"Erro {r.status_code}: {detalhe}")
    return None


if __name__ == "__main__":
    corpo = {
        "nome": "Fulano Exemplo de Tal",
        "data_nascimento": "1980-03-05",
    }
    nome_mae = os.environ.get("NOME_MAE")
    if nome_mae:
        corpo["nome_mae"] = nome_mae

    try:
        dados = consultar(corpo)
    except (ValueError, RuntimeError, requests.RequestException) as erro:
        sys.exit(str(erro))
    if dados is None:
        print("Sem resultado (veja o comentário do 404/503).")
    else:
        total = dados.get("total") or len(dados.get("pessoas") or [])
        if total > 1:
            print(
                f"Homônimos: total={total}. Não escolha o primeiro CPF no automático; "
                "reenvie com nome_mae ou confira a lista.",
                file=sys.stderr,
            )
        import json
        print(json.dumps(dados, ensure_ascii=False, indent=2))
