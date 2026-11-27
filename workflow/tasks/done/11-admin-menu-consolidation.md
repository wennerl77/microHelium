# Consolidar o menu de Administração (Problemas e Participantes)

**Slug:** `11-admin-menu-consolidation`
**Status:** `done`
**Created:** 2026-11-25
**Reviewed:** 2026-11-26

---

## Context

O grupo **Administração** da sidebar (`resources/views/layouts/app.blade.php` ~L210-290) lista 13 itens soltos. Três deles parecem fazer a mesma coisa, mas na verdade são etapas de um mesmo fluxo (spec `docs/specs/401-polygon-orquestracao.md`):

- **Polygon (Autoria)** (`/backend/polygon`): o único editor real. Faz enunciado HTML/CSS, gerador, testes, calibração e publicação no banco ou num contest.
- **Banco de Problemas** (`/backend/problem-bank`): catálogo, filtros, detalhes, ativar/desativar e excluir. A **Organização do banco** (`/backend/bank-governance`: dono, tags, competências) fica escondida num card em `/backend/tools`, e as duas telas listam a mesma tabela `problem_bank`.
- **Gerenciar Problemas** (`/backend/exercises`): só escolhe um contest e adiciona problemas do banco nele. Não cria nem edita.

Do lado das pessoas:

- **Organizações** (`/backend/organizations`, `Organizations.vue`) não tem link em lugar nenhum, embora o manual (`docs/manuais/organizador.md`) a liste como passo 7.
- **Contas gerenciadas** (`/backend/managed-accounts`) fica em Ferramentas, separada de **Usuários**.
- **Escolas** (`/backend/schools`) é onde ficam os times das provas.

## Problem

O admin vê "Polygon", "Gerenciar Problemas" e "Banco de Problemas" como três versões da mesma coisa. Escolas, times, usuários e organizações ficam espalhados (parte na sidebar, parte em Ferramentas, parte sem link), e fica difícil saber onde fazer cada coisa.

## Expected outcome

A Administração fica organizada por assunto, com uma entrada por conceito:
- **Problemas:** o Polygon edita; o Banco guarda (catálogo + organização numa tela com abas); os problemas de uma competição são geridos a partir da própria competição.
- **Participantes:** reúne Usuários (com Contas gerenciadas), Escolas e times, e Organizações.
- **Provas:** reúne Provas e Templates.

Nenhuma URL muda.

## Acceptance criteria

- [ ] AC-1: A Administração fica agrupada, com rótulos de grupo pequenos (estilo `eyebrow`):
  - **Problemas**: Polygon (Autoria), Banco de Problemas
  - **Participantes**: Usuários, Escolas e times, Organizações
  - **Provas**: Provas, Templates de prova
  - **Sistema**: Sites, Linguagens, Configurações, Clarificações, Submissões, Ferramentas
- [ ] AC-2: "Banco de Problemas" é uma entrada só. As páginas `/backend/problem-bank` e `/backend/bank-governance` mostram as abas **Catálogo** | **Organização**, e o item da sidebar fica ativo nas duas. O card de governança sai de `/backend/tools`.
- [ ] AC-3: "Gerenciar Problemas" sai da sidebar. A tela `/backend/exercises` passa a se chamar **"Problemas da competição"** e é aberta pelo botão "Problemas desta competição" em `backend/contest-edit.blade.php` e `backend/configurations.blade.php`, com `?contest_id=` já selecionado. O acesso direto pela URL continua funcionando.
- [ ] AC-4: "Usuários" mostra as abas **Usuários** | **Contas gerenciadas**. O item da sidebar fica ativo nas duas, e o card de Contas gerenciadas sai de Ferramentas.
- [ ] AC-5: "Organizações" aparece na sidebar (grupo Participantes).
- [ ] AC-6: O item ativo continua marcado (`aria-current="page"` + estilo) em todas as subpáginas e abas.
- [ ] AC-7: O rodapé (`app.blade.php` ~L393-398) e `docs/manuais/organizador.md` §2 refletem a nova organização.

---

## Technical approach

Só mudanças de navegação e apresentação:
- reagrupar a sidebar;
- criar um partial de abas reutilizável e incluí-lo nas páginas que viram abas da mesma entrada;
- mover os cards de Ferramentas para as abas;
- ligar "Problemas da competição" às telas do contest.

Nenhuma rota, controller de negócio ou tabela muda.

**Affected components:**

| File / Component | Change | Reason |
|-----------------|--------|--------|
| `resources/views/layouts/app.blade.php` | modify | Grupos da Administração, itens novos/removidos, `Request::is` cobrindo as abas, rodapé |
| `resources/views/partials/section-tabs.blade.php` | new | Abas reutilizáveis (`nav` + links com `aria-current`), recebendo `[label, url, active, visible]` |
| `resources/views/backend/problem-bank.blade.php` | modify | Incluir as abas Catálogo / Organização |
| `resources/views/features/bank-governance.blade.php` | modify | Incluir as abas acima do mount do Vue |
| `resources/views/backend/users*.blade.php` + a view de `/backend/managed-accounts` | modify | Abas Usuários / Contas gerenciadas |
| `resources/views/backend/tools.blade.php` | modify | Remover os cards de Organização do banco e Contas gerenciadas |
| `resources/views/backend/problems.blade.php` + `app/Http/Controllers/Backend/ProblemManagementController.php` | modify | Título "Problemas da competição"; pré-seleção por `?contest_id=` |
| `resources/views/backend/contest-edit.blade.php`, `resources/views/backend/configurations.blade.php` | modify | Botão "Problemas desta competição" |
| `docs/manuais/organizador.md` | modify | Ordem e nomes novos |
| Testes de feature que procuram rótulos e cards (grep) | modify | Atualizar textos esperados |

