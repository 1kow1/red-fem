# Contrato da API — Spring Boot → Laravel

Todos os **39 endpoints** do Spring Boot foram migrados com os mesmos caminhos
(sem prefixo `/api`) e os mesmos códigos de status. Formato de erro preservado.

## Formato de erro

| Situação | Corpo |
|---|---|
| Exceções de domínio | `{ "message": string, "statusCode": int }` |
| Validação (Bean Validation) | `{ "errors": { "campo": "mensagem" } }` (HTTP 400) |
| Erro interno (HTTP 500) | `{ "message": "An unexpected error occurred", "statusCode": 500 }` + cabeçalho `X-Request-Id` |

> **Erros internos são mascarados, mas registrados.** A resposta 500 nunca expõe
> SQL, driver, host, credenciais, caminho de arquivo ou stack trace. O erro real
> é gravado no log do servidor com a mensagem completa, método, rota e o
> `request_id` que também vai no cabeçalho `X-Request-Id` da resposta — use-o
> para localizar o registro:
>
> ```bash
> grep "<X-Request-Id>" storage/logs/laravel.log
> ```
>
> Erros esperados de negócio (validação, autenticação, 404/409 de domínio) **não**
> são registrados, para não poluir o log.

## Endpoints

Legenda de autenticação: **público** (como `permitAll` no Spring) ou **Bearer**
(Sanctum; o Spring usava JWT em cookie).

### Auth (`/login`)

| Método | Caminho | Auth | Sucesso | Observações |
|---|---|---|---|---|
| POST | `/login` | público | 200 | Retorna `AuthResponse` + `token`. E-mail inexistente/inativo → 409; senha errada → 400. |
| POST | `/login/logout` | Bearer | 200 | Revoga o token atual. |
| GET | `/login/me` | Bearer | 200 | `UsuarioDTO`. |
| PUT | `/login/me` | Bearer | 200 | Atualiza nome/e-mail/telefone. |
| PATCH | `/login/me/change-password` | Bearer | 200 | Verifica senha atual (400 se errada). |
| POST | `/register` | público | 201 | **Adição** (não existe no Spring). |

### Usuários (`/users`)

| Método | Caminho | Auth | Sucesso | Observações |
|---|---|---|---|---|
| POST | `/users` | Bearer | 201 | `{ "url": ... }`; cria usuário com senha aleatória e envia e-mail. |
| PUT | `/users/{id}` | Bearer | 200 | Preserva `ativo` e a senha. |
| PATCH | `/users` | Bearer | 200 | Alterna `ativo` (ignora `especialidade`). |
| GET | `/users/{id}` | Bearer | 200 | |
| GET | `/users/buscar` | Bearer | 200 | `Page<UsuarioDTO>` (0-based). |
| PATCH | `/users/{id}/change-password` | Bearer | 200 | Senha mínima 6. |
| POST | `/users/forgot-password` | público | 200 | |
| POST | `/users/reset-password` | público | 200 | Token inválido/expirado → 401. |
| GET | `/users/validate-token` | público | 200 | |
| GET | `/users/check` | Bearer | 200 | No-op (como no original). |

### Pacientes (`/pacientes`) — todos públicos

| Método | Caminho | Sucesso | Observações |
|---|---|---|---|
| POST | `/pacientes` | 201 (sem corpo) | CPF duplicado → 400. |
| PUT | `/pacientes/{id}` | 200 | Preserva `ativo`; propaga nome às consultas. |
| PATCH | `/pacientes` | 200 | Alterna `ativo`. |
| GET | `/pacientes/{id}` | 200 | Inclui `consultas`. |
| GET | `/pacientes/listar` | 200 | `Page` (ordem `nome ASC`). |
| GET | `/pacientes/buscar` | 200 | Filtros + `Page`. |

### Consultas (`/consultas`) — todos públicos

| Método | Caminho | Sucesso | Observações |
|---|---|---|---|
| POST | `/consultas` | 201 (sem corpo) | Status inicial `PENDENTE`. |
| PUT | `/consultas/{id}` | 200 | Preserva `status`. |
| PATCH | `/consultas/{id}` | 204 | Cancela. |
| GET | `/consultas/{id}` | 200 | |
| GET | `/consultas/listar` | 200 | `Page` (ordem `dataHora ASC`). |
| GET | `/consultas/buscar` | 200 | Filtros + `Page`. |

