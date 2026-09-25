# Migração de Arquitetura

## Objetivo

Este projeto tem como objetivo migrar gradualmente uma aplicação desenvolvida em **Java com Spring Boot** para uma arquitetura em **PHP com Laravel**.

A migração deve **preservar as regras de negócio, comportamentos e contratos funcionais existentes**.

O objetivo principal não é reescrever ou redesenhar o sistema, mas realizar uma migração controlada de tecnologia e arquitetura.

Alterações estruturais, refatorações ou melhorias arquiteturais são permitidas, mas **não devem ser realizadas automaticamente**. Sempre que uma melhoria modificar significativamente a estrutura existente, o comportamento do sistema ou a estratégia arquitetural, ela deve ser apresentada e discutida antes da implementação.

---

# Princípios da migração

## 1. Preservação das regras de negócio

As regras de negócio existentes devem ser consideradas a **fonte de verdade** durante a migração.

Não altere uma regra de negócio apenas porque existe uma implementação considerada mais idiomática ou adequada no Laravel.

Diferenças entre:

* Java/Spring Boot e PHP/Laravel;
* MongoDB e MySQL;
* arquitetura atual e arquitetura proposta;

não devem ser interpretadas automaticamente como justificativa para modificar o comportamento da aplicação.

Quando houver necessidade de adaptar uma regra devido a uma diferença tecnológica, explique:

1. qual é a diferença;
2. por que a adaptação é necessária;
3. qual será o impacto;
4. qual comportamento será preservado.

**A implementação deve respeitar as regras funcionais existentes, mesmo quando a implementação técnica mudar.**

---

# 2. Migração incremental

A migração deve ser realizada **passo a passo**.

Não altere múltiplos módulos arbitrariamente em uma única etapa.

Antes de modificar qualquer componente, analise suas dependências e determine uma sequência lógica de migração.

A ordem deve considerar, quando aplicável:

1. modelos e estruturas de dados;
2. persistência;
3. serviços;
4. regras de negócio;
5. integrações;
6. APIs/controllers;
7. autenticação e autorização;
8. componentes dependentes.

A sequência exata deve ser determinada a partir da arquitetura existente, e não assumida previamente.

Cada etapa deve deixar o sistema em um estado compreensível e verificável.

**Não realizar uma migração "big bang".**

---

# 3. Migração do banco de dados

A aplicação atualmente utiliza **MongoDB** como banco de dados NoSQL.

A arquitetura de destino utilizará **MySQL**, que é um banco de dados relacional.

Portanto, esta migração não deve ser tratada simplesmente como uma substituição da tecnologia de persistência.

A migração deve considerar explicitamente as diferenças entre os modelos de dados.

Analise, quando aplicável:

* documentos versus tabelas;
* relacionamentos;
* identificadores;
* referências entre entidades;
* tipos de dados;
* campos opcionais;
* estruturas aninhadas;
* arrays;
* índices;
* constraints;
* normalização;
* integridade referencial;
* consultas existentes;
* paginação;
* ordenação;
* filtros;
* agregações;
* transações.

Não faça uma conversão mecânica de documentos MongoDB para tabelas MySQL sem analisar as implicações do modelo relacional.

## Melhorias no modelo de dados

Melhorias na modelagem são permitidas, mas devem ser **explicitamente justificadas**.

Por exemplo, se determinada estrutura existente no MongoDB puder ser representada de forma mais adequada por relacionamentos entre tabelas no MySQL, apresente a proposta antes de implementá-la.

**Não altere significativamente o modelo de dados sem minha aprovação.**

---

# 4. Compatibilidade com a hospedagem

A aplicação de destino deverá ser desenvolvida considerando **desde o início as limitações e características do ambiente de hospedagem compartilhada utilizado em produção, atualmente HostGator**.

A solução não deve depender de recursos que não estejam disponíveis ou que não sejam adequados ao plano de hospedagem utilizado.

