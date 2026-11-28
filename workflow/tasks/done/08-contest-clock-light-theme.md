# Relógio da competição legível no tema claro

**Slug:** `08-contest-clock-light-theme`
**Status:** `done`
**Created:** 2026-11-25
**Reviewed:** 2026-11-26

---

## Context

O card "RELÓGIO DA COMPETIÇÃO" fica no topo da sidebar (`resources/views/layouts/app.blade.php:27`) e é estilizado por `.sidebar-contest` em `resources/css/app.css:263-275`.

O tema é class-based: `@custom-variant dark (&:where(.dark, .dark *))` (`app.css:11`), com os tokens claros em `@theme` (~L14-88) e os escuros em `.dark` (~L90-128). A classe `.dark` vai no `<html>`, aplicada por `partials/theme-init.blade.php` e trocada por `ThemeToggle.vue`.

## Problem

O card é sempre azul-marinho (`--arena-bg`, `#07152a`), com texto branco e borda `rgba(255,255,255,.09)`, em qualquer tema. No tema claro ele vira um bloco escuro e pesado dentro da sidebar clara.

Pior: o card sobrescreve só 4 tokens (`primary`, `muted-foreground`, `warning`, `destructive`). Por isso o selo **"Placar congelado"** (`ContestTimer.vue`, `bg-warning-soft text-warning`) fica com `#ffd900` sobre `#fff7cc`, amarelo sobre amarelo claro, quase ilegível.

## Expected outcome

No tema claro, o relógio usa a paleta clara do sistema e todos os estados ficam legíveis. No tema escuro, o visual "arena" atual continua igual.

## Acceptance criteria

- [ ] AC-1: No tema claro, o card usa fundo `--color-primary-soft` (ou `--color-card`), borda `--color-border`, texto `--color-foreground` e eyebrow `--color-primary`, sem sobrescrever tokens de estado.
- [ ] AC-2: No tema escuro, o visual fica idêntico ao atual (fundo arena, eyebrow ciano).
- [ ] AC-3: Todos os estados com contraste **AA (≥ 4.5:1)** nos dois temas:
  - Carregando;
  - Começa em;
  - Tempo restante (normal / ≤ 15 min aviso / ≤ 5 min perigo);
  - Competição encerrada / finalizada;
  - Placar congelado;
  - Sem competição ativa;
  - Estado indisponível + "Tentar novamente".
- [ ] AC-4: Os outros lugares onde `<contest-timer>` aparece (home, exercises, scoreboard, configurations) não mudam.

---

## Technical approach

O bloco de estilo atual passa a valer só em `.dark .sidebar-contest`, que também redefine os tokens `*-soft`. O `.sidebar-contest` base fica só com layout (margem, padding, raio) e cores vindas dos tokens do tema.

**Affected components:**

| File / Component | Change | Reason |
|-----------------|--------|--------|
| `resources/css/app.css` (~L263-275) | modify | Separar o estilo base (tema claro) do estilo `.dark` (arena) |
| `resources/js/components/ContestTimer.vue` | modify (se necessário) | Só se algum estado precisar de outro token para atingir AA no claro |
| `tests/Frontend/` (teste de CSS/tokens, se houver padrão) | new/modify | Garantir que `.sidebar-contest` não fixa `color: #fff` fora do `.dark` |

**Key decisions:**

| Decision | Alternative | Reason |
|----------|-------------|--------|
| Card claro no tema claro | Manter o card escuro e só corrigir o selo | O usuário reclamou do card como um todo ("está ruim no tema claro") |
| `.dark .sidebar-contest` | `@media (prefers-color-scheme: dark)` | O tema do app é por classe; a media query ignoraria o toggle |

---

## ⚠️ Pontos críticos

1. **Contraste real:** calcular com os valores **reais** dos tokens de `@theme` e `.dark`, não pelo olho. O `--color-warning` claro sobre fundo claro também pode ficar abaixo de 4.5:1. Se ficar, usar um token mais escuro já existente (ex.: `--color-warning-foreground`, se existir) **só dentro do card**, ou ajustar `ContestTimer.vue` para usar a classe certa.
2. **Escuro sem regressão:** o tema escuro tem que ficar pixel a pixel igual ao atual. Comparar antes e depois com screenshot nos dois temas.
3. **Selo "Placar congelado" no escuro:** hoje funciona porque `--color-warning-soft` é `#3a310b` no `.dark`. Ao mover os overrides, manter esse valor ou um equivalente.
4. **Task 09:** a lista de várias competições reaproveita este estilo. Usar seletores que sirvam para os elementos novos (o mini-relógio da lista), em vez de estilo específico demais.
5. **Primeira pintura:** o `theme-init` aplica `.dark` antes da pintura, então não deve piscar. Conferir recarregando no tema escuro.

---

## Implementation steps

1. Medir o contraste atual e o proposto para cada estado (anotar na task, na seção Summary, quando concluir).
2. Reescrever `.sidebar-contest` (base) e `.dark .sidebar-contest` (arena).
3. Ajustar `ContestTimer.vue` só se algum estado não atingir AA.
4. Conferir no navegador, nos dois temas, com o toggle, simulando cada estado (contest futuro, em andamento, ≤ 5 min, congelado, encerrado, sem contest).

## Out of scope

- Redesenho do relógio ou mudança de layout (isso é da task 09).
- Mudar a paleta global do tema claro.

## Done criteria

- AC-3 conferido nos dois temas (screenshots anexados à revisão).
- `npm run test:frontend`, `npm run build` e `php artisan test` passam.

---

## Summary

- `.sidebar-contest` base agora usa `--color-primary-soft` (`#e4f4fb`), `--color-border` (`#d8e0e8`), `--color-foreground` (`#201c19`) e `.eyebrow` com `--color-primary` (`#056e96`), sem sobrescrever tokens de estado.
- `.dark .sidebar-contest` preserva o visual arena (`--arena-bg: #07152a`, `--arena-line`, `#ffffff`, `--arena-cyan` no `.eyebrow`) e explicita `--color-warning-soft: #3a310b`.
- `ContestTimer.vue` não precisou de alterações (AC-4 preservado).
- Contraste medido (WCAG AA ≥ 4.5:1):
  - **Tema claro (`#e4f4fb`):** `foreground` 15.01:1, `primary` / eyebrow / "Tentar novamente" 5.07:1, `muted-foreground` (carregando, começa em, encerrada, finalizada, sem competição, indisponível) 6.72:1, `warning` (≤ 15 min) 5.46:1, `destructive` (≤ 5 min) 5.41:1, selo "Placar congelado" (`#8a5600` sobre `#fff7cc`) 5.69:1.
  - **Tema escuro (`#07152a`):** `foreground` 18.27:1, `primary` / eyebrow 11.33:1, `muted-foreground` 7.88:1, `warning` 13.20:1, `destructive` 9.45:1, selo "Placar congelado" (`#ffd900` sobre `#3a310b`) 9.35:1.
