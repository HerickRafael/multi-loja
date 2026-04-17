# Auditoria do Dashboard Administrativo

Data da auditoria: 2026-04-17.

## Cobertura atual por módulo

### 1) Infraestrutura / Scraping
**Já existe**
- KPI de taxa de sucesso de scraping (24h).
- KPI de latência JIT (média e P95).
- Fila de jobs (pendentes/processando).
- Status de proxies.
- Painel de circuit breakers.
- Lista de falhas recentes de scraping.

**Faltas para ficar “completo”**
- Filtro por período (24h, 7d, 30d) em todos os KPIs.
- Drill-down por fornecedor/integração nas falhas.
- Alertas proativos (ex.: gatilho quando sucesso < 95%).
- Histórico visual de estabilidade (tendência no tempo por módulo).

### 2) Estoque Inteligente
**Já existe**
- KPIs principais de estoque (em estoque, ruptura, baixo, nunca sync).
- Distribuição ABC com gráfico.
- Tabela de estoque de segurança com filtro/sort.
- Painel de alertas com ação de resolver.

**Faltas para ficar “completo”**
- SLA de resolução de alertas (tempo médio para resolver).
- Modo “somente críticos” global para operação.
- Detalhe por fornecedor e categoria na ruptura.
- Exportação CSV da tabela de estoque de segurança.

### 3) Inteligência de Preços
**Já existe**
- Mudanças recentes de preço (7d).
- Gráfico de flutuação de preços (30d).
- Tabela de risco demanda × estoque.

**Faltas para ficar “completo”**
- Comparação com concorrência/canais (quando disponível).
- Margem estimada por produto após mudança de preço.
- Recomendação automatizada de reajuste com regras.
- Alertas de anomalia (variação abrupta fora de padrão).

### 4) E-commerce / Operações
**Já existe**
- Receita 30d/7d, AOV, conversão, pedidos do dia.
- Funil por status de pedido.
- Série de vendas e devoluções (30d).
- Taxa de abandono de carrinho.
- Lista de pedidos recentes.

**Faltas para ficar “completo”**
- Cohort de clientes (novos vs recorrentes).
- CAC/ROAS (se mídia conectada).
- Tempo médio por etapa do pedido (lead time operacional).
- Receita por categoria/canal e contribuição percentual.

## Gaps transversais (prioridade alta)

1. **Padronização temporal**: falta seletor único de período para todos os módulos.
2. **Observabilidade operacional**: falta trilha de alertas com dono, prioridade e SLA.
3. **Ações rápidas**: faltam atalhos para “corrigir” problemas direto dos cards.
4. **Governança de dados**: faltam indicadores de “qualidade do dado” por widget.
5. **Exportação/compartilhamento**: faltam export PDF/CSV e snapshots do painel.

## Correções técnicas aplicadas nesta rodada

- Corrigido escopo do dataset de histórico de preços no front-end para evitar erro no seletor de produto.
- Corrigida atualização live do card de proxies para preservar `disponíveis/total`.
- Adicionada atualização de horário no card de circuit breaker durante polling.

## Próximo sprint recomendado (curto)

1. Seletor global de período (24h / 7d / 30d / custom).
2. Export CSV para tabelas principais (estoque, preços, pedidos).
3. Alertas com severidade + SLA + responsável.
4. Página de drill-down por fornecedor para falhas e latência.
5. Painel de qualidade de dados (widgets sem base suficiente).
