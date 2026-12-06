// Consulta CPF básico — exemplo em Node.js 18+ (fetch nativo)
// Página da API: https://getbyte.co/apis/consulta-cpf
// Uso: GETBYTE_API_KEY=sua_chave CPF=<cpf_do_titular> node node.mjs

const BASE_URL = "https://gateway.getbyte.co/api/v1";
const API_KEY = process.env.GETBYTE_API_KEY;
if (!API_KEY) {
  console.error("Defina GETBYTE_API_KEY com a chave da sua conta. Crie a conta em https://getbyte.co/cadastro");
  process.exit(1);
}

// CPF de exemplo: informe um CPF pelo qual você tenha base legal para consultar.
const CPF = process.env.CPF;
if (!CPF) {
  console.error("Defina a variável de ambiente CPF (ex.: CPF=<cpf_do_titular>).");
  process.exit(1);
}

async function consultar(corpo, tentativas = 3) {
  for (let tentativa = 1; tentativa <= tentativas; tentativa++) {
    const resposta = await fetch(`${BASE_URL}/cpf/basico`, {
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

    // 400: erro de validação. O problema é o dado enviado — repetir não resolve.
    // O corpo é {"errors": {"message": "…", "fields": [{"field": "…", "message": "…"}]}}.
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

    // 401 chave inválida ou de outro tipo · 402 sem saldo · 403 serviço não liberado · 429 limite
    const detalhe = json.message ?? (typeof json.error === "string" ? json.error : "sem detalhe");
    throw new Error(`Erro ${resposta.status}: ${detalhe}`);
  }
}

try {
  const dados = await consultar({ cpf: CPF });
  console.log(dados === null ? "Sem resultado (veja o comentário do 404/503)." : JSON.stringify(dados, null, 2));
} catch (erro) {
  console.error(erro.message);
  process.exit(1);
}
