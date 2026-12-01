# Pipelead Form Action

## Descrição

O **Pipelead Form Action** é um plugin para o Elementor Pro que adiciona uma nova ação de submissão aos formulários, enviando os dados para um webhook do [Pipelead](https://pipelead.ai) — com **rastreamento de origem do lead** (first-touch) via cookie first-party.

## Instalação

1. Baixe a última release em [Releases](https://github.com/pipelead/elementor-form-action/releases).
2. No WordPress, vá em **Plugins > Adicionar novo > Enviar plugin**, selecione o `.zip` e ative.

## Uso

1. No editor do Elementor, adicione o widget **Form**.
2. Em **Actions After Submit**, adicione a ação **Pipelead Webhook**.
3. Informe a URL do endpoint do formulário (painel do Pipelead > **Formulários** > copiar endpoint), ex.: `https://app.pipelead.to/webhook/lead/abcdefgh123`.

## Rastreamento de origem (v0.1.0)

O plugin carrega um script leve em todas as páginas que grava um cookie first-party (`pipelead_trk`, 90 dias) com:

- **First-touch** — a primeira URL de entrada no site (com `utm_*`, `gclid`, `fbclid` etc.) e o primeiro referrer **externo**. Gravado uma vez, nunca sobrescrito.
- **Last non-direct touch** — o último acesso com origem identificável (referrer externo ou parâmetro de campanha na URL).

No submit, o plugin envia como origem o *last non-direct touch* (fallback: first-touch; sem cookie: página do submit). Assim a origem real sobrevive à navegação interna — antes, um visitante que clicava num anúncio e navegava até a página de contato chegava ao Pipelead como acesso "Direto".

Campos enviados no payload:

| Campo | Conteúdo |
|---|---|
| `current_uri` | URL do touch de origem (com gclid/utm preservados) |
| `referrer_uri` | Referrer externo do touch de origem |
| `page_uri` | Página onde o formulário foi preenchido |
| `first_touch_url` / `first_touch_referrer` / `first_touch_at` | First-touch completo |

Por rodar no navegador, a captura funciona mesmo com cache de página — a antiga captura via `$_SESSION` (que expirava em minutos e podia gravar referrer interno) foi removida.

## Debug no console

Em qualquer página do site com o plugin ativo, abra o console do navegador (F12) e digite:

```js
Pipelead.debug()
```

Mostra: se o plugin está rodando, o estado do cookie, first-touch e last touch capturados, os parâmetros de origem da URL atual e exatamente o que será enviado no próximo submit.

Outros comandos:

```js
Pipelead.data()            // dados crus do cookie
Pipelead.payloadPreview()  // o que o submit vai enviar
Pipelead.reset()           // limpa o cookie (para testar de novo)
Pipelead.version           // versão do plugin
```

## Changelog

### 0.1.0
- Rastreamento de origem via cookie first-party de 90 dias (first-touch + last non-direct touch), substituindo a captura por `$_SESSION`.
- Referrer interno nunca mais é gravado como origem.
- Novos campos no payload: `page_uri`, `first_touch_url`, `first_touch_referrer`, `first_touch_at`.
- Debug no console: `Pipelead.debug()`.

### 0.0.2
- Suporte ao pro-elements.

### 0.0.1
- Versão inicial.
