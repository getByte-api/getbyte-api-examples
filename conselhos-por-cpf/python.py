"""Conselhos de classe por CPF — exemplo em Python (requests).

Página da API: https://getbyte.co/apis/conselhos-por-cpf
Uso: pip install requests && GETBYTE_API_KEY=sua_chave CPF=<cpf_do_titular> python3 python.py
"""
import os
import sys
import time

import requests

BASE_URL = "https://gateway.getbyte.co/api/v1"
API_KEY = os.environ.get("GETBYTE_API_KEY")

# CPF de exemplo: informe um CPF pelo qual você tenha base legal para consultar.
CPF = os.environ.get("CPF")


def cpf_valido(cpf: str) -> bool:
    digitos = "".join(c for c in cpf if c.isdigit())
    if len(digitos) != 11 or digitos == digitos[0] * 11:
        return False

    def dv(base: str) -> str:
        soma = sum(int(d) * p for d, p in zip(base, range(len(base) + 1, 1, -1)))
        resto = soma % 11
        return "0" if resto < 2 else str(11 - resto)

    return dv(digitos[:9]) == digitos[9] and dv(digitos[:10]) == digitos[10]


def consultar(corpo, tentativas=3):
    for tentativa in range(1, tentativas + 1):
        r = requests.post(
            f"{BASE_URL}/cpf/conselhos",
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
    if not API_KEY:
        sys.exit("Defina GETBYTE_API_KEY com a chave da sua conta. Crie a conta em https://getbyte.co/cadastro")
    if not CPF:
        sys.exit("Defina a variável de ambiente CPF (ex.: CPF=<cpf_do_titular>).")
    if not cpf_valido(CPF):
        sys.exit(
            "CPF inválido: dígito verificador errado ou todos os dígitos iguais. "
            "Corrija o número (11 dígitos, sem sequência repetida) antes de consultar. "
            "A API não foi chamada."
        )
    try:
        dados = consultar({"cpf": CPF})
    except (ValueError, RuntimeError, requests.RequestException) as erro:
        sys.exit(str(erro))
    if dados is None:
        print("Sem resultado (veja o comentário do 404/503).")
    else:
        import json
        print(json.dumps(dados, ensure_ascii=False, indent=2))
