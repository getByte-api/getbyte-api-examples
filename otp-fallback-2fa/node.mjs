// 2FA / OTP com fallback automático: WhatsApp oficial (Meta Cloud API) -> SMS OTP
// Node.js 18+ (fetch nativo, sem dependências)
//
// Páginas das APIs:
//   https://getbyte.co/apis/whatsapp-otp
//   https://getbyte.co/apis/sms-otp
// Guia completo:
//   https://getbyte.co/blog/como-implementar-2fa-otp-whatsapp-sms-brasil
//
// Uso:
//   GETBYTE_WHATSAPP_OTP_KEY=... GETBYTE_SMS_OTP_KEY=... node node.mjs enviar 5511999999999
//   GETBYTE_WHATSAPP_OTP_KEY=... GETBYTE_SMS_OTP_KEY=... node node.mjs verificar whatsapp <token> <codigo>
//   GETBYTE_WHATSAPP_OTP_KEY=... GETBYTE_SMS_OTP_KEY=... node node.mjs verificar sms <token> <codigo>

const BASE_URL = "https://gateway.getbyte.co/api/v1";
const WA_KEY = process.env.GETBYTE_WHATSAPP_OTP_KEY;
const SMS_KEY = process.env.GETBYTE_SMS_OTP_KEY;

async function chamar(caminho, chave, corpo) {
  const resposta = await fetch(`${BASE_URL}${caminho}`, {
    method: "POST",
    headers: { Authorization: `Bearer ${chave}`, "Content-Type": "application/json" },
    body: JSON.stringify(corpo),
    signal: AbortSignal.timeout(15_000),
  });
  const json = await resposta.json().catch(() => ({}));
  return { ok: resposta.ok, status: resposta.status, json, headers: resposta.headers };
}

async function enviarComFallback(number, locale = "pt-BR") {
  if (!WA_KEY || !SMS_KEY) {
    throw new Error("Defina GETBYTE_WHATSAPP_OTP_KEY e GETBYTE_SMS_OTP_KEY.");
  }

  const wa = await chamar("/whatsapp-otp/otp/send", WA_KEY, { number, locale });
  if (wa.ok) {
    return { canal: "whatsapp", ...wa.json.data };
  }

  // 429 é janela mínima de reenvio (não cobrado): respeite o cooldown sem acionar outro canal.
  if (wa.status === 429) {
    const espera = wa.json.retry_after ?? Number(wa.headers.get("retry-after")) ?? 60;
    throw new Error(`Aguarde ${espera}s para reenviar (429, não cobrado).`);
  }

  // Qualquer outro erro (ex.: 401 chave inválida, 403, 500) falha alto, sem acionar o SMS,
  // para não mascarar erro de configuração como custo de SMS.
  if (wa.status !== 422 && wa.status !== 503) {
    throw new Error(
      `WhatsApp OTP retornou ${wa.status} (${wa.json.message ?? "falha"}). ` +
        "Fallback SMS não acionado: ele só ocorre em 422 ou 503.",
    );
  }

  // Só 422 ou 503 no WhatsApp acionam o fallback por SMS, com o mesmo contrato.
  console.warn(`WhatsApp OTP retornou ${wa.status} (${wa.json.message ?? "falha"}). Acionando fallback SMS...`);
  const sms = await chamar("/sms/otp/send", SMS_KEY, { number, locale });
  if (sms.ok) {
    return { canal: "sms", ...sms.json.data };
  }

  if (sms.status === 429) {
    const espera = sms.json.retry_after ?? Number(sms.headers.get("retry-after")) ?? 60;
    throw new Error(`Fallback SMS em cooldown: aguarde ${espera}s (429, não cobrado).`);
  }
  throw new Error(`Falha no fallback SMS (${sms.status}): ${sms.json.message ?? "sem detalhe"}`);
}

async function verificar(canal, token, code) {
  if (canal !== "whatsapp" && canal !== "sms") {
    throw new Error("Canal deve ser 'whatsapp' ou 'sms'.");
  }
  const caminho = canal === "whatsapp" ? "/whatsapp-otp/otp/verify" : "/sms/otp/verify";
  const chave = canal === "whatsapp" ? WA_KEY : SMS_KEY;
  if (!chave) throw new Error(`Chave não definida para o canal ${canal}.`);

  const r = await chamar(caminho, chave, { token, code });
  if (r.ok) return r.json.data;
  throw new Error(`Erro ${r.status} na validação: ${r.json.message ?? "código inválido ou expirado"}`);
}

const [acao, a, b, c] = process.argv.slice(2);
try {
  if (acao === "enviar" && a) {
    const res = await enviarComFallback(a);
    // Guarde { canal, token } no seu servidor (nunca no navegador).
    console.log(`Enviado via ${res.canal}. token=${res.token} expira=${res.expires_at} reenviar_apos=${res.resend_after}s`);
  } else if (acao === "verificar" && a && b && c) {
    const res = await verificar(a, b, c);
    console.log(`Código verificado com sucesso via ${a} em ${res.verified_at}`);
  } else {
    console.error("Uso: node node.mjs enviar <numero> | node node.mjs verificar <whatsapp|sms> <token> <codigo>");
    process.exit(1);
  }
} catch (erro) {
  console.error(erro.message);
  process.exit(1);
}
