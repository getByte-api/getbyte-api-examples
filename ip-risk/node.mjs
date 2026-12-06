// IP risco e anonimato (VPN, proxy, Tor) — exemplo em Node.js 18+ (fetch nativo)
// Página da API: https://getbyte.co/apis/ip-risk
// Uso: GETBYTE_API_KEY=sua_chave node node.mjs

const BASE_URL = "https://gateway.getbyte.co/api/v1";
const API_KEY = process.env.GETBYTE_API_KEY;
if (!API_KEY) {
  console.error("Defina GETBYTE_API_KEY com a chave da sua conta. Crie a conta em https://getbyte.co/cadastro");
  process.exit(1);
}

async function consultar(corpo, tentativas = 1) {
  for (let tentativa = 1; tentativa <= tentativas; tentativa++) {
    const resposta = await fetch(`${BASE_URL}/ip/risk`, {
      method: "POST",
      headers: {
        Authorization: `Bearer ${API_KEY}`,
        "Content-Type": "application/json",
      },
      body: JSON.stringify(corpo),
      signal: AbortSignal.timeout(30_000),
    });
    const json = await resposta.json().catch(() => ({}));

    if (resposta.ok) return json.data;

    // 400: erro de validação. O problema é o dado enviado — repetir não resolve.
    // O corpo é {"errors": {"message": "…", "fields": [{"field": "…", "message": "…"}]}}.
    if (resposta.status === 400) {
      const campos = (json.errors?.fields ?? []).map((f) => `${f.field}: ${f.message}`).join("; ");
      throw new Error(`Dado inválido (400): ${campos || json.errors?.message || json.message}`);
    }

    // 503: nesta API o 503 significa que não há sinais para este IP ("não sei", que é diferente de "limpo"). Não é cobrado; repetir na hora não ajuda.
    if (resposta.status === 503) return null;

    // 401 chave inválida ou de outro tipo · 402 sem saldo · 403 serviço não liberado · 429 limite
    const detalhe = json.message ?? (typeof json.error === "string" ? json.error : "sem detalhe");
    throw new Error(`Erro ${resposta.status}: ${detalhe}`);
  }
}

try {
  const dados = await consultar({ ip: "8.8.8.8" });
  console.log(dados === null ? "Sem resultado (veja o comentário do 404/503)." : JSON.stringify(dados, null, 2));
} catch (erro) {
  console.error(erro.message);
  process.exit(1);
}