**Key decisions:**

| Decision | Alternative | Reason |
|----------|-------------|--------|
| Nenhuma rota muda | Renomear URLs (ex.: `/backend/exercises` → `/backend/contest/{id}/problems`) | Bookmarks, testes e manual continuam válidos; menor risco |
| Abas em Blade acima do mount do Vue | Integrar a governança dentro do Vue/Blade do catálogo | Não mexe no `BankGovernance.vue` além do que a task 10 já faz |
| Só menus nesta task | Unificar `School` e `Organization` e os 7 fluxos de criação de time | Decisão do usuário: consolidar menus agora, sem mudar o modelo de dados |

---

## ⚠️ Pontos críticos

1. **Permissões:**
   - A sidebar de Administração continua dentro de `@if isAdmin`.
   - `bank-governance` e `organizations` autorizam por policy (`ProblemBankPolicy`, policy de organizações), não só pelo middleware `admin`. As abas só aparecem para quem pode abrir o destino: usar `@can` ou a mesma checagem da rota.
   - Não pode aparecer uma aba que leve a 403.
2. **Rotas intactas:** nenhuma rota é removida nem renomeada. Rodar `php artisan route:list` antes e depois e comparar; tem que ser idêntico.
3. **Testes de rótulo:** fazer um `grep -rn "Gerenciar Problemas\|Ferramentas\|Organização do banco\|Contas gerenciadas\|backend/exercises" tests/` e atualizar os textos esperados. Os testes de acesso às rotas não devem mudar.
4. **Estado ativo:** `Request::is('backend/problem-bank*', 'backend/bank-governance*')` para o Banco, e `Request::is('backend/users*', 'backend/managed-accounts*')` para Usuários. O `ui.js` copia `bg-primary` para `aria-current`, então o item ativo precisa receber a mesma classe.
5. **Página mista:** `bank-governance` é uma feature page Vue (`data-feature-page`) e `problem-bank` é Blade. As abas ficam no Blade, **fora** do elemento onde o Vue monta, senão o Vue as apaga ao montar.
6. **Pré-seleção por `contest_id`:** validar que o id existe e é de competição (`->competition()`); se não for, ignorar o parâmetro e mostrar a tela normal, sem erro.
7. **Altura da sidebar:** os rótulos de grupo deixam a sidebar mais longa. Conferir com a task 06 (o scroll se mantém) e não mudar o `id="sidebar-nav"`.
8. **Ordem:** fazer depois da task 10 (o Treino Livre já removido do `BankGovernance.vue` e da sidebar) e da 06.
9. **Problemas conhecidos, fora do escopo** (registrar aqui; viram tasks próprias):
   - Republicar do Polygon para um contest pode violar `unique(contest_id, basename)` em `problems` (`PolygonPublishService::publishToContest` não confere se já existe).
   - `ContestWizardController::addProblemsFromBank` não copia os limites por linguagem nem `output_limit`.
   - Itens publicados do Polygon no banco ficam sem `owning_org_id`, `difficulty` e `tags`.
   - `ProvaProblemBankSeeder` e `ProvaPolygonSeeder` criam o mesmo problema em dois lugares desconectados (códigos `I01…` vs basename `i01_…`).
   - Em Organizações, adicionar membro exige digitar o ID numérico do usuário.
   - `School` e `Organization` não se conectam; contas de time geradas por escola ficam sem `organization_id`.
   - Existem 7 fluxos diferentes de criação de conta de time.

---

## Implementation steps

1. Fazer o `route:list` de baseline e o grep de rótulos nos testes.
2. Criar `partials/section-tabs.blade.php` (+ um teste de renderização com aba ativa e aba oculta por permissão).
3. Reagrupar a sidebar e o rodapé; ajustar `Request::is`.
4. Incluir as abas no Banco (catálogo e organização) e em Usuários (usuários e contas gerenciadas); remover os cards de Ferramentas.
5. "Problemas da competição": título, pré-seleção e botões nas telas do contest.
6. Atualizar o manual e os testes; conferir o `route:list` final e a suíte completa.

## Out of scope

- Unificar `School` e `Organization` ou os fluxos de criação de times e usuários.
- Abrir bank items ou problemas de contest para edição no Polygon.
- Corrigir os problemas listados no ponto crítico 9.

## Done criteria

- `php artisan route:list` idêntico ao baseline.
- `php artisan test`, `npm run test:frontend`, `npm run build`, `composer analyse` e `./vendor/bin/pint --test` (arquivos tocados) passam.
- Manual, como admin:
  - a sidebar mostra os 4 grupos;
  - o Banco tem as abas Catálogo/Organização com o item ativo nas duas;
  - Usuários tem as abas com Contas gerenciadas;
  - Organizações está acessível;
  - "Problemas desta competição" abre `/backend/exercises` com o contest já selecionado;
  - Ferramentas não tem mais os cards movidos.
