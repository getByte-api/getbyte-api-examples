// WhatsApp OTP (código de verificação pelo canal oficial do WhatsApp) — exemplo em Node.js 18+ (fetch nativo)
// Página da API: https://getbyte.co/apis/whatsapp-otp
//
// Uso:
//   GETBYTE_API_KEY=sua_chave node node.mjs enviar 5511999999999
//   GETBYTE_API_KEY=sua_chave node node.mjs verificar <token> <codigo>
//
// Erros que este exemplo trata:
//   422 validação (número, token ou código inválido). Nos serviços de OTP o erro de validação é 422
//       com {"error":true,"message":"…"} — diferente das consultas (placa, CPF), que usam 400 com errors.fields.
//   429 reenvio antes da espera mínima: traz retry_after no corpo e o header Retry-After. Não é cobrado.
//   503 indisponível agora: NÃO foi cobrado. Espere o Retry-After e repita com o MESMO número.
//       Se a nova tentativa voltar 429, espere o retry_after dela (a janela de reenvio pode já ter aberto).

const BASE_URL = "https://gateway.getbyte.co/api/v1";
const API_KEY = process.env.GETBYTE_API_KEY;
if (!API_KEY) {
  console.error("Defina GETBYTE_API_KEY com a chave da sua conta. Crie a conta em https://getbyte.co/cadastro");
  process.exit(1);
}

async function chamar(caminho, corpo) {
  const resposta = await fetch(`${BASE_URL}${caminho}`, {
    method: "POST",
    headers: { Authorization: `Bearer ${API_KEY}`, "Content-Type": "application/json" },
    body: JSON.stringify(corpo),
    signal: AbortSignal.timeout(30_000),
  });
  const json = await resposta.json().catch(() => ({}));
  if (resposta.ok) return json.data;

  if (resposta.status === 429) {
    const espera = json.retry_after ?? Number(resposta.headers.get("retry-after"));
    throw new Error(`Aguarde ${espera}s para reenviar (429, não cobrado).`);
  }
  if (resposta.status === 503) {
    const espera = Number(resposta.headers.get("retry-after")) || 30;
    throw new Error(`Indisponível agora (503, não cobrado). Repita com o MESMO número em ${espera}s.`);
  }
  // 422 validação · 401 chave inválida ou de outro tipo · 404 token não encontrado · 402 sem saldo
  const detalhe = json.message ?? (typeof json.error === "string" ? json.error : "sem detalhe");
  throw new Error(`Erro ${resposta.status}: ${detalhe}`);
}

const [acao, a, b] = process.argv.slice(2);
try {
  if (acao === "enviar" && a) {
    // Número internacional, só dígitos: 55 + DDD + número.
    const dados = await chamar("/whatsapp-otp/otp/send", { number: a });
    // Guarde o token no SEU servidor (nunca no navegador): ele é a chave do /verify.
    console.log(`Enviado. token=${dados.token} expira=${dados.expires_at} reenviar_apos=${dados.resend_after}s`);
  } else if (acao === "verificar" && a && b) {
    const dados = await chamar("/whatsapp-otp/otp/verify", { token: a, code: b });
    console.log(`Código verificado em ${dados.verified_at}`);
  } else {
    console.error("Uso: node node.mjs enviar <numero> | node node.mjs verificar <token> <codigo>");
    process.exit(1);
  }
} catch (erro) {
  console.error(erro.message);
  process.exit(1);
}
