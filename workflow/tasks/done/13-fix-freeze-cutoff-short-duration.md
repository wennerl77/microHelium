# Corrigir corte de congelamento quando a duração é reduzida

**Slug:** `fix-freeze-cutoff-short-duration`
**Status:** `done`
**Created:** 2026-11-27
**Reviewed:** 2026-11-27

---

## Context

`FrozenScoreboard::cutoffSeconds()` calcula o instante de início do congelamento em segundos como `max(0, ($duration - $freezeMinutes) * 60)`. Quando uma prova é criada com `freeze_time = 60` (padrão) e tem sua duração encurtada (por exemplo via `ContestLifecycle::endEarly()` ou edição manual de duração para testes/encerramento antecipado), se `freeze_time` permanecer maior que `duration`, o corte cai para `0` e oculta **todas** as submissões desde o início da prova — inclusive aquelas enviadas antes do congelamento.

> **Premissa registrada:** Este ajuste garante consistência no encurtamento de duração via `ContestLifecycle::endEarly()` (e na validação/aviso ao editar `duration`), preservando os invariantes já testados em `ContestLifecycleTest` (ex.: encerrar cedo não publica o placar e mantém o congelamento quando aplicável).

## Problem

Ao encerrar ou encurtar uma competição cujo `freeze_time` fica maior ou igual à nova `duration`, o placar congelado passa a ocultar 100% das submissões (desde o segundo `0`), em vez de ocultar apenas as submissões enviadas após o momento do congelamento.

## Expected outcome

Submissões enviadas antes do instante em que o congelamento começou continuam visíveis no placar congelado mesmo quando a competição tem sua duração reduzida; apenas as submissões posteriores ao corte aparecem como pendentes (`?`).

## Acceptance criteria

- [ ] AC-1: Ao chamar `ContestLifecycle::endEarly()` em uma prova com `freeze_time > 0`, `cutoffSeconds()` não é puxado retroativamente para `0` se o congelamento ainda não havia começado ou se havia tempo pré-congelamento decorrido; submissões anteriores ao corte permanecem visíveis no `FrozenScoreboard`.
- [ ] AC-2: Quando a prova já estava congelada no momento de `endEarly()`, o corte permanece no instante em que o congelamento começou (e `isFrozen()` continua `true`).
- [ ] AC-3: Todos os testes existentes de `ContestLifecycleTest` e `FrozenScoreboardTest` continuam passando, acrescidos de um novo teste cobrindo `endEarly()` com duração menor que `freeze_time` original.

---

## Technical approach

Ajustar `ContestLifecycle::endEarly()` para recalcular `freeze_time` proporcionalmente ao novo `duration` quando `freeze_time > 0`, preservando o tempo pré-congelamento já vivido (quando ainda não havia congelado, `freeze_time = 1` ou janela mínima para manter o comportamento de congelamento pós-término sem retroceder o corte sobre envios anteriores; quando já estava congelada, `freeze_time = max(1, $newDuration - $preFreezeMinutes)`).

**Affected components:**

| File / Component | Change | Reason |
|-----------------|--------|--------|
| `app/Services/ContestLifecycle.php` | modify | Ajustar `freeze_time` ao encurtar `duration` em `endEarly()` |
| `tests/Feature/ContestLifecycleTest.php` | modify | Adicionar teste de regressão para duração reduzida menor que `freeze_time` |

**Key decisions:**

| Decision | Alternative | Reason |
|----------|-------------|--------|
| Preservar `preFreezeMinutes` ao atualizar `duration` em `endEarly()` | Zerar `freeze_time` | Zerar `freeze_time` publicaria o placar, violando o contrato do #225 |

---

## Implementation steps

- Inspecionar `ContestLifecycle::endEarly()` e `ContestLifecycleTest.php` para confirmar os invariantes existentes.
- Calcular o `cutoffSeconds` anterior antes de atualizar `duration`; se `freeze_time > 0`, ajustar `freeze_time` para manter o corte original (limitado a `[1, $newDuration]` quando aplicável).
- Adicionar teste unitário/feature em `ContestLifecycleTest` com envios antes e depois do congelamento seguido de `endEarly()`.
- Rodar PHPUnit, PHPStan e Pint nos arquivos alterados.

## Out of scope

- Alteração da fórmula de `FrozenScoreboard::cutoffSeconds()` para provas com configuração normal (`duration > freeze_time`).

## Done criteria

`php artisan test tests/Feature/ContestLifecycleTest.php tests/Feature/FrozenScoreboardTest.php` passa integralmente, e `./vendor/bin/phpstan analyse` + `./vendor/bin/pint --test` passam sem novos avisos nos arquivos alterados.
