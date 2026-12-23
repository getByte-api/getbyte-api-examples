// Conselhos de classe por CPF — exemplo em Node.js 18+ (fetch nativo)
// Página da API: https://getbyte.co/apis/conselhos-por-cpf
// Uso: GETBYTE_API_KEY=sua_chave CPF=<cpf_do_titular> node node.mjs

import path from "node:path";
import { fileURLToPath } from "node:url";

const BASE_URL = "https://gateway.getbyte.co/api/v1";
const API_KEY = process.env.GETBYTE_API_KEY;

// CPF de exemplo: informe um CPF pelo qual você tenha base legal para consultar.
const CPF = process.env.CPF;

export function cpfValido(cpf) {
  const digitos = String(cpf).replace(/\D/g, "");
  if (digitos.length !== 11 || /^(\d)\1{10}$/.test(digitos)) return false;

  const dv = (base) => {
    let soma = 0;
    let peso = base.length + 1;
    for (const digito of base) {
      soma += Number(digito) * peso;
      peso -= 1;
    }
    const resto = soma % 11;
    return resto < 2 ? "0" : String(11 - resto);
  };

  return dv(digitos.slice(0, 9)) === digitos[9] && dv(digitos.slice(0, 10)) === digitos[10];
}

async function consultar(corpo, tentativas = 3) {
  for (let tentativa = 1; tentativa <= tentativas; tentativa++) {
    const resposta = await fetch(`${BASE_URL}/cpf/conselhos`, {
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

const ehPrincipal =
  Boolean(process.argv[1]) && path.resolve(process.argv[1]) === fileURLToPath(import.meta.url);

if (ehPrincipal) {
  if (!API_KEY) {
    console.error("Defina GETBYTE_API_KEY com a chave da sua conta. Crie a conta em https://getbyte.co/cadastro");
    process.exit(1);
  }
  if (!CPF) {
    console.error("Defina a variável de ambiente CPF (ex.: CPF=<cpf_do_titular>).");
    process.exit(1);
  }
  if (!cpfValido(CPF)) {
    console.error(
      "CPF inválido: dígito verificador errado ou todos os dígitos iguais. " +
        "Corrija o número (11 dígitos, sem sequência repetida) antes de consultar. " +
        "A API não foi chamada.",
    );
    process.exit(1);
  }

  try {
    const dados = await consultar({ cpf: CPF });
    console.log(dados === null ? "Sem resultado (veja o comentário do 404/503)." : JSON.stringify(dados, null, 2));
  } catch (erro) {
    console.error(erro.message);
    process.exit(1);
  }
}
