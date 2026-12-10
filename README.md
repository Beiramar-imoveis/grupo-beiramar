# Site Grupo Beiramar

https://grupobeiramar.com.br

Site estático do Grupo Beiramar, publicado pela **Hostinger** a partir da branch `main`:
toda alteração aprovada (merge) na `main` vai para o ar automaticamente.

| Arquivo | Para que serve |
| --- | --- |
| `index.html` | Página inicial (todo o conteúdo do site). |
| `privacidade.html` | Política de Privacidade e Cookies (`/privacidade.html`). |
| `enviar.php` | Envia o formulário de contato por e-mail (ver abaixo). |
| `css/consentimento.css`, `js/consentimento.js` | Aviso de cookies; carrega Google Analytics e Microsoft Clarity só com consentimento. |
| `css/menu.css`, `js/menu.js` | Menu do celular e tablet (mesmo padrão do site da BRM Asset). |
| `imagens/` | Fotos, vídeo do topo e imagens dos empreendimentos. |
| `favicon.png`, `compartilhamento.jpg` | Ícone do site e imagem de prévia em redes sociais/WhatsApp. |

## Formulário de contato

O formulário "Fale com o Grupo" envia e-mail para **imobiliaria@grupobeiramar.com.br** por meio de
`enviar.php`, que usa o PHP da própria hospedagem (Hostinger), sem serviço de terceiros — o mesmo
modelo do site da BRM Asset.

- Assunto do e-mail: `[Site Grupo Beiramar] Novo contato — <assunto escolhido> — <nome>`.
- Destinatário e remetente ficam no topo de `enviar.php` (`DESTINO` e `REMETENTE`). O remetente precisa
  ser uma conta de e-mail existente do domínio `grupobeiramar.com.br`.
- "Responder" no e-mail recebido responde direto para quem preencheu o formulário.
- Proteções: campo isca contra robôs, aceita só envios do próprio site, valida nome e e-mail, impede
  injeção de cabeçalhos e limita a 5 envios a cada 10 minutos por visitante.
- Ao mudar as opções de "Sobre o que você quer falar?" no `index.html`, atualize a lista `ASSUNTOS`
  no `enviar.php`.
- Teste local: crie um script que só grave o e-mail num arquivo, por exemplo
  `printf '#!/bin/sh\ncat >> /tmp/email.eml\n' > /tmp/fakemail && chmod +x /tmp/fakemail`, e rode
  `php -d sendmail_path=/tmp/fakemail -S 127.0.0.1:8770` na pasta do repositório.

## Privacidade e cookies (LGPD)

- Ferramentas de análise só rodam com consentimento. Os códigos do Google Analytics e do Clarity ficam
  em `js/consentimento.js` (`GA_ID` e `CLARITY_ID`) — não cole os scripts delas no `<head>`.
- Ao incluir uma ferramenta nova, liste-a na tabela de cookies de `privacidade.html`.
- Quando o encarregado (DPO) for definido, inclua nome e e-mail na seção "Segurança e contato" de `privacidade.html`.

## Visualizar no computador

```sh
php -S 127.0.0.1:8770
```

e abra http://127.0.0.1:8770 (o formulário só envia com PHP; para ver as páginas, `python3 -m http.server` também serve).
