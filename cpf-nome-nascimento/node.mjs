// Situação cadastral do CPF (nome e nascimento) — exemplo em Node.js 18+ (fetch nativo)
// Página da API: https://getbyte.co/apis/cpf-por-nome-e-nascimento
// Uso: GETBYTE_API_KEY=sua_chave node node.mjs
//      NOME_MAE="Beltrana Exemplo de Tal" GETBYTE_API_KEY=sua_chave node node.mjs

const BASE_URL = "https://gateway.getbyte.co/api/v1";
const API_KEY = process.env.GETBYTE_API_KEY;
if (!API_KEY) {
  console.error("Defina GETBYTE_API_KEY com a chave da sua conta. Crie a conta em https://getbyte.co/cadastro");
  process.exit(1);
}

async function consultar(corpo, tentativas = 3) {
  for (let tentativa = 1; tentativa <= tentativas; tentativa++) {
    const resposta = await fetch(`${BASE_URL}/cpf/nome-nascimento`, {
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

    // 403: empresa sem liberação ou sem aceite do termo de finalidade. Não é cobrado.
    if (resposta.status === 403) {
      throw new Error(
        "Sem liberação (403): esta API exige liberação da empresa e aceite do termo de finalidade. " +
          (json.message ?? "Peça o acesso no painel ou em hey@getbyte.co."),
      );
    }

    // 404 `not_found`: nenhuma pessoa com aquele nome e data. Não é cobrado.
    if (resposta.status === 404) return null;

    // 503 `upstream_unavailable`: a fonte não respondeu agora. NÃO foi cobrado.
    // Repita a MESMA requisição depois do Retry-After — não troque o dado enviado.
    if (resposta.status === 503 && tentativa < tentativas) {
      const espera = Number(resposta.headers.get("retry-after")) || 30;
      console.error(`Fonte indisponível (503). Nova tentativa em ${espera}s…`);
      await new Promise((r) => setTimeout(r, espera * 1000));
      continue;
    }

    // 401 chave inválida ou de outro tipo · 402 sem saldo · 429 limite
    const detalhe = json.message ?? (typeof json.error === "string" ? json.error : "sem detalhe");
    throw new Error(`Erro ${resposta.status}: ${detalhe}`);
  }
}

try {
  const corpo = {
    nome: "Fulano Exemplo de Tal",
    data_nascimento: "1980-03-05",
  };
  if (process.env.NOME_MAE) corpo.nome_mae = process.env.NOME_MAE;

  const dados = await consultar(corpo);
  if (dados === null) {
    console.log("Sem resultado (veja o comentário do 404/503).");
  } else {
    if ((dados.total ?? dados.pessoas?.length ?? 0) > 1) {
      console.error(
        `Homônimos: total=${dados.total}. Não escolha o primeiro CPF no automático; ` +
          "reenvie com nome_mae ou confira a lista.",
      );
    }
    console.log(JSON.stringify(dados, null, 2));
  }
} catch (erro) {
  console.error(erro.message);
  process.exit(1);
}