Sempre considere a infraestrutura de hospedagem ao tomar decisões arquiteturais.

## Restrições de infraestrutura

Evite introduzir, sem necessidade e sem minha aprovação, dependências de:

* Docker;
* Kubernetes;
* servidores dedicados;
* processos persistentes;
* workers que precisem permanecer continuamente ativos;
* serviços externos obrigatórios;
* Redis ou outros serviços não disponíveis no ambiente;
* RabbitMQ/Kafka;
* bancos de dados diferentes do MySQL disponível;
* configurações de servidor que não possam ser realizadas na hospedagem;
* acesso root;
* systemd;
* processos daemon;
* infraestrutura própria de filas;
* serviços que exijam configuração de servidor fora do controle da aplicação.

Quando uma solução depender de algum desses recursos, **informe explicitamente essa dependência antes de implementá-la**.

---

# 5. Laravel e ambiente de hospedagem

A implementação Laravel deve considerar um ambiente de hospedagem compartilhada.

Portanto, priorize soluções compatíveis com:

* PHP disponibilizado pela hospedagem;
* MySQL disponibilizado pela hospedagem;
* Apache ou servidor web disponível;
* configuração por `.htaccess`, quando aplicável;
* Composer;
* estrutura convencional de aplicações Laravel;
* execução de comandos Artisan quando disponível;
* cron jobs quando disponibilizados pela hospedagem;
* limites de memória e tempo de execução;
* permissões de arquivos;
* estrutura de diretórios permitida pela hospedagem.

Não assumir que será possível configurar livremente o servidor.

Quando houver necessidade de alguma configuração específica do ambiente, ela deve ser identificada e explicada.

---

# 6. Evitar arquitetura incompatível com a hospedagem

A arquitetura deve ser compatível com o ambiente de produção real.

Não introduza uma arquitetura tecnicamente sofisticada apenas porque ela seria adequada em um ambiente de infraestrutura mais robusto.

Por exemplo, antes de propor:

* filas assíncronas;
* workers persistentes;
* cache distribuído;
* WebSockets;
* processamento em background;
* microserviços;
* containers;
* serviços auxiliares;

verifique se a solução é compatível com a infraestrutura disponível.

Quando houver uma alternativa mais simples e compatível com a hospedagem, apresente-a.

**A infraestrutura disponível é uma restrição arquitetural do projeto.**

---

# 7. Regras da hospedagem

Além das regras de negócio, devem ser respeitadas as **regras, limitações e requisitos técnicos da hospedagem HostGator**.

Não assumir que uma funcionalidade disponível em um servidor Linux administrado livremente também estará disponível na hospedagem.

Caso uma implementação dependa de:

* versão específica do PHP;
* extensão PHP;
* configuração do Apache;
* permissão de diretório;
* variável de ambiente;
* cron;
* Composer;
* acesso SSH;
* configuração de banco;
* limite de execução;
* configuração de memória;

essa dependência deve ser identificada.

Se uma decisão arquitetural depender de uma característica da HostGator que ainda não foi confirmada, **não invente a disponibilidade do recurso**. Informe a dependência e solicite confirmação quando necessário.

---

# 8. Controle de alterações

Antes de executar uma alteração relevante, informe:

* **O que será alterado**
* **Por que será alterado**
* **Qual componente será afetado**
* **Quais dependências existem**
* **Qual é o impacto esperado**
* **Se a alteração preserva ou modifica algum comportamento existente**
* **Se existe impacto na hospedagem**
* **Se a alteração introduz uma nova dependência de infraestrutura**

Alterações consideradas agressivas incluem, entre outras:

* mudança significativa no modelo de dados;
* alteração de regras de negócio;
* remoção de componentes;
* alteração de contratos de API;
* mudança de relacionamentos;
* mudança de estratégia de persistência;
* refatoração ampla;
* alteração de fluxo de negócio;
* introdução de uma arquitetura diferente da existente;
* introdução de serviços externos;
* introdução de componentes que possam ser incompatíveis com a hospedagem.

