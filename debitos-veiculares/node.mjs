// Débitos veiculares (IPVA, multas e licenciamento) — exemplo em Node.js 18+ (fetch nativo)
// Página da API: https://getbyte.co/apis/consulta-debitos
// Uso: GETBYTE_API_KEY=sua_chave node node.mjs

const BASE_URL = "https://gateway.getbyte.co/api/v1";
const API_KEY = process.env.GETBYTE_API_KEY;
if (!API_KEY) {
  console.error("Defina GETBYTE_API_KEY com a chave da sua conta. Crie a conta em https://getbyte.co/cadastro");
  process.exit(1);
}

function esperaMs(resposta, dados, padraoSegundos) {
  const doCorpo = Number(dados?.retry_after);
  if (Number.isFinite(doCorpo) && doCorpo > 0) return doCorpo * 1000;
  const doHeader = Number(resposta.headers.get("retry-after"));
  if (Number.isFinite(doHeader) && doHeader > 0) return doHeader * 1000;
  return padraoSegundos * 1000;
}

async function post(caminho, corpo) {
  const resposta = await fetch(`${BASE_URL}${caminho}`, {
    method: "POST",
    headers: {
      Authorization: `Bearer ${API_KEY}`,
      "Content-Type": "application/json",
    },
    body: JSON.stringify(corpo),
    signal: AbortSignal.timeout(60_000),
  });
  const json = await resposta.json().catch(() => ({}));
  return { resposta, json };
}

function erroHttp(resposta, json) {
  // 400: erro de validação. O problema é o dado enviado — repetir não resolve.
  // O corpo é {"errors": {"message": "…", "fields": [{"field": "…", "message": "…"}]}}.
  if (resposta.status === 400) {
    const campos = (json.errors?.fields ?? []).map((f) => `${f.field}: ${f.message}`).join("; ");
    throw new Error(`Dado inválido (400): ${campos || json.errors?.message || json.message}`);
  }
  // 401 chave inválida ou de outro tipo · 402 sem saldo · 403 serviço não liberado · 429 limite
  const detalhe = json.message ?? (typeof json.error === "string" ? json.error : "sem detalhe");
  throw new Error(`Erro ${resposta.status}: ${detalhe}`);
}

async function consultarDebitos(plate, tentativasEnvio = 3, maxPolls = 30) {
  let envio;
  for (let tentativa = 1; tentativa <= tentativasEnvio; tentativa++) {
    envio = await post("/vehicles/debts", { plate });

    // 429: já há consultas demais em andamento nesta conta (padrão 5).
    if (envio.resposta.status === 429 && tentativa < tentativasEnvio) {
      const espera = esperaMs(envio.resposta, envio.json.data ?? envio.json, 20);
      console.error(`Limite de consultas em andamento (429). Nova tentativa em ${espera / 1000}s…`);
      await new Promise((r) => setTimeout(r, espera));
      continue;
    }

    // 503 `upstream_unavailable`: o órgão não respondeu agora. NÃO foi cobrado.
    // Repita a MESMA requisição depois do Retry-After — não troque a placa.
    if (envio.resposta.status === 503 && tentativa < tentativasEnvio) {
      const espera = esperaMs(envio.resposta, envio.json.data ?? envio.json, 30);
      console.error(`Fonte indisponível (503). Nova tentativa em ${espera / 1000}s…`);
      await new Promise((r) => setTimeout(r, espera));
      continue;
    }
    break;
  }

  const { resposta, json } = envio;
  const dados = json.data ?? {};

  // 200: cache da última hora — o resultado já veio no envio.
  if (resposta.status === 200 && dados.status !== "processing") {
    if (dados.status && dados.status !== "done") {
      throw new Error(`Consulta terminou com status ${dados.status} (failed e expired não são cobrados).`);
    }
    return dados;
  }

  // 202: processing + job_id. O resultado sai em /vehicles/debts/status.
  if (resposta.status !== 202 && !(resposta.status === 200 && dados.status === "processing")) {
    erroHttp(resposta, json);
  }

  const jobId = dados.job_id;
  if (!jobId) throw new Error("Resposta sem job_id; não há o que consultar no /status.");

  let atual = dados;
  let ultima = resposta;
  let polls = 0;
  while (atual.status === "processing") {
    polls += 1;
    if (polls > maxPolls) {
      throw new Error(`A consulta ainda estava em processing depois de ${maxPolls} tentativas.`);
    }
    const espera = esperaMs(ultima, atual, 20);
    console.error(`Ainda processando. Nova consulta de status em ${espera / 1000}s…`);
    await new Promise((r) => setTimeout(r, espera));

    const status = await post("/vehicles/debts/status", { job_id: jobId });
    ultima = status.resposta;
    if (status.resposta.status === 503) {
      atual = { ...atual, status: "processing", retry_after: Number(status.resposta.headers.get("retry-after")) || 30 };
      continue;
    }
    if (status.resposta.status !== 200 && status.resposta.status !== 202) {
      erroHttp(status.resposta, status.json);
    }
    atual = status.json.data ?? {};
  }

  // done é cobrado (inclusive com total 0); failed e expired não são.
  if (atual.status !== "done") {
    throw new Error(`Consulta terminou com status ${atual.status ?? "desconhecido"} (failed e expired não são cobrados).`);
  }
  return atual;
}

try {
  const dados = await consultarDebitos("ABC1D23");
  console.log(JSON.stringify(dados, null, 2));
} catch (erro) {
  console.error(erro.message);
  process.exit(1);
}
