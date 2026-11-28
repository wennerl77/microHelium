# Remover o "Treino Livre"

**Slug:** `10-remove-treino-livre`
**Status:** `done`
**Created:** 2026-11-25
**Reviewed:** 2026-11-26

---

## Context

O Treino Livre (`docs/specs/43-practice.md`, `390-envio-de-arquivo-no-treino.md`) é um contest especial `is_practice=true`, usado como acervo de problemas publicados a partir do banco. Ele envolve:

- rotas de página (`routes/frontend.php:8-10`) e API (`routes/frontend_api_practice.php`);
- o `FrontendApi/PracticeController` (~636 linhas);
- os services em `app/Services/Practice/` (`PracticeContest`, `PracticePublisher`, `JudgeExecutorHealth`);
- o model `PracticePublication`;
- a tela `Practice.vue`;
- os botões de publicar/retirar em `BankGovernance.vue`;
- um ramo no `RunSubmissionService`.

O isolamento (`is_practice` + `->competition()`) está espalhado em 28+ arquivos.

## Problem

O Treino Livre não faz parte do produto daqui para frente. Mantê-lo aumenta a superfície de código, de testes e de interface (item na sidebar, botões no banco), sem uso.

## Expected outcome

O Treino Livre some da interface e do código. As competições e provas continuam funcionando igual, e qualquer contest de treino que já exista no banco continua isolado e invisível.

## Acceptance criteria

- [ ] AC-1: Sem o item "Treino Livre" na sidebar. `/practice`, `/practice/history`, `/practice/problems/{id}` e `/api/frontend/practice/*` respondem 404.
- [ ] AC-2: A Organização do banco (`BankGovernance.vue`) não tem mais os botões de publicar/retirar do treino, e `POST /api/frontend/bank-governance/{bank}/practice` não existe.
- [ ] AC-3: O envio de submissões de competição segue idêntico: recusa de código duplicado, numeração de runs, armazenamento e despacho para o juiz.
- [ ] AC-4: Um contest `is_practice=true` que já exista no banco continua fora de placar, relatórios, ativação, balões, importação de eventos, bundles de resultado etc. (todas as guardas atuais seguem valendo).
- [ ] AC-5: A tabela `practice_publications` é removida por migration, com `down()` que a recria.

---

## Technical approach

Apagar a feature de ponta a ponta: rotas, controller, services, model, views, Vue, botões e a política `publishToPractice`. Manter a coluna `contests.is_practice`, os escopos `competition()`/`practice()` e todas as guardas como isolamento defensivo para dados que já existam.

**Affected components:**

| File / Component | Change | Reason |
|-----------------|--------|--------|
| `app/Http/Controllers/FrontendApi/PracticeController.php` | delete | API do treino |
| `app/Services/Practice/PracticeContest.php`, `PracticePublisher.php` | delete | Serviços do treino |
| `app/Services/Practice/JudgeExecutorHealth.php` | delete **ou mover** | Confirmar com grep se outra feature usa; se usar, mover para `app/Services/Judgehost/` |
| `app/Models/PracticePublication.php` | delete | Model do treino |
| `database/migrations/2026_11_25_000200_drop_practice_publications_table.php` | new | Dropa a tabela; `down()` recria (copiar o schema de `2026_09_13_000101_...`) |
| `routes/frontend_api_practice.php` + o require em `routes/web.php` (~L678) | delete/modify | Rotas da API |
| `routes/frontend.php` (~L8-10) | modify | Rotas de página |
| `resources/views/features/practice*.blade.php` | delete | Páginas |
| `resources/js/features/Practice.vue` + o registro em `resources/js/features/mount.js` (~L4) | delete/modify | Tela Vue |
| `resources/views/layouts/app.blade.php` (~L88-90) | modify | Item da sidebar |
| `routes/frontend_api_bank_governance.php` (~L24-29) | modify | Rota de publicar no treino |
| `app/Http/Controllers/FrontendApi/BankGovernanceController.php` (~L9, 12, 251-313) | modify | Métodos e imports do treino |
| `app/Policies/ProblemBankPolicy.php` (~L68) | modify | Remover `publishToPractice` |
| `resources/js/features/BankGovernance.vue` (~L30, 64-66) | modify | Botões e estado do treino |
| `app/Models/ProblemBank.php` (~L65-90) | modify | Relações e helpers do treino |
| `app/Services/RunSubmissionService.php` (~L21-37, 95) | modify | Atualizar comentários; manter `$rejectDuplicateSource` (default `true`) só se outro chamador usar, senão simplificar |
| `resources/views/backend/import-package.blade.php` (~L83-86), `resources/js/ui/draft-form.js` (~L7) | modify | Texto e comentário que citam o treino |
| `tests/Feature/Practice/*` | delete | Testes da feature |
| `tests/Feature/FeatureWorkspaceTest.php` (~L9-34), `tests/Feature/CurriculumOutcomeApiTest.php` (~L204-268), `tests/Feature/SecurityHeadersTest.php` (~L124-126) | modify | Remover os casos de treino |
| `tests/Frontend/features.test.js` (~L10, 14, 128-350), `tests/Frontend/fixtures/features.json`, `tests/Frontend/preview-server.mjs` (~L25) | modify | Remover o Practice |
| `docs/specs/43-practice.md`, `docs/specs/390-envio-de-arquivo-no-treino.md`, `docs/manuais/participante.md` (~L52-59, 216) | modify | Marcar como removido e atualizar o manual |

