# Ocultar vereditos da própria equipe após o congelamento do placar

**Slug:** `mask-team-verdicts-during-freeze`
**Status:** `done`
**Created:** 2026-11-27
**Reviewed:** 2026-11-27

---

## Context

Atualmente, `Run::verdictVisibleTo()`, `Controller::maskWithheldVerdict()`, `SubmissionController::maskWithheldRow()` e `HomeController::index()` ocultam vereditos apenas quando `verification_required` está ativo e `verified_at` é nulo. Quando o placar está congelado (`unfrozen_at === null` e `FreezeWindow::covers($contest, $run)` é verdadeiro), a própria equipe ainda enxerga o resultado (`AC`, `WA`, etc.) de suas submissões pós-congelamento nas telas de submissões, detalhes da submissão, home e API.

> **Premissa registrada:** Seguindo o padrão ICPC/BOCA pedido pelo usuário, durante o congelamento ativo (`unfrozen_at === null`), submissões enviadas após o corte do congelamento da sede têm seu veredito mascarado (`status = 'judging'`, sem `answer`/`result`/`stdout`/`stderr`) para **todos** os visualizadores não-staff — inclusive para a própria equipe autora do envio — até que o placar seja descongelado (`unfrozen_at !== null`). Staff (`admin`, `judge`, `staff`, `site`) continua vendo normalmente via `Run::viewerSeesWithheldVerdicts()`.

## Problem

Quando uma equipe envia uma submissão após o início do congelamento do placar, o status/veredito da submissão aparece imediatamente na tela da própria equipe (`/submissions`, `/submission/{run}`, `/home` e `/api/runs`), vazando o resultado durante o freeze.

## Expected outcome

Enquanto o placar estiver congelado e não revelado, qualquer submissão enviada após o corte do congelamento aparece para a própria equipe (e para visualizadores não-staff) como em julgamento/pendente, sem revelar se foi aceita ou rejeitada; após o descongelamento, os vereditos reais ficam visíveis.

## Acceptance criteria

- [ ] AC-1: Submissões enviadas **antes** do corte do congelamento continuam exibindo seu veredito normalmente para a equipe (respeitando `verification_required` se ativo).
- [ ] AC-2: Submissões enviadas **após** o corte do congelamento (avaliado via `FreezeWindow::covers()`) enquanto `$contest->unfrozen_at === null` têm o veredito mascarado (`status = 'judging'`, `answer_id = null`, `result = null`, `auto_judge_result = null`, `auto_judge_stdout = null`, `auto_judge_stderr = null`) para usuários não-staff em `/submissions`, `/submission/{run}`, `/home`, `/api/runs`, `/api/runs/{run}` e `/profile/export`.
- [ ] AC-3: O contador de submissões aceitas em `/submissions` (`$acceptedCount`) e em `/home` (`$acceptedSubmissions`) não contabiliza submissões pós-congelamento enquanto o placar estiver congelado.
- [ ] AC-4: Assim que `$contest->unfrozen_at` é preenchido (descongelamento), todos os vereditos pós-congelamento passam a aparecer normalmente para a equipe.
- [ ] AC-5: Usuários staff (`Run::viewerSeesWithheldVerdicts($viewer) === true`) continuam vendo todos os vereditos em tempo real.

---

## Technical approach

Centralizar a verificação de congelamento em `Run::verdictVisibleTo(?User $viewer)` utilizando `FreezeWindow::covers()` (quando `$contest->unfrozen_at === null`), de modo que `Controller::maskWithheldVerdict()` passe a proteger automaticamente `/submission/{run}`, `/api/runs`, `/api/runs/{run}` e `/profile/export`, e replicar a mesma regra nos query builders de `SubmissionController::index()` e `HomeController::index()`.

**Affected components:**

| File / Component | Change | Reason |
|-----------------|--------|--------|
| `app/Models/Run.php` | modify | Incluir regra de freeze em `isVerdictWithheld()` / `verdictVisibleTo()` |
| `app/Http/Controllers/SubmissionController.php` | modify | Mascarar linhas pós-congelamento em `index()` / `maskWithheldRow()` e ajustar `$acceptedCount` |
| `app/Http/Controllers/HomeController.php` | modify | Mascarar `$recentSubmissions` e excluir ACs pós-congelamento de `$acceptedSubmissions` durante o freeze |
| `tests/Feature/SubmissionControllerTest.php` | modify | Testar ocultação e revelação pós-unfreeze na lista de submissões da equipe |
| `tests/Feature/SubmissionShowTest.php` | modify | Testar ocultação e revelação pós-unfreeze no detalhe da submissão |

**Key decisions:**

| Decision | Alternative | Reason |
|----------|-------------|--------|
| Reutilizar `FreezeWindow::covers()` | Comparar `contest_time` manualmente nos controllers | Garante uma única fonte de verdade para corte por sede e tempo ajustado (#319/#198) |
| Mascarar no mesmo formato de `maskWithheldVerdict()` (`judging`) | Criar novo estado no frontend | Mantém compatibilidade com todos os partials, API CLICS/REST e exportação existentes |

---

## Implementation steps

- Atualizar `Run::isVerdictWithheld()` (ou adicionar método auxiliar chamado em `verdictVisibleTo()`) para verificar se `unfrozen_at === null` e `FreezeWindow::covers($contest, $this)` é verdadeiro.
- Atualizar `SubmissionController::index()` para selecionar `contests.unfrozen_at`, `contests.freeze_time`, `contests.duration` e aplicar a máscara de freeze em `maskWithheldRow()` antes de calcular `$acceptedCount`.
- Atualizar `HomeController::index()` para mascarar runs cobertos pelo freeze em `$recentSubmissions` e descontá-los de `$acceptedSubmissions` quando o contest estiver congelado.
- Adicionar testes automatizados cobrindo `/submissions`, `/submission/{run}`, `/home` e `/api/runs` antes e depois de `unfreeze`.
- Rodar PHPUnit, PHPStan e Pint nos arquivos alterados.

## Out of scope

- Alteração da visão de juízes/admin (`/judge/runs` e `/backend/submissions`), que devem continuar vendo os vereditos reais.

## Done criteria

Testes feature em `SubmissionControllerTest`, `SubmissionShowTest` e `HomeControllerTest` passando com cobertura de freeze/unfreeze, além de `phpstan` e `pint` limpos nos arquivos tocados.
