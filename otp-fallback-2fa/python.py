"""2FA / OTP com fallback automático: WhatsApp oficial (Meta Cloud API) -> SMS OTP.

Páginas das APIs:
  https://getbyte.co/apis/whatsapp-otp
  https://getbyte.co/apis/sms-otp
Guia completo:
  https://getbyte.co/blog/como-implementar-2fa-otp-whatsapp-sms-brasil

Uso:
  GETBYTE_WHATSAPP_OTP_KEY=... GETBYTE_SMS_OTP_KEY=... python3 python.py enviar 5511999999999
  GETBYTE_WHATSAPP_OTP_KEY=... GETBYTE_SMS_OTP_KEY=... python3 python.py verificar whatsapp <token> <codigo>
  GETBYTE_WHATSAPP_OTP_KEY=... GETBYTE_SMS_OTP_KEY=... python3 python.py verificar sms <token> <codigo>
"""

import os
import sys
import requests

BASE_URL = "https://gateway.getbyte.co/api/v1"
WA_KEY = os.environ.get("GETBYTE_WHATSAPP_OTP_KEY")
SMS_KEY = os.environ.get("GETBYTE_SMS_OTP_KEY")


def _post(caminho: str, chave: str, payload: dict) -> requests.Response:
    return requests.post(
        f"{BASE_URL}{caminho}",
        headers={"Authorization": f"Bearer {chave}", "Content-Type": "application/json"},
        json=payload,
        timeout=15,
    )


def _json_seguro(resp: requests.Response) -> dict:
    try:
        return resp.json()
    except ValueError:
        return {}


def enviar_com_fallback(numero: str, locale: str = "pt-BR") -> dict:
    if not WA_KEY or not SMS_KEY:
        raise RuntimeError("Defina GETBYTE_WHATSAPP_OTP_KEY e GETBYTE_SMS_OTP_KEY.")

    wa = _post("/whatsapp-otp/otp/send", WA_KEY, {"number": numero, "locale": locale})
    wa_body = _json_seguro(wa)
    if wa.ok:
        return {"canal": "whatsapp", **wa_body["data"]}

    # 429 é janela mínima de reenvio (não cobrado): respeite o cooldown sem acionar outro canal.
    if wa.status_code == 429:
        espera = wa_body.get("retry_after") or wa.headers.get("Retry-After") or 60
        raise RuntimeError(f"Aguarde {espera}s para reenviar (429, não cobrado).")

    # Qualquer outro erro (ex.: 401 chave inválida, 403, 500) falha alto, sem acionar o SMS,
    # para não mascarar erro de configuração como custo de SMS.
    if wa.status_code not in (422, 503):
        raise RuntimeError(
            f"WhatsApp OTP retornou {wa.status_code} ({wa_body.get('message', 'falha')}). "
            "Fallback SMS não acionado: ele só ocorre em 422 ou 503."
        )

    # Só 422 ou 503 no WhatsApp acionam o fallback por SMS, com o mesmo contrato.
    print(
        f"WhatsApp OTP retornou {wa.status_code} ({wa_body.get('message', 'falha')}). Acionando fallback SMS...",
        file=sys.stderr,
    )
    sms = _post("/sms/otp/send", SMS_KEY, {"number": numero, "locale": locale})
    sms_body = _json_seguro(sms)
    if sms.ok:
        return {"canal": "sms", **sms_body["data"]}

    if sms.status_code == 429:
        espera = sms_body.get("retry_after") or sms.headers.get("Retry-After") or 60
        raise RuntimeError(f"Fallback SMS em cooldown: aguarde {espera}s (429, não cobrado).")

    raise RuntimeError(f"Falha no fallback SMS ({sms.status_code}): {sms_body.get('message', 'sem detalhe')}")


def verificar(canal: str, token: str, codigo: str) -> dict:
    if canal not in ("whatsapp", "sms"):
        raise ValueError("Canal deve ser 'whatsapp' ou 'sms'.")
    caminho = "/whatsapp-otp/otp/verify" if canal == "whatsapp" else "/sms/otp/verify"
    chave = WA_KEY if canal == "whatsapp" else SMS_KEY
    if not chave:
        raise RuntimeError(f"Chave não definida para o canal {canal}.")

    r = _post(caminho, chave, {"token": token, "code": codigo})
    body = _json_seguro(r)
    if r.ok:
        return body["data"]
    raise RuntimeError(f"Erro {r.status_code} na validação: {body.get('message', 'código inválido ou expirado')}")


def main() -> None:
    args = sys.argv[1:]
    try:
        if len(args) == 2 and args[0] == "enviar":
            res = enviar_com_fallback(args[1])
            print(
                f"Enviado via {res['canal']}. token={res['token']} "
                f"expira={res['expires_at']} reenviar_apos={res['resend_after']}s"
            )
        elif len(args) == 4 and args[0] == "verificar":
            res = verificar(args[1], args[2], args[3])
            print(f"Código verificado com sucesso via {args[1]} em {res['verified_at']}")
        else:
            print(
                "Uso: python3 python.py enviar <numero> | python3 python.py verificar <whatsapp|sms> <token> <codigo>",
                file=sys.stderr,
            )
            sys.exit(1)
    except Exception as exc:
        print(str(exc), file=sys.stderr)
        sys.exit(1)


if __name__ == "__main__":
    main()
