// Restrição de crédito de CPF ou CNPJ: Serasa, Boa Vista, protestos e score — exemplo em Node.js 18+ (fetch nativo)
// Página da API: https://getbyte.co/apis/restricoes-de-credito
// Uso: GETBYTE_API_KEY=sua_chave node node.mjs

const BASE_URL = "https://gateway.getbyte.co/api/v1";
const API_KEY = process.env.GETBYTE_API_KEY;
if (!API_KEY) {
  console.error("Defina GETBYTE_API_KEY com a chave da sua conta. Crie a conta em https://getbyte.co/cadastro");
  process.exit(1);
}

// CNPJ fictício, o mesmo dos exemplos de consulta CNPJ. Não é uma empresa real.
// Para consultar um CPF, exporte DOCUMENT com um número para o qual você tenha base legal (LGPD).
const DOCUMENTO = process.env.DOCUMENT || "11222333000181";

async function consultar(corpo, tentativas = 3) {
  for (let tentativa = 1; tentativa <= tentativas; tentativa++) {
    const resposta = await fetch(`${BASE_URL}/credito/restricoes`, {
      method: "POST",
      headers: {
        Authorization: `Bearer ${API_KEY}`,
        "Content-Type": "application/json",
      },
      body: JSON.stringify(corpo),
      signal: AbortSignal.timeout(60_000),
    });
    const json = await resposta.json().catch(() => ({}));

    if (resposta.ok) return json.data;

    // 400: documento ausente ou fora do formato. Não é cobrado. Repetir não resolve.
    // A OpenAPI descreve {"error":true,"message":"…"}. Outras consultas usam
    // {"errors":{"message":"…","fields":[{"field":"…","message":"…"}]}}. Leia os dois.
    if (resposta.status === 400) {
      const campos = (json.errors?.fields ?? []).map((f) => `${f.field}: ${f.message}`).join("; ");
      throw new Error(`Dado inválido (400): ${campos || json.errors?.message || json.message}`);
    }

    // 503 `upstream_unavailable`: a fonte não respondeu agora. NÃO foi cobrado.
    // Repita a MESMA requisição depois do Retry-After — não troque o dado enviado.
    if (resposta.status === 503 && tentativa < tentativas) {
      const espera = Number(resposta.headers.get("retry-after")) || 30;
      console.error(`Fonte indisponível (503). Nova tentativa em ${espera}s…`);
      await new Promise((r) => setTimeout(r, espera * 1000));
      continue;
    }

    // 401 chave inválida ou de outro tipo · 402 sem saldo
    // 403 API restrita: sem liberação da empresa ou sem aceite do termo
    // 404 documento não encontrado (em geral não cobrado) · 429 limite
    const detalhe = json.message ?? (typeof json.error === "string" ? json.error : "sem detalhe");
    throw new Error(`Erro ${resposta.status}: ${detalhe}`);
  }
}

try {
  const dados = await consultar({ document: DOCUMENTO });
  console.log(dados === null ? "Sem resultado (veja o comentário do 404/503)." : JSON.stringify(dados, null, 2));
} catch (erro) {
  console.error(erro.message);
  process.exit(1);
}
