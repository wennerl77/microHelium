# Remover arquivo SQLite acidental `microhelium` da raiz do repositório

**Slug:** `12-remove-stray-sqlite-file`
**Status:** `done`
**Created:** 2026-11-26
**Reviewed:** 2026-11-26

---

## Context

Follow-up da revisão de `11-admin-menu-consolidation`: durante a implementação, o arquivo binário SQLite `microhelium` (652 KB) foi acidentalmente commitado na raiz do repositório no commit `8faaa6f`.

## Problem

Um banco de dados SQLite binário local (`microhelium`) está versionado na raiz do repositório, poluindo o histórico e o working tree.

## Expected outcome

O arquivo `microhelium` é removido do controle de versão e não volta a ser rastreado acidentalmente.

## Acceptance criteria

- [ ] AC-1: O arquivo `microhelium` na raiz do repositório é removido do Git (`git rm microhelium`).
- [ ] AC-2: `.gitignore` ignora `/microhelium` (ou bancos SQLite locais equivalentes) se ainda não ignorar.

---

## Technical approach

Remover o arquivo rastreado com `git rm` e garantir entrada correspondente no `.gitignore`.

**Affected components:**

| File / Component | Change | Reason |
|-----------------|--------|--------|
| `microhelium` | delete | Remover binário SQLite commitado por engano |
| `.gitignore` | modify | Evitar que o banco local volte a ser commitado |

---

## Implementation steps

- Rodar `git rm microhelium`.
- Verificar `.gitignore` e adicionar `/microhelium` se necessário.
- Conferir `git status`.

## Out of scope

- Reescrever histórico de commits anteriores.

## Done criteria

- `git ls-files microhelium` retorna vazio.
- `git status` limpo após commit.
