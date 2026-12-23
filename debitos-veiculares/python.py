"""Débitos veiculares (IPVA, multas e licenciamento) — exemplo em Python (requests).

Página da API: https://getbyte.co/apis/consulta-debitos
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


def espera_segundos(resposta, dados, padrao):
    corpo = (dados or {}).get("retry_after")
    try:
        if corpo is not None and float(corpo) > 0:
            return float(corpo)
    except (TypeError, ValueError):
        pass
    header = resposta.headers.get("Retry-After")
    try:
        if header is not None and float(header) > 0:
            return float(header)
    except (TypeError, ValueError):
        pass
    return padrao


def post(caminho, corpo):
    r = requests.post(
        f"{BASE_URL}{caminho}",
        json=corpo,
        headers={"Authorization": f"Bearer {API_KEY}"},
        timeout=60,
    )
    try:
        json_corpo = r.json()
    except ValueError:
        json_corpo = {}
    return r, json_corpo


def erro_http(r, corpo):
    # 400: erro de validação. O problema é o dado enviado — repetir não resolve.
    # O corpo é {"errors": {"message": "…", "fields": [{"field": "…", "message": "…"}]}}.
    if r.status_code == 400:
        erros = corpo.get("errors") or {}
        campos = "; ".join(f"{f.get('field')}: {f.get('message')}" for f in erros.get("fields", []))
        raise ValueError(f"Dado inválido (400): {campos or erros.get('message') or corpo.get('message')}")
    # 401 chave inválida ou de outro tipo · 402 sem saldo · 403 serviço não liberado · 429 limite
    detalhe = corpo.get("message") or corpo.get("error") or "sem detalhe"
    raise RuntimeError(f"Erro {r.status_code}: {detalhe}")


def consultar_debitos(plate, tentativas_envio=3, max_polls=30):
    r, json_corpo = None, {}
    for tentativa in range(1, tentativas_envio + 1):
        r, json_corpo = post("/vehicles/debts", {"plate": plate})

        # 429: já há consultas demais em andamento nesta conta (padrão 5).
        if r.status_code == 429 and tentativa < tentativas_envio:
            espera = espera_segundos(r, json_corpo.get("data") or json_corpo, 20)
            print(f"Limite de consultas em andamento (429). Nova tentativa em {espera:.0f}s…", file=sys.stderr)
            time.sleep(espera)
            continue

        # 503 `upstream_unavailable`: o órgão não respondeu agora. NÃO foi cobrado.
        # Repita a MESMA requisição depois do Retry-After — não troque a placa.
        if r.status_code == 503 and tentativa < tentativas_envio:
            espera = espera_segundos(r, json_corpo.get("data") or json_corpo, 30)
            print(f"Fonte indisponível (503). Nova tentativa em {espera:.0f}s…", file=sys.stderr)
            time.sleep(espera)
            continue
        break

    dados = json_corpo.get("data") or {}

    # 200: cache da última hora — o resultado já veio no envio.
    if r.status_code == 200 and dados.get("status") != "processing":
        if dados.get("status") and dados.get("status") != "done":
            raise RuntimeError(
                f"Consulta terminou com status {dados.get('status')} (failed e expired não são cobrados)."
            )
        return dados

    # 202: processing + job_id. O resultado sai em /vehicles/debts/status.
    if r.status_code != 202 and not (r.status_code == 200 and dados.get("status") == "processing"):
        erro_http(r, json_corpo)

    job_id = dados.get("job_id")
    if not job_id:
        raise RuntimeError("Resposta sem job_id; não há o que consultar no /status.")

    atual = dados
    polls = 0
    while atual.get("status") == "processing":
        polls += 1
        if polls > max_polls:
            raise RuntimeError(f"A consulta ainda estava em processing depois de {max_polls} tentativas.")
        espera = espera_segundos(r, atual, 20)
        print(f"Ainda processando. Nova consulta de status em {espera:.0f}s…", file=sys.stderr)
        time.sleep(espera)

        r, json_corpo = post("/vehicles/debts/status", {"job_id": job_id})
        if r.status_code == 503:
            atual = {**atual, "status": "processing", "retry_after": espera_segundos(r, {}, 30)}
            continue
        if r.status_code not in (200, 202):
            erro_http(r, json_corpo)
        atual = json_corpo.get("data") or {}

    # done é cobrado (inclusive com total 0); failed e expired não são.
    if atual.get("status") != "done":
        raise RuntimeError(
            f"Consulta terminou com status {atual.get('status') or 'desconhecido'} (failed e expired não são cobrados)."
        )
    return atual


if __name__ == "__main__":
    try:
        dados = consultar_debitos("ABC1D23")
    except (ValueError, RuntimeError, requests.RequestException) as erro:
        sys.exit(str(erro))
    import json
    print(json.dumps(dados, ensure_ascii=False, indent=2))
