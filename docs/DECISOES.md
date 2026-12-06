# Decisões de arquitetura (ADR)

Registro das decisões tomadas durante a migração Spring Boot/MongoDB →
Laravel/MySQL. Cada item tem contexto, decisão, alternativas e consequências.

---

## ADR-001 — Modelo relacional com JSON para estruturas embutidas

**Contexto.** O MongoDB guardava listas embutidas:
`Pergunta.alternativas`, `Formulario.formularioPerguntas` e
`ExecucaoFormulario.respostas`.

**Decisão.** Manter essas listas como **colunas JSON** no MySQL e transformar
apenas as referências em **chaves estrangeiras** (`medico_id`, `paciente_id`,
`consulta_id`, `formulario_id`, `usuario_id`).

**Alternativas.** Normalizar tudo em tabelas (`alternativas`,
`formulario_pergunta`, `respostas`) ou híbrido.

**Consequências.**
- Estrutura fiel ao original e menos joins.
- Consultas por item interno (ex.: “todas as respostas da pergunta X”) exigem
  JSON functions; não há integridade por item.
- Exige MySQL ≥ 5.7 / MariaDB ≥ 10.2.

---

## ADR-002 — Chaves primárias `bigint` auto-incremento

**Contexto.** O Spring expunha `id` como `String` (`ObjectId`).

**Decisão.** Usar `bigint` auto-incremento (padrão Laravel/MySQL).

**Alternativas.** UUID/ULID string (preservaria o tipo string da API).

**Consequências.**
- Melhor performance/índices e simplicidade.
- **Mudança de contrato:** `id` agora é numérico na API.
- Front precisa tratar ids como número/string opaca.

---

## ADR-003 — Autenticação principal com Sanctum (Bearer)

**Contexto.** O Spring usava JWT em cookie httpOnly + cookies `userId`/
`userCargo`.

**Decisão.** Adotar **Laravel Sanctum** com Bearer token; `/login` e
`/register` retornam `token` no corpo.

**Alternativas.** Reproduzir o JWT em cookie; suportar ambos.

**Consequências.**
- Mais simples e idiomático; stateless.
- Front precisa enviar `Authorization: Bearer <token>` (ou usar o cookie do
  ADR-004).

---

## ADR-004 — Cookie httpOnly adicional (`auth_token`)

**Contexto.** O front existente autenticava por cookie no Spring.

**Decisão.** Além do Bearer, gravar o token em cookie **httpOnly**
`auth_token`. O middleware `TokenFromCookie` o converte em Bearer quando não há
`Authorization`. Logout remove o cookie.

**Alternativas.** Só Bearer (quebrava o front) ou sessão web completa.

**Consequências.**
- Compatibilidade com o front sem perder o Bearer.
- Cookie isento de criptografia (contém o token puro), `SameSite=lax`
  (o Spring usava `Strict`).
- CSRF: como é usado como Bearer, não depende de sessão/CSRF.

---

## ADR-005 — Paginação no formato `Page<T>` do Spring

**Contexto.** O front consome `content`, `pageable`, `totalElements`,
`number` etc. (base 0).

**Decisão.** Serializar o paginador Laravel no formato do Spring
(`App\Support\SpringPage`).

**Consequências.** Contrato preservado; pequeno custo de adaptação.

---

## ADR-006 — Erros: contrato do Spring, 500 mascarado, log do erro real

**Contexto.** O Spring devolvia `{message,statusCode}` e, em erros internos,
vazava a mensagem (inclusive SQL/driver).

**Decisão.**
- Erros de domínio/validação mantêm `{message,statusCode}` / `{errors}`.
- Respostas **≥ 500** são mascaradas (`An unexpected error occurred`).
- O erro real é registrado no log com exceção, método, rota e `request_id`.
- A resposta leva `X-Request-Id` para correlacionar.
- Erros esperados (4xx) não poluem o log.

**Alternativas.** Vazar tudo (como o Spring) ou mascarar tudo.

**Consequências.** Segurança/diagnóstico melhores; mensagens de 500 deixam de
ser específicas (por design).

---

## ADR-007 — CORS equivalente ao `SecurityConfig`

**Contexto.** O Spring permitia `localhost:5173/5174/3000`, credenciais e
headers específicos. O Laravel padrão usava `paths: api/*` — e as rotas não têm
prefixo `/api`.

**Decisão.** `config/cors.php` com `paths: ['*']`, origens via
`CORS_ALLOWED_ORIGINS`, `supports_credentials: true`, `max_age: 3600`.

**Consequências.** Front funciona; em produção é obrigatório definir
`CORS_ALLOWED_ORIGINS` (com credenciais não se pode usar `*`).

---

## ADR-008 — Agendamento sem workers

**Contexto.** O Spring usava `@Scheduled` (liberação a cada 60s; limpeza de
tokens de hora em hora).

**Decisão.** Usar o scheduler do Laravel acionado por **cron**
(`php artisan schedule:run`). A liberação de execuções roda **diariamente à
meia-noite** (decisão de negócio); a limpeza de tokens de hora em hora.

**Alternativas.** Fila/worker persistente (incompatível com hospedagem
compartilhada).

**Consequências.** Depende de cron na HostGator; sem processos persistentes.

---

## ADR-009 — Sem Redis, filas ou containers em produção

**Contexto.** Hospedagem compartilhada (HostGator).

**Decisão.** `CACHE_STORE=file`, `SESSION_DRIVER=file`, `QUEUE_CONNECTION=sync`.
Podman/Docker apenas para desenvolvimento local.

**Consequências.** Compatível com o plano; sem paralelismo assíncrono.

---

## ADR-010 — Validação: limites e mensagens

**Contexto.** O DTO do Spring usava limites (`nome` 75, `email` 200) e
mensagens em inglês.

**Decisão (posterior à migração inicial).** Ampliar para `nome` 100 e
`email` 254 (RFC) e usar mensagens em PT-BR nos conflitos de paciente.

**Consequências.** Melhor usabilidade, mas **muda contrato** em relação ao
Spring (front que compare texto pode quebrar). Revisar se necessário.

---

## ADR-011 — Unicidade de paciente por CPF **ou** e-mail

**Contexto.** O Spring validava apenas CPF.

**Decisão.** Rejeitar paciente com CPF **ou** e-mail já existente (mensagens
`CPF já cadastrado` / `E-mail já cadastrado`), ignorando e-mail nulo.

**Consequências.**
- Regra nova em relação ao Spring.
- Hoje garantida **só na aplicação**; não há índice único em
  `pacientes.email` (possível corrida). Criar índice exige migration/aprovação.

---

## ADR-012 — Seeders

**Contexto.** O Spring tinha seeders de usuários/pacientes e um usuário admin
inicial.

**Decisão.**
- `DatabaseSeeder`: admin inicial idempotente (`firstOrCreate`).
- `app:seed-users` / `app:seed-patients`: dados fake para desenvolvimento.
- `AnamneseGinecologicaSeeder`: formulário ginecológico idempotente, exige
  médico ativo de GINECOLOGIA.

**Consequências.** Nunca rodar seeders de desenvolvimento em produção sem
intenção; trocar a senha do admin.