### Formulários (`/form`)

| Método | Caminho | Auth | Sucesso | Observações |
|---|---|---|---|---|
| POST | `/form` | Bearer | 201 (sem corpo) | Versionamento; bloqueios 401/403/400. |
| GET | `/form/{id}` | público | 200 | 404 se inexistente. |
| GET | `/form` | público | 200 | `Page` (versão DESC); vazio → corpo vazio. |
| GET | `/form/buscar` | público | 200 | Filtros + `Page`. |
| PATCH | `/form/{id}/liberado-para-uso` | Bearer | 200 | `?liberadoParaUso=`. |
| PATCH | `/form/{id}/toggle` | público | 200 | Apenas desativa. |

### Execuções (`/exec`)

| Método | Caminho | Auth | Sucesso | Observações |
|---|---|---|---|---|
| GET | `/exec` | público | 200 | `especialidade` obrigatória; `isLiberado` default `false`. |
| POST | `/exec` | Bearer | 201 (sem corpo) | Consulta `CANCELADA` → 400. |
| GET | `/exec/{id}` | público | 200 | |
| PUT | `/exec/{id}` | Bearer | 200 | Liberada não aceita alteração → 404. |
| PATCH | `/exec/{id}` | Bearer | 200 | Liberar; ACADEMICO → 403. |
| DELETE | `/exec/{id}` | Bearer | 201 (sem corpo) | RECEPCIONISTA → 403. |

## CORS

Replicado do `SecurityConfig` do Spring em `config/cors.php`:

- `paths`: `['*']` — as rotas **não** usam prefixo `/api`, então o padrão do
  framework (`api/*`) não se aplicaria.
- Origens: `CORS_ALLOWED_ORIGINS` (padrão
  `http://localhost:5173,http://localhost:5174,http://localhost:3000`).
- Métodos: `GET, POST, PUT, PATCH, DELETE, OPTIONS`.
- Cabeçalhos permitidos: `Authorization, Content-Type, Accept,
  X-Requested-With, Cookie`.
- Cabeçalhos expostos: `Set-Cookie, Authorization`.
- `supports_credentials: true`, `max_age: 3600`.

> Como `supports_credentials = true`, o navegador rejeita `allowed_origins = *`.
> Em produção, defina `CORS_ALLOWED_ORIGINS` com a origem real do front.

## Adaptações em relação ao Spring

1. **Autenticação**: Laravel Sanctum (Bearer) em vez de JWT em cookie httpOnly.
   Endpoints que dependiam do principal agora exigem `auth:sanctum` e devolvem o
   token no corpo (`/login`, `/register`).
2. **Identificadores**: `bigint` auto-incremento (o Spring usava `ObjectId`
   string). Os IDs na API são numéricos.
3. **Paginação**: formato `Page<T>` do Spring (`content`, `pageable`,
   `totalElements`, `number` 0-based, etc.).
4. **Filtros de lista**: parâmetros repetidos (`?nomes=A&nomes=B`) são
   reconstruídos a partir da query string bruta.
5. **Enums**: armazenados como string; `Cargo` corrigido para
   `ADMINISTRADOR, RECEPCIONISTA, MEDICO, RESIDENTE, ACADEMICO`.
6. **URL de reset** configurável por `FRONTEND_RESET_URL` (padrão mantém o valor
   original `http://localhost:5173/resetarSenha`).

## Desvios documentados (comportamento)

| Item | Spring | Migração |
|---|---|---|
| `PUT /users/{id}` | `save` do Mongo apagava a senha | Senha preservada |
| `ExecucaoFormulario.dataHora` | `toDTO()` sobrescrevia com `now()` | Valor persistido |
| `GET /form/{id}` inexistente | `RuntimeException` → 500 | 404 "Formulário não encontrado" |
| `GET /form` vazio | corpo nulo (200) | corpo vazio (200) — preservado |
| `TarefaService` | a cada 60s | diariamente à meia-noite (decisão de negócio) |
| Erro interno (500) | `"An unexpected error occurred: <detalhe>"` | `"An unexpected error occurred"` (mascarado) |
| `PacienteSeederService` | CPF fixo para todos | CPF único (constraint do MySQL) |
| Campos inventados na migração parcial | — | removidos: `formulario.hash`, `pergunta.ativo` |
