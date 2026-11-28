# Remover o idioma Espanhol

**Slug:** `07-remove-spanish-locale`
**Status:** `done`
**Created:** 2026-11-25
**Reviewed:** 2026-11-25

---

## Context

A spec `docs/specs/397-interface-traduzivel.md` adicionou uma interface traduzível com pt_BR (idioma de origem, sem JSON) e es. Hoje existem:

- os catálogos `resources/lang/es.json` (Blade/PHP), `resources/lang/frontend/es.json` (Vue) e `resources/lang/es/*.php`;
- um seletor de idioma (`partials/locale-switcher.blade.php`);
- a rota `POST /locale`, o controller `LocaleController` e o middleware `SetLocale`, que lê `session('locale')`.

## Problem

O produto vai atender só pt_BR. Manter o espanhol exige traduzir cada string nova, mantém um seletor sem uso na interface e deixa testes que falham a cada texto novo sem tradução.

## Expected outcome

A interface existe só em Português. Não há seletor de idioma, e quem tinha escolhido espanhol numa sessão antiga passa a ver pt_BR sem erro.

## Acceptance criteria

- [ ] AC-1: O seletor de idioma não aparece na sidebar/rodapé (`layouts/app.blade.php`) nem na tela de login (`layouts/auth.blade.php`).
- [ ] AC-2: `POST /locale` não existe mais (404/405).
- [ ] AC-3: Uma sessão com `locale=es` gravado renderiza em pt_BR.
- [ ] AC-4: As strings `__()` e `t()` continuam funcionando (a chave em pt_BR é o próprio texto).
- [ ] AC-5: Nenhum arquivo `es` sobra em `resources/lang`, e `config('app.supported_locales')` é `['pt_BR' => 'Português']`.

---

## Technical approach

Apagar os catálogos es, o seletor, a rota, o controller e o middleware. Manter a infraestrutura de i18n (`__()`, `InterfaceLocale`, `i18n-catalog`, `i18n.js`) funcionando só com pt_BR, para que uma tradução futura seja só adicionar arquivos.

**Affected components:**

| File / Component | Change | Reason |
|-----------------|--------|--------|
| `resources/lang/es.json`, `resources/lang/frontend/es.json`, `resources/lang/es/` | delete | Catálogos de espanhol |
| `resources/views/partials/locale-switcher.blade.php` | delete | Seletor de idioma |
| `resources/views/layouts/app.blade.php` (~L320), `resources/views/layouts/auth.blade.php` (~L44) | modify | Remover `@include('partials.locale-switcher')` |
| `app/Http/Controllers/LocaleController.php` | delete | Rota de troca de idioma |
| `routes/web.php` (~L117, `locale.update`) | modify | Remover a rota |
| `app/Http/Middleware/SetLocale.php` + `bootstrap/app.php` (~L9, ~L97) | delete/modify | Sem idioma por sessão; o `APP_LOCALE` decide |
| `config/app.php` (~L98-109) | modify | `supported_locales` só com pt_BR |
| `tests/Feature/InterfaceLocaleTest.php` | delete | Inteiro sobre a troca para es |
| `tests/Unit/InterfaceStringsTest.php` | modify | Remover a cobertura e os placeholders do es; ajustar `supported_locales` e `frameworkFiles()` |
| `tests/Frontend/i18n.test.js` (~L11, ~L34) | modify | Não ler `frontend/es.json` |
| `docs/specs/397-interface-traduzivel.md` | modify | Nota: espanhol removido em 2026-11-25 |

**Key decisions:**

| Decision | Alternative | Reason |
|----------|-------------|--------|
| Manter `__()`/`t()` e `InterfaceLocale` | Arrancar todo o i18n e trocar por strings literais | Mudança enorme e sem ganho; a infraestrutura vazia não custa nada |
| Remover `SetLocale` | Mantê-lo lendo a sessão | Com um idioma só, ele só serviria para aplicar um `es` velho da sessão, que é exatamente o que não queremos |

---

## ⚠️ Pontos críticos

1. **Varredura antes de apagar:** `grep -rn "es\.json\|'es'\|\"es\"\|locale\.update\|SetLocale\|supported_locales\|locale-switcher"` em `app/ bootstrap/ config/ routes/ resources/ tests/ docs/`, incluindo `tests/Frontend/fixtures` e `tests/Frontend/preview-server.mjs`. Qualquer referência que sobrar quebra em runtime ou nos testes.
2. **`InterfaceLocale::frontendCatalog()`:** pt_BR não tem JSON. Garantir (e cobrir com teste) que, sem nenhum catálogo, ele devolve um catálogo vazio, e que o `i18n-catalog.blade.php` não quebra nos três layouts (`app`, `auth`, `errors/layout`).
3. **`InterfaceLocale::htmlLang()`:** tem que continuar devolvendo `pt-BR` para o `<html lang>` (acessibilidade).
4. **Testes que ficam:** os detectores de texto fixo em `InterfaceStringsTest` (~L313, ~L339, ~L351) continuam valendo. Só os testes ligados ao es saem; não apagar o arquivo inteiro.
5. **`en/*.php`:** são padrão do Laravel (validação/paginação) e não estão no seletor. Deixar como estão.
6. **Sessões antigas:** sem `SetLocale`, a chave `locale` na sessão é ignorada. Não é preciso migrar sessões; validar com um teste que grava `session(['locale' => 'es'])` e confere um texto em pt_BR.
7. **Strings em espanhol dentro de views/JS:** procurar textos literais em espanhol fora dos catálogos (não deve haver, mas conferir).

---

## Implementation steps

1. Rodar a varredura (ponto crítico 1) e anotar todas as ocorrências.
2. Remover os includes do seletor, depois o partial, a rota, o controller e o middleware.
3. Apagar os catálogos e ajustar `config/app.php`.
4. Ajustar e apagar os testes; acrescentar o teste da sessão antiga com `es`.
5. Atualizar a spec 397; rodar a suíte completa.

## Out of scope

- Remover as chamadas `__()` das views.
- Traduzir para outros idiomas.

## Done criteria

- `php artisan test`, `npm run test:frontend`, `npm run build`, `composer analyse` e `./vendor/bin/pint --test` (arquivos tocados) passam.
- `grep -rn "es.json\|locale-switcher\|SetLocale" app resources routes tests bootstrap config` não acha nada.
- Manual: login e sidebar sem seletor de idioma.
