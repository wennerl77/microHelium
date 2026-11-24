# Upload e Entrega Segura de Imagens (`ProblemAssetController`)

**Slug:** `02-problem-asset-upload-and-delivery`
**Status:** `done`
**Created:** 2026-11-24
**Reviewed:** 2026-11-24

---

## Context

Questões em HTML precisam exibir imagens (diagramas, figuras, gráficos) sem violar a política `Cross-Origin-Embedder-Policy: require-corp` do [SecurityHeaders.php](file:///home/wenner/Documents/microHelium/app/Http/Middleware/SecurityHeaders.php) e sem vazar imagens de provas antes do horário de início (regra das issues #134/#137).

## Problem

Não existe endpoint para upload de imagens de questões no storage privado nem rota autenticada que entregue essas imagens respeitando as regras de visibilidade pré-prova da competição.

## Expected outcome

- Autores/admins conseguem fazer upload de imagens (`png`, `jpg`, `jpeg`, `gif`, `webp`) vinculadas a um `ProblemStatement` via endpoint único.
- A entrega da imagem em `/problem-assets/{uuid}` respeita a visibilidade da competição (bloqueando antes do início da prova) e envia headers compatíveis com `COEP: require-corp` e `X-Content-Type-Options: nosniff`.

## Acceptance criteria

- [x] AC-1: Rota `POST /backend/problem-assets` (`backend.problem-assets.store`) aceita imagem válida (máx. 5MB) + `statement_id`, salva em `storage/app/problem-assets/{uuid}.{ext}` e retorna `{ uuid, url, original_name }`.
- [x] AC-2: Rota `GET /problem-assets/{uuid}` (`problem-assets.show`) valida acesso: se o `statement_id` pertence a algum `Problem` de competição, aplica a mesma regra de visibilidade/liberação de enunciado do [ProblemController.php](file:///home/wenner/Documents/microHelium/app/Http/Controllers/ProblemController.php) (retornando 403/404 antes da prova); caso contrário, exige usuário autorizado no backend/Polygon.
- [x] AC-3: Resposta de entrega inclui `Content-Type` estrito, `X-Content-Type-Options: nosniff` e `Cross-Origin-Resource-Policy: same-origin`.
- [x] AC-4: Reutiliza a lógica de autorização existente do `ProblemController` (ou serviço extraído) sem duplicar regras de visibilidade pré-prova.
- [x] AC-5: Testes Feature em `tests/Feature/ProblemAssetTest.php` cobrindo upload válido/inválido, acesso autorizado durante a prova e bloqueio antes do início da prova.

---

## Technical approach

Implementar `ProblemAssetController` centralizando upload e entrega de imagens ligadas a `ProblemStatement`. Extrair ou reutilizar a verificação `mayReadStatement` / `authorizeProblemVisibility` para garantir um único ponto de verdade na regra de liberação de enunciados.

**Affected components:**

| File / Component | Change | Reason |
|-----------------|--------|--------|
| `app/Http/Controllers/ProblemAssetController.php` | new | Endpoint único de upload e entrega segura de imagens |
| `app/Http/Controllers/ProblemController.php` | modify | Reaproveitar/expor verificação de visibilidade sem duplicar regra |
| `routes/web.php` | modify | Registrar rotas `problem-assets.show` e `backend.problem-assets.store` |
| `tests/Feature/ProblemAssetTest.php` | new | Testes Feature de segurança, upload e pré-prova |

**Key decisions:**

| Decision | Alternative | Reason |
|----------|-------------|--------|
| Storage privado + controller autenticado | `public/storage` direto | Impede vazamento pré-prova por URL previsível e garante headers `CORP` |
| Apenas raster (`png/jpg/jpeg/gif/webp`) | Permitir `svg` bruto | Evita vetor de XSS via `<script>` embutido em SVG |

---

## Implementation steps

- Criar `ProblemAssetController` com `store()` e `show()`.
- Conectar verificação de visibilidade de `ProblemController` para assets vinculados a `Problem`.
- Registrar rotas em `routes/web.php`.
- Criar e rodar `tests/Feature/ProblemAssetTest.php`.

## Out of scope

- UI de upload no Polygon e renderização nas telas (Tasks 03 e 04).

## Done criteria

`php artisan test tests/Feature/ProblemAssetTest.php`, `composer analyse` e `./vendor/bin/pint --test` passam sem erros.
