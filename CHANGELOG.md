# [1.2.0](https://github.com/1kow1/red-fem/compare/v1.1.0...v1.2.0) (2026-12-06)


### Bug Fixes

* configura CORS equivalente ao SecurityConfig do Spring ([5d88f0e](https://github.com/1kow1/red-fem/commit/5d88f0e6cd0a2a879feecd2cf84e1f740522f35d))
* mascara erros internos (nao vazar SQL/driver) na resposta 500 ([66c4c53](https://github.com/1kow1/red-fem/commit/66c4c530d3abe5b522947d45bc6d0098958f5aae))
* nao transforma erros 4xx em 500 (mascaramento so para 5xx) ([cffb5fb](https://github.com/1kow1/red-fem/commit/cffb5fbd242d4af7b29addab6efe0191160dfc33))
* registra o erro real no log e correlaciona com X-Request-Id ([2165927](https://github.com/1kow1/red-fem/commit/21659278272938ea4bb12062d935e2f75a9b686b))


### Features

* autenticacao por cookie, seeder de anamnese e ajustes ([dbd4924](https://github.com/1kow1/red-fem/commit/dbd49240430d4cce5e63bb27a06f9fe7362d12e3))
* autenticacao Sanctum e modulo de usuarios (fase 2+3) ([dd89c00](https://github.com/1kow1/red-fem/commit/dd89c00ce855a2a9f560a369a4267259b19191e7))
* migra fundação e schema do Spring Boot/MongoDB para Laravel/MySQL ([b641be9](https://github.com/1kow1/red-fem/commit/b641be9fccfd64c497eee3208f301254fed6cb5d))
* modulo de consultas (fase 5) ([6f0b469](https://github.com/1kow1/red-fem/commit/6f0b4692e26e1211b930ca27448ff9d0852c6514))
* modulo de execucao de formulario (fase 7) ([6b9766d](https://github.com/1kow1/red-fem/commit/6b9766df6fadf3cbf18ee9ea8ef040857c2b220a))
* modulo de formularios (fase 6) ([5debb0d](https://github.com/1kow1/red-fem/commit/5debb0dd0070dfddbe9e61c23ff0fde1bee7e4d8))
* modulo de pacientes (fase 4) ([9d275d2](https://github.com/1kow1/red-fem/commit/9d275d279637f6d6862e26f2a944cd22073d8e89))
* tarefas agendadas e integracoes finais (fase 8) ([71b608c](https://github.com/1kow1/red-fem/commit/71b608ca928128a1dd9fcc6df488ed0b12aeb1be))

# [1.1.0](https://github.com/1kow1/red-fem/compare/v1.0.0...v1.1.0) (2026-05-04)


### Features

* Form logic has been implemented ([9849b58](https://github.com/1kow1/red-fem/commit/9849b58e82c944f1df471822f432a020ff21f12e))

# 1.0.0 (2026-04-22)


### Features

* By now,logic to forms is okay.More improves will be added in future ([e62d4d8](https://github.com/1kow1/red-fem/commit/e62d4d830f47d78cd27d8274deeeccff21e1054a))