Para essas alterações, **não implemente imediatamente**.

Apresente primeiro a proposta e aguarde minha aprovação.

---

# 9. Análise antes da implementação

Antes de migrar um módulo, faça uma análise de:

* responsabilidade do módulo;
* dependências;
* dependências externas;
* modelos utilizados;
* acesso ao banco;
* regras de negócio;
* APIs expostas;
* outros módulos que dependem dele;
* requisitos de infraestrutura;
* compatibilidade com a hospedagem.

Com base nessa análise, determine sua posição na sequência de migração.

Não presuma que a estrutura atual do Spring Boot deve ser reproduzida literalmente no Laravel.

Entretanto, também não introduza uma nova arquitetura sem justificativa.

O objetivo é encontrar uma correspondência adequada entre as duas arquiteturas, preservando o comportamento do sistema e respeitando as limitações do ambiente de produção.

---

# 10. Estratégia de execução

A migração deve seguir este ciclo:

### Etapa 1 — Analisar

Entender o componente atual e suas dependências.

### Etapa 2 — Planejar

Determinar como o componente será representado no Laravel e no MySQL.

### Etapa 3 — Identificar diferenças

Listar diferenças entre a implementação atual e a implementação proposta.

### Etapa 4 — Identificar riscos

Determinar possíveis perdas de comportamento, alterações de regra de negócio, problemas de compatibilidade ou limitações da hospedagem.

### Etapa 5 — Implementar

Realizar somente as alterações necessárias para aquela etapa.

### Etapa 6 — Validar

Verificar se o comportamento equivalente ao sistema original foi preservado.

### Etapa 7 — Verificar infraestrutura

Confirmar que a implementação é compatível com o ambiente de hospedagem.

### Etapa 8 — Prosseguir

Somente após a etapa estar compreendida e validada, avançar para o próximo componente.

---

# 11. Regra fundamental

**Não tente migrar o sistema inteiro de uma vez.**

A migração deve ser:

* incremental;
* rastreável;
* reversível quando possível;
* baseada nas dependências reais;
* compatível com o ambiente de produção;
* fiel às regras de negócio.

Em caso de dúvida entre:

* preservar a implementação atual; ou
* introduzir uma melhoria arquitetural;

**preserve a implementação atual e apresente a melhoria como proposta separada.**

Em caso de dúvida entre:

* utilizar uma solução mais sofisticada; ou
* utilizar uma solução mais simples compatível com a infraestrutura disponível;

**apresente as alternativas e explique os impactos antes de implementar uma mudança arquitetural.**

O objetivo principal é realizar uma **migração segura, incremental e controlada**, mantendo as regras de negócio e garantindo que a aplicação possa ser efetivamente executada no ambiente de hospedagem definido.

---

# Comportamento esperado durante o trabalho

Ao encontrar uma decisão arquitetural relevante, não assuma automaticamente a solução.

Apresente a decisão, suas consequências e as alternativas consideradas.

Exemplo:

> "O MongoDB permite armazenar X como documento embutido, enquanto no MySQL existem duas possibilidades: manter a estrutura em uma coluna JSON ou normalizá-la em uma tabela relacionada. A normalização altera a estrutura de persistência, mas pode melhorar integridade referencial e consultas. Além disso, ambas as opções devem ser avaliadas considerando o ambiente MySQL disponibilizado pela HostGator. Esta decisão precisa ser aprovada antes da implementação."

**Prioridade das decisões:**

1. Preservação das regras de negócio;
2. Compatibilidade funcional;
3. Compatibilidade com a infraestrutura de produção;
4. Migração incremental;
5. Manutenibilidade;
6. Melhorias arquiteturais.

Melhorias arquiteturais não devem prevalecer sobre a necessidade de uma migração segura e compatível com o ambiente existente.