**Key decisions:**

| Decision | Alternative | Reason |
|----------|-------------|--------|
| Manter `contests.is_practice` e as guardas | Remover a coluna e as 28+ guardas | Risco alto e sem ganho; protege contests de treino que já existam no banco |
| Dropar `practice_publications` | Deixar a tabela órfã | Sem model, a tabela fica sem sentido e confunde quem lê o schema |
| Não apagar runs ou contests de treino existentes | Migration de limpeza de dados | Exclusão de dados é irreversível; isolar já basta |

---

## ⚠️ Pontos críticos

1. **Não quebrar a submissão de competição:** `RunSubmissionService` é o caminho **compartilhado** de criação de run. Antes de mexer, rodar `php artisan test --filter "Submit|Run|Judge|AutoJudge"` e guardar o resultado; depois, rodar de novo e comparar. Mudar só o necessário.
2. **Runs de treino antigos na fila:** `AutoJudgeService` resolve `$run->contest` também para runs de treino. Se houver run de treino pendente no banco, o juiz não pode quebrar ao processá-lo. Conferir que nada no caminho do juiz importa classes apagadas.
3. **`JudgeExecutorHealth`:** pelo nome é genérico. Fazer um `grep -rn JudgeExecutorHealth app routes tests` antes de apagar; se `JudgingHealthController` ou outro usar, **mover** de namespace em vez de apagar.
4. **Guardas que ficam:** não remover nenhuma guarda de `is_practice`/`->competition()`, entre elas:
   - `ContestOperationsController`, `ContestReportController`, `IcpcReportController`, `JudgingHealthController`, `ClarificationController`;
   - `BalloonService`, `ResultsBundleBuilder`, `EventImporter`, `EventFileParser`;
   - `TeamImportCommand`, `IcpcReportCommand`, `Api/ContestController`, `ProblemPackageImportController`;
   - o bloqueio de ativação em `routes/web.php` ~L455-458.

   Os testes dessas guardas também ficam: `CurrentContestStateTest:41`, `EventImportCommandTest:504`, `ProblemPackageImportScreenTest:192`, `ResultsBundleTest:177`, `TeamImportCommandTest:397`. Eles criam um contest `is_practice` direto, sem a feature.
5. **`ModelRelationsResolveTest`:** consulta todas as relações declaradas. Remover as relações de `ProblemBank` (e de onde mais `PracticePublication` aparecer) **antes** de apagar o model, senão o teste quebra com classe inexistente.
6. **Migration:**
   - o `down()` recria a tabela com o mesmo schema (FKs `unsignedInteger` → `users.user_id`, ver `project-memory.md`);
   - usar `Schema::dropIfExists`;
   - testar `migrate:fresh` e `migrate:rollback`.
7. **Ordem com a task 11:** esta task vem **antes** da 11, porque as duas mexem em `BankGovernance.vue` e na tela do banco.
8. **Varredura final:** `grep -rni "practice\|treino" app routes resources tests database/seeders` só pode achar `is_practice`, `competition()`, `practice()` (escopo), os testes de guarda e as migrations antigas. Qualquer outra referência é resto e tem que sair.
9. **CSP/feature pages:** remover o Practice de `mount.js` sem deixar um `data-feature-page="practice"` órfão em views; conferir com grep.

---

## Implementation steps

1. Rodar o baseline de testes de submissão/juiz (ponto crítico 1) e a varredura inicial de referências.
2. Remover o item da sidebar, as rotas de página e API, o controller, as views e o Vue.
3. Remover a publicação no treino da governança (rota, controller, policy, Vue) e as relações em `ProblemBank`.
4. Ajustar `RunSubmissionService`; decidir sobre `JudgeExecutorHealth` (apagar ou mover).
5. Apagar os services e o model; criar a migration de drop.
6. Limpar os testes, fixtures e docs; rodar a varredura final e a suíte completa.

## Out of scope

- Remover a coluna `contests.is_practice` e os escopos.
- Apagar contests ou runs de treino existentes no banco.

## Done criteria

- `php artisan test` passa (incluindo `ModelRelationsResolveTest` e os testes de guarda de `is_practice`), e o baseline de submissão/juiz é idêntico ao de antes.
- `npm run test:frontend`, `npm run build`, `composer analyse` e `./vendor/bin/pint --test` (arquivos tocados) passam.
- `migrate:fresh` e `migrate:rollback` funcionam.
- A varredura final (ponto crítico 8) está limpa.
- Manual: `/practice` dá 404; sem "Treino Livre" na sidebar; a governança do banco abre sem os botões de treino; submeter numa competição funciona.
