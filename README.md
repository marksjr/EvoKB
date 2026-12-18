# Evo KB — Base de Conhecimento Corporativa com IA

Base de conhecimento corporativa em **PHP 8+ / MySQL 8+** com busca unificada **FULLTEXT**, **RAG híbrido** (chunking + BM25 + embeddings opcionais), fluxo editorial com versionamento e revisão, formulários públicos protegidos, gestão de mídia, multi-idioma com tradução por IA e **assets 100% locais (zero CDN em runtime)**.

> **Foco de ambiente:** o Evo KB foi projetado principalmente para rodar em **servidores Linux** (VPS/dedicado, Apache/Nginx + PHP-FPM) ou **hospedagem compartilhada Linux** (cPanel, etc.). O suporte a ambientes Windows como WampServer/XAMPP é apenas para desenvolvimento local e não é o alvo principal de produção.

---

## 📸 Capturas de Tela

### 1. Home pública
![Home pública do Evo KB](1.png)

### 2. Dashboard administrativo
![Dashboard administrativo com métricas e alertas](2.png)

### 3. Gestão de idiomas
![Tela de gerenciamento de idiomas e traduções](3.png)

### 4. Editor de formulários com IA
![Editor de formulários com geração de estrutura por IA](4.png)

### 5. Editor de artigos
![Tela de criação de artigo com editor Summernote e botões de IA](5.png)

### 6. Configurações — Controle de acesso e privacidade
![Configurações de acesso, privacidade e login com Google](6.png)

### 7. Configurações — Manutenção, mídia e IA/RAG
![Configurações de manutenção, mídia e integração de IA/RAG](7.png)

### 8. Configurações — E-mail/SMTP e redes sociais
![Configurações de envio de e-mail e redes sociais](8.png)

### 9. Configurações — API e integrações
![Configurações de API Secret e documentação rápida da API externa](9.png)

### 10. Configurações — Cookies e privacidade
![Configurações de banner de cookies LGPD, GDPR e CCPA](10.png)

---

## ✨ Funcionalidades

### Portal Público

- **Home personalizada** com saudação ao visitante, busca unificada, filtro por categoria, grade de categorias com artigos mais vistos e artigos recentes.
- **Busca unificada** em artigos e páginas com `FULLTEXT` (MySQL `MATCH ... AGAINST`), fallback automático para `LIKE`, filtros por categoria/tag, paginação e *live search* (`/api/search`).
- **Busca com IA (RAG)** (`/api/ai-search`):
  - Recuperação híbrida: BM25/FULLTEXT local + embeddings vetoriais opcionais (Gemini `text-embedding-004` ou OpenAI `text-embedding-3-small`).
  - Resposta gerada exclusivamente a partir dos trechos da base, com citação das fontes.
  - Cache de respostas por 1 hora, fallback local quando a IA está desabilitada/sem chave, métricas de latência/custo e feedback do usuário.
  - Rate limiting e *lock* para evitar chamadas simultâneas.
- **Leitura de artigos**:
  - Contador de visualizações, tempo de leitura, índice (TOC), artigos relacionados e tags.
  - Copiar link, imprimir e **exportar PDF** (`/export-pdf`).
  - Feedback "Este artigo foi útil?" (like/dislike).
  - Comentários (quando habilitados), com respostas e moderação.
  - Anexos vinculados ao artigo.
  - Artigos privados visíveis apenas para editores/administradores.
- **Páginas dinâmicas** com três tipos:
  - **Conteúdo normal** (editor WYSIWYG Summernote).
  - **Lista de links** (categorias com botões, ícones, URL e destino `_self`/`_blank`, ordenáveis por drag-and-drop).
  - **Accordion / FAQ** (categorias e perguntas expansíveis, ordenáveis).
- **Formulários públicos** (`/form/{slug}`):
  - Builder dinâmico com campos de texto curto, parágrafo, e-mail, data, hora, data/hora, lista suspensa, múltipla escolha, caixas de seleção, confirmação, upload único e múltiplos arquivos.
  - Máscaras de entrada, campo obrigatório, descrição e categorias de formulário.
  - Opções: exigir login, limitar a 1 resposta por conta, e-mails de notificação por envio.
  - Cota diária de uploads e validação de extensões/tamanho.
- **Links Rápidos** (`/quick-links`): cada usuário gerencia seus próprios atalhos e campos personalizados (inclusive com valores ocultos/senha e cópia rápida).
- **Perfil do usuário** (`/auth/profile`):
  - Dados pessoais, foto com recorte/zoom/rotação (CropperJS), alteração de senha com validação de força.
  - Aba "Meus Resultados" vinculada ao `external_id`/matrícula do usuário, exibindo dados enviados por sistemas externos.
- **Autenticação**:
  - Login por e-mail ou usuário, registro público opcional, recuperação e redefinição de senha, verificação de e-mail.
  - Login com **Google OAuth** e vínculo de conta Google.
  - Bloqueio progressivo após tentativas falhas de login, rate limiting por IP, regeneração de sessão e CSRF.
- **Multi-idioma**: Português (PT), English (EN), Español (ES) e novos idiomas cadastráveis; tradução em lote por IA.
- **LGPD/Privacidade**: página `/privacidade` (e `/privacy`), banner de consentimento de cookies (LGPD, GDPR ou CCPA), `sitemap.xml` e política de retenção de logs.

### Painel Administrativo

Acesso por níveis:

- **Admin**: acesso total, incluindo configurações do sistema, aprovação de artigos, usuários, logs, API e atualizações.
- **Editor**: acesso ao painel conforme permissões granulares (artigos, páginas, formulários, respostas, categorias, mídia, menus, traduções, comentários).
- **Usuário**: portal público, perfil, links rápidos, comentários e formulários permitidos.

Módulos disponíveis:

- **Dashboard**:
  - Cards de artigos, leituras, usuários, feedbacks, comentários e armazenamento.
  - Taxa de aprovação, eficiência de busca, usuários online e alertas críticos de segurança (ex.: senha padrão `admin`).
  - Gráfico de engajamento semanal (acessos × buscas), atividade recente, artigos mais vistos, artigos obsoletos/baixa avaliação e *gaps* de conhecimento (buscas sem resultado).
- **Artigos**:
  - CRUD completo com editor **Summernote**, upload de imagens e sanitização HTML com HTMLPurifier.
  - **Geração de conteúdo com IA**: cria título, conteúdo, tags e resumo a partir de um prompt.
  - Botões de **Sugerir Tags (IA)** e **Gerar Resumo (IA)**.
  - Status: Publicado, Rascunho, Revisão Pendente e Privado.
  - Slug amigável gerado automaticamente, tags, resumo, categoria e anexos múltiplos (bloqueio de `.php/.svg/.html`).
  - **Versionamento**: histórico de versões e restauração de conteúdo anterior.
  - **Fluxo editorial**: aprovação obrigatória para editores (configurável) e fila de revisão para administradores aprovarem/rejeitarem.
  - Indexação automática no RAG ao publicar.
- **Páginas**: cadastro/edição dos três tipos (conteúdo, links, FAQ accordion), com geração de conteúdo por IA e ordenação dos itens.
- **Formulários**:
  - Criação/edição de formulários com **geração de estrutura por IA** a partir de descrição textual.
  - Categorias de formulários, configurações de login/1 resposta/e-mails de notificação.
  - Gestão de **respostas recebidas** com status (Pendente, Em Tratamento, Finalizado), visualização, download de anexos, exclusão, exportação **CSV** e filtros.
- **Categorias**: CRUD de categorias de artigos.
- **Usuários**: CRUD, níveis de acesso, permissões granulares de editor, status ativo/inativo, vínculo de `external_id` (matrícula), foto/avatar.
- **Comentários**: listagem e moderação de comentários com respostas.
- **Media Center / Gerenciador de Arquivos**:
  - Upload múltiplo, criação/exclusão de pastas, busca, preview, cópia de URL, identificação de arquivos órfãos e exclusão em lote.
  - Limites configuráveis de tamanho máximo, extensões permitidas e cota diária de formulários.
- **Menu Designer**: gerenciamento drag-and-drop dos menus de topo (navbar) e rodapé (footer), com submenus, links para páginas e sincronização.
- **Idiomas e Traduções**:
  - Gestão de idiomas, definição do idioma padrão, edição de chaves e geração de cache em `/lang/`.
  - Tradução automática em lote de chaves pendentes com IA.
- **Logs e Auditoria**:
  - **Logs do Sistema**: rastreamento de logins, criações, alterações, exclusões, IP e detalhes.
  - **Logs da API**: histórico de requisições externas recebidas, status, payload e IP.
- **Configurações do Sistema**:
  - **Geral/Branding**: nome do site, slogan, logo (texto, upload ou URL), favicon, formato de data, descrição do rodapé, cor primária, e-mail/redes de suporte.
  - **Acesso/Privacidade**: registro público, verificação de e-mail, exigir login para ver artigos, aprovação de editores, edição de nome completo, comentários e credenciais Google OAuth.
  - **Manutenção & Mídia**: tamanho máximo de upload, retenção de logs e cota diária de uploads de formulários, formatos permitidos.
  - **IA & RAG**: ativar busca com IA, provedor principal, chave e modelo por provedor.
  - **E-mail/SMTP**: métodos `PHP Mail`, `SMTP`, `Resend (API)` e `FormSubmit.co`, remetente, host/porta/usuário/senha e chave Resend.
  - **Redes Sociais**: cadastro de redes com URL e ícone automático.
  - **API & Integrações**: visualização/cópia do `API Secret` e documentação rápida.
  - **Cookies & Privacidade**: ativar banner, escolher legislação (LGPD, GDPR ou CCPA), URL da política, dias de expiração e preview do banner.
- **Atualizações do sistema**:
  - Verificação de manifesto remoto assinado digitalmente (RSA-SHA256 fail-closed).
  - Download e instalação com backup automático, rollback para versão anterior, upload manual de pacote `.zip`, histórico de atualizações e bloqueio de execuções simultâneas.
  - Migrations SQL em updates permanecem desabilitadas por padrão.

### IA e Provedores Suportados

O Evo KB integra com múltiplos provedores, configuráveis individualmente (chave + modelo):

| Provedor | Chave de configuração | Uso |
|---|---|---|
| Google Gemini | `gemini` | Conteúdo, resumo, tags, tradução, RAG e embeddings |
| OpenAI (GPT) | `openai` | Conteúdo, resumo, tags, tradução, RAG e embeddings |
| Anthropic Claude | `anthropic` | Conteúdo, resumo, tags, tradução, RAG |
| Groq | `groq` | Conteúdo, resumo, tags, tradução, RAG |
| OpenRouter | `openrouter` | Conteúdo, resumo, tags, tradução, RAG |
| xAI Grok | `grok` | Conteúdo, resumo, tags, tradução, RAG |
| DeepSeek | `deepseek` | Conteúdo, resumo, tags, tradução, RAG |
| Ollama Cloud | `ollama` | Conteúdo, resumo, tags, tradução, RAG |

Recursos de proteção/custo:

- **Circuit Breaker** por provedor para evitar chamadas repetidas quando o provedor está fora do ar.
- **Fallback local** na busca RAG quando a IA está desabilitada, sem chave ou com falha.
- **Cache** de respostas de IA e rate limiting por IP.
- **Feedback da resposta IA** (`/api/ai-feedback`) e métricas de uso/custo estimado.
- Reindexação de chunks/embeddings via CLI (`scripts/reindex_rag.php`).

### API Externa e Integrações

- **Endpoint externo:** `POST /api/external-data` (compatível também com `/api/external_data.php`).
- **Autenticação:** header `X-API-KEY` com o segredo gerado na instalação/Configurações → API & Integrações.
- **Limites:** payload máximo de 2 MB, rate limit por IP e por chave, até 500 itens por lote, até 100 chaves por item e 10 KB por valor.
- **Modos:**
  - **Único:** `{ "external_id": "1234", "data": { ... } }`
  - **Lote:** `{ "batch": [ { "external_id": "EMP-001", "data": { ... } }, ... ] }`
  - **`merge`:** booleano opcional. Sem `merge` (padrão), substitui os dados anteriores do `external_id`; com `"merge": true`, adiciona/atualiza preservando chaves antigas.
- Os dados ficam disponíveis no perfil do usuário vinculado ao `external_id` (aba "Meus Resultados") e são registrados em **Logs da API**.
- Exemplo completo em [`docs/exemplo_envio_api.php`](docs/exemplo_envio_api.php).

Exemplo com `curl`:

```bash
curl -X POST https://kb.seudominio.com/api/external-data \
  -H "Content-Type: application/json" \
  -H "X-API-KEY: SUA_CHAVE_AQUI" \
  -d '{
    "external_id": "12345",
    "data": {
      "Vendas": "R$ 5000",
      "Meta": "100%"
    }
  }'
```

**Endpoints internos da aplicação:**

| Método | Endpoint | Descrição |
|---|---|---|
| GET | `/api/search?q=` | Busca rápida (artigos + páginas) |
| GET | `/api/ai-search?q=` | Busca com IA/RAG e citação de fontes |
| POST | `/api/generate-summary` | Gera resumo de conteúdo (editor/admin) |
| POST | `/api/suggest-tags` | Sugere tags (editor/admin) |
| POST | `/api/generate-content` | Gera artigo completo (editor/admin) |
| POST | `/api/generate-form` | Gera estrutura de formulário por IA (editor/admin) |
| POST | `/api/translate-ai` | Tradução em lote por IA (editor/admin) |
| POST | `/api/upload-image` | Upload de imagem do editor (editor/admin) |
| POST | `/api/feedback` | Feedback like/dislike de artigo |
| POST | `/api/ai-feedback` | Feedback de resposta da IA |
| POST | `/api/comments/save` | Salva comentário |
| POST | `/api/comments/delete` | Exclui comentário |
| POST | `/api/menus/reorder` | Reordena menus (editor/admin) |
| POST | `/api/pages/reorder` | Reordena itens de página (editor/admin) |
| POST | `/api/track-click` | Registra cliques em links rápidos |

### Segurança e LGPD

- **CSRF** em formulários e ações administrativas; validação de sessão e regeneração de ID no login.
- **Senhas** com `password_hash`, política de senha forte no cadastro/alteração e bloqueio progressivo após tentativas falhas.
- **Rate limiting** em login, registro, API de busca, busca IA e API externa.
- **Sanitização HTML** com HTMLPurifier e validação de URLs/links; proteção contra XSS.
- **Uploads** com validação de tipo/tamanho, extensões bloqueadas e `.htaccess` de proteção em `uploads/` e `storage/`.
- **Cabeçalhos de segurança**: CSP (com opção de nonce estrito via `CSP_STRICT_NONCE`), HSTS quando `APP_HTTPS=true`, cookies `Secure`/`HttpOnly`/`SameSite`.
- **`.htaccess`** bloqueia acesso HTTP a `config/`, `logs/`, `storage/`, `scripts/`, `tests/`, `vendor/`, `node_modules/`, `.git/`, `docs/`, `migrations/`, arquivos `.env`, `.sql`, `.md`, `.log`, `.zip`, etc.
- **Auditoria**: logs de ações administrativas, logins e requisições da API.
- **LGPD**: página de política de privacidade, banner de cookies com consentimento (LGPD/GDPR/CCPA), retenção configurável de logs e expurgo automatizado via cron.
- **Monitoramento**: healthcheck `/health`, integração opcional com Sentry (Envelope API, sem dependências) e webhook para erros.
- **Atualizações seguras**: manifesto assinado RSA-SHA256, validação de URL remota, backup automático e rollback.

---

## 🧱 Stack e Arquitetura

- **Backend:** PHP 8+ (Docker usa PHP 8.3), PDO MySQL, arquitetura MVC própria (`core/`, `src/Controllers`, `src/Models`, `src/Services`, `src/Middleware`), front controller em `public/index.php`.
- **Banco:** MySQL 8+ ou MariaDB 10.5+ (`utf8mb4`) com migrations versionadas em `migrations/`.
- **Frontend:** Tailwind CSS compilado localmente, JavaScript local (jQuery, Summernote, Lucide, FontAwesome, Chart.js, SortableJS, CropperJS) — **sem CDN em runtime**.
- **Qualidade:** PHPUnit, PHPStan, lint de sintaxe PHP e GitHub Actions CI (`.github/workflows/ci.yml`).
- **Infra:** Dockerfile multi-stage (Node + Composer + PHP Apache), `docker/entrypoint.sh`, compatível com Easypanel/cPanel.

### Estrutura de pastas (principais)

```text
.
├── admin/                  # Páginas administrativas legadas (settings, file manager, logs, etc.)
├── api/                    # Endpoint legado da API externa
├── assets/                 # CSS compilado e bibliotecas locais em assets/vendor
├── auth/                   # Fluxos de autenticação/perfil
├── config/                 # Configuração, env loader, banco (config.local.php é ignorado no Git)
├── core/                   # Router, Controller, View, Database
├── docker/                 # Configuração Apache/PHP e entrypoint
├── docs/                   # Manual HTML e exemplo de integração da API
├── install/                # Instalador web + install.sql
├── lang/                   # Arquivos de tradução (pt, en, es)
├── migrations/             # Migrations SQL versionadas
├── public/index.php        # Front controller
├── routes/                 # Definição de rotas web/api
├── scripts/                # CLI: migrate, reindex_rag, backup, restore, auto_install, build_release, etc.
├── src/                    # Controllers, Models, Services, Middleware
├── storage/                # Cache, backups, uploads privados, temp/releases (gitignored)
├── tests/                  # Testes PHPUnit
├── uploads/                # Uploads públicos (gitignored)
├── vendor/                 # Dependências Composer (gitignored)
├── views/                  # Views do portal e do painel
├── 1.png ... 10.png        # Capturas de tela usadas neste README
└── Dockerfile
```

---

## 1. Requisitos de Ambiente

- **PHP:** `>= 8.0` (recomendado `8.2` ou `8.4`)
- **Extensões PHP obrigatórias:** `pdo`, `pdo_mysql`, `curl`, `json`, `mbstring`, `openssl`, `fileinfo`, `zip`, `dom`, `xml`
- **Extensões PHP recomendadas/opcionais:** `gd` (manipulação de imagens/avatares — incluída na imagem Docker)
- **Banco de Dados:** MySQL `8.0+` ou MariaDB `10.5+` (`utf8mb4`)
- **Servidor Web:** Apache 2.4 (`mod_rewrite`, `mod_headers`, `mod_deflate`, `mod_expires`) ou Nginx + PHP-FPM em **Linux** (servidor próprio ou hospedagem compartilhada), com **HTTPS/TLS** obrigatório em produção. WampServer/XAMPP são suportados apenas para desenvolvimento local.
- **Ferramentas de build (CI / pré-deploy):** Composer `2.x`, Node.js `20+`
- **Permissões de escrita:** `config/`, `uploads/`, `storage/`, `logs/`, `install.lock` e `.htaccess` (ajuste de `RewriteBase` pelo instalador)

---

## 2. Variáveis de Ambiente

Consulte o modelo completo em `.env.example`. Em produção (`APP_ENV=production`), a aplicação **aborta o boot** com HTTP `503` caso `DB_USER` ou `DB_PASS` não estejam definidos (ou em `config/config.local.php`). Em ambiente local WAMP/XAMPP sem `config/config.local.php`, defina `APP_ENV=development`.

As variáveis podem ser definidas no ambiente do servidor/container (têm precedência) ou em um arquivo `.env` na raiz (não versionado).

| Variável | Obrigatória | Descrição |
|---|---|---|
| `APP_ENV` | Sim | `production` (padrão) ou `development` |
| `APP_URL` | Recomendada | URL canônica da aplicação (ex.: `https://kb.empresa.com`) |
| `APP_HTTPS` | Recomendada | `true` quando atrás de proxy reverso/CDN com TLS (ativa HSTS + cookie `Secure`) |
| `APP_LOG_FILE` | Recomendada | Caminho absoluto fora do webroot para `php_errors.log` (ex.: `/var/log/evokb/php_errors.log`) |
| `TRUST_PROXY_PRIVATE_NET` | Opcional | `true` para confiar em `X-Forwarded-Proto` de proxy em rede privada (Docker/Easypanel) |
| `TRUSTED_PROXIES` | Opcional | Lista de IPs de proxy confiáveis separados por vírgula |
| `AUTO_MIGRATE` | Opcional | `true` para rodar `php scripts/migrate.php` automaticamente no boot do container |
| `ADMIN_USER` | Opcional | Usuário admin criado no primeiro boot (instalação zero-touch) |
| `ADMIN_EMAIL` | Opcional | E-mail do admin criado no primeiro boot |
| `ADMIN_PASS` | Opcional | Senha do admin criado no primeiro boot (mínimo 8 caracteres) |
| `DB_HOST` | Sim | Host do MySQL |
| `DB_NAME` | Sim | Nome do banco de dados |
| `DB_USER` | Sim | Usuário do banco (nunca `root` em produção) |
| `DB_PASS` | Sim | Senha forte do banco |
| `GOOGLE_REDIRECT_URI` | Opcional | URI fixa de callback OAuth Google (ex.: `https://kb.empresa.com/auth/google-callback`) |
| `UPDATE_MANIFEST_PUBLIC_KEY` | Opcional | Chave pública PEM RSA-SHA256 para validação de manifesto de updates (fail-closed se vazia) |
| `SENTRY_DSN` | Opcional | DSN do Sentry (envio via Sentry Envelope API sem dependências, com scrubbing automático de segredos) |
| `ERROR_WEBHOOK_URL` | Opcional | Webhook HTTPS JSON para alertas de exceções/erros fatais (Slack, Discord, PagerDuty ou coletor interno) |
| `CSP_STRICT_NONCE` | Opcional | `true` para ativar `script-src 'self' 'nonce-...'` estrito por requisição |

---

## 3. Instalação

### 3.1 Opção A — Desenvolvimento local (WAMP / XAMPP / Apache) com instalador web

> Para **produção**, prefira a Opção B (Docker/Easypanel) ou uma hospedagem/servidor Linux com Apache/Nginx + PHP-FPM. Use WAMP/XAMPP apenas para testar localmente.

1. Copie o projeto para o diretório web (ex.: `C:\wamp64\www\base` ou `htdocs/base`) e ative `mod_rewrite` no Apache.
2. Instale dependências e compile assets (se ainda não existirem):

```bash
composer install --no-dev --optimize-autoloader --no-interaction
npm ci --ignore-scripts --no-audit --no-fund
npm run build
```

3. Acesse `http://localhost/base/install/` no navegador.
   - O instalador verifica requisitos e solicita **dados do banco** (host, nome, usuário, senha) e **conta de administrador** (usuário, e-mail e senha com pelo menos 8 caracteres).
   - Pode criar o banco automaticamente caso o usuário tenha permissão; caso contrário, crie o banco vazio antes com `utf8mb4_unicode_ci`.
4. Ao concluir, o instalador:
   - Importa `install/install.sql` e aplica todas as `migrations/*.sql`.
   - Gera um `api_secret` único (64 hex) para a API externa.
   - Cria o usuário administrador.
   - Grava `config/config.local.php` (quando não gerenciado por variáveis de ambiente).
   - Cria `install.lock` com metadados/versão.
   - Ajusta `RewriteBase` no `.htaccess`.
   - Remove a pasta `install/` automaticamente (se falhar, remova-a manualmente via SSH/FTP e **mantenha** `install.lock`).
5. Acesse a aplicação e faça login com o admin criado.
6. (Opcional) Rode as migrations e a indexação inicial do RAG:

```bash
php scripts/migrate.php --status
php scripts/migrate.php
php scripts/reindex_rag.php
```

> **Instalação manual alternativa (CLI):** crie o banco, importe `install/install.sql`, rode `php scripts/migrate.php`, crie o admin via `install/` ou SQL e defina as variáveis de ambiente/`config/config.local.php`.

### 3.2 Opção B — Docker / Easypanel (recomendado em produção)

O repositório inclui `Dockerfile` multi-stage (Node + Composer `--no-dev` + PHP 8.3 Apache), `.dockerignore` e `docker/entrypoint.sh` prontos para o Easypanel sem conflitar com WAMP ou cPanel:

1. **Criar serviço App no Easypanel** apontando para o repositório Git (Build Method: **Dockerfile**; Porta: **80**).
2. **Criar serviço MySQL 8** no mesmo projeto (ex.: host interno `evokb-mysql`).
3. **Variáveis de ambiente (aba Environment no Easypanel):**

```env
APP_ENV=production
APP_HTTPS=true
APP_URL=https://kb.seudominio.com
TRUST_PROXY_PRIVATE_NET=true
APP_LOG_FILE=/proc/self/fd/2
DB_HOST=evokb-mysql
DB_NAME=evokb
DB_USER=evokb_user
DB_PASS=sua_senha_forte_aqui
# Opcional — instalação 100% automática no 1º boot (sem passar pelo navegador):
ADMIN_USER=admin
ADMIN_EMAIL=admin@seudominio.com
ADMIN_PASS=SuaSenhaForte!123
GOOGLE_REDIRECT_URI=https://kb.seudominio.com/auth/google-callback
AUTO_MIGRATE=true
```

*(Se não informar `ADMIN_EMAIL`/`ADMIN_PASS`, ao acessar o domínio pela primeira vez o sistema redireciona automaticamente para `/install/` já com o banco pré-preenchido. Assim que a instalação conclui — ou em qualquer redeploy quando o banco já possui usuários — o `install.lock` trava `/install/` automaticamente com HTTP 403.)*

4. **Volumes persistentes (aba Storage / Mounts):**
   - `/var/www/html/uploads` → volume `evokb-uploads`
   - `/var/www/html/storage/private_uploads` → volume `evokb-private-uploads`

   *(O `docker/entrypoint.sh` recria automaticamente `uploads/.htaccess` e permissões `www-data` mesmo em volumes novos vazios.)*

5. **Healthcheck:** `/health` na porta `80` (já definido no `Dockerfile`).
6. **Indexação inicial do RAG (opcional, após cadastrar artigos):** `php scripts/reindex_rag.php`.
7. **Tarefas agendadas:** usar cron no host/Easypanel (ou container worker) executando `php scripts/process_email_queue.php`, `php scripts/purge_logs.php` e `php scripts/backup.php`.

### 3.3 Build de Produção e Empacotamento

```bash
composer install --no-dev --optimize-autoloader --no-interaction
npm ci --ignore-scripts --no-audit --no-fund
npm run build
```

O comando `npm run build` compila o Tailwind em `assets/css/app.css` e copia as bibliotecas locais (Lucide, FontAwesome, jQuery, Summernote, Chart.js, SortableJS, CropperJS) para `assets/vendor/`.

Nunca suba pastas de desenvolvimento (`install/`, `.agent/`, `.claude/`, `skills-unificadas/`, `docs/`, `tests/`, `node_modules/`, `*.md`) para o servidor de produção. Gere o artefato limpo com:

```bash
php scripts/build_release.php --version=1.1.0 --download-url="https://updates.empresa.com/evokb-1.1.0.zip" --sign-key="/segredos/release_private.pem"
```

### 3.4 Migrations Versionadas

```bash
# Ver status
php scripts/migrate.php --status

# Aplicar migrations pendentes (FULLTEXT, RAG chunks/metrics, email_queue, form quotas)
php scripts/migrate.php
```

### 3.5 Reindexação do RAG

```bash
# Somente chunking + FULLTEXT/BM25 local (zero custo de API)
php scripts/reindex_rag.php

# Chunking + embeddings via API do provedor configurado (Gemini/OpenAI)
php scripts/reindex_rag.php --embeddings
```

---

## 4. Configuração Pós-instalação

1. **Admin → Configurações → Geral**: nome do site, slogan, logo, favicon e branding.
2. **Admin → Configurações → Acesso**: registro público, verificação de e-mail, exigir login para artigos, comentários, aprovação de editores e Google OAuth.
3. **Admin → Configurações → IA**: escolha o provedor principal, informe chave e modelo; ative a busca com IA (RAG).
4. **Admin → Configurações → E-mail/SMTP**: configure SMTP, Resend ou PHP Mail para recuperação de senha, verificação e notificações de formulários.
5. **Admin → Configurações → Cookies & Privacidade**: ative o banner, escolha a legislação e informe a URL da política de privacidade.
6. **Admin → Configurações → API & Integrações**: copie o `API Secret` para integrações externas.
7. **Admin → Categorias / Páginas / Menus**: monte a estrutura inicial do portal.
8. **Google Login (opcional):** crie credenciais OAuth em `console.cloud.google.com` com redirect URI `https://seudominio.com/auth/google-callback` e preencha Client ID/Secret em Configurações → Acesso (ou `GOOGLE_REDIRECT_URI`).
9. **Cron:** configure as rotinas da seção 5.

---

## 5. Rotinas Agendadas (Cron)

```cron
# Processar fila assíncrona de e-mails a cada 2 minutos
*/2 * * * * php /var/www/evokb/scripts/process_email_queue.php --limit=30 >> /var/log/evokb/cron_mail.log 2>&1

# Expurgo LGPD de logs + rotação de php_errors.log + alerta CRITICAL (03:00 diário)
0 3 * * * php /var/www/evokb/scripts/purge_logs.php >> /var/log/evokb/cron_purge.log 2>&1

# Backup diário de banco + uploads públicos e privados (02:00 diário, retenção 14 dias)
0 2 * * * php /var/www/evokb/scripts/backup.php --dest=/var/backups/evokb --retain=14 >> /var/log/evokb/cron_backup.log 2>&1
```

### Restauração de Backup (testar periodicamente em staging)

```bash
php scripts/restore.php --file=/var/backups/evokb/backup_YYYYMMDD_HHMMSS.zip --confirm
```

### Scripts CLI disponíveis

| Script | Função |
|---|---|
| `scripts/migrate.php` | Aplica/verifica migrations versionadas (`--status`) |
| `scripts/reindex_rag.php` | Reindexa chunks/embeddings do RAG (`--embeddings` opcional) |
| `scripts/process_email_queue.php` | Processa fila de e-mails (`--limit=N`) |
| `scripts/purge_logs.php` | Expurgo LGPD de logs, rotação e alerta crítico |
| `scripts/backup.php` | Backup de banco + uploads (`--dest`, `--retain`) |
| `scripts/restore.php` | Restaura backup (`--file`, `--confirm`) |
| `scripts/auto_install.php` | Bootstrap de instalação/trava no boot Docker (`install.lock`) |
| `scripts/build_release.php` | Gera pacote ZIP limpo de release assinado |
| `scripts/lint_all.php` | Lint de sintaxe de todos os arquivos PHP |
| `scripts/copy_vendor_assets.mjs` | Copia bibliotecas locais para `assets/vendor` |

---

## 6. Rotação de Segredos e Assinatura de Updates

1. **API Externa (`api_secret`):** gere uma chave de 64 hex (`php -r "echo bin2hex(random_bytes(32));"`) e atualize em **Admin → Configurações → API**. O segredo default antigo é rejeitado automaticamente com HTTP `403`.
2. **Assinatura de Manifestos de Update (fail-closed):**

```bash
openssl genpkey -algorithm RSA -out release_private.pem -pkeyopt rsa_keygen_bits:2048
openssl rsa -pubout -in release_private.pem -out release_public.pem
```

Configure o conteúdo de `release_public.pem` na variável `UPDATE_MANIFEST_PUBLIC_KEY` (ou em `configuracoes.update_manifest_public_key`). Sem chave pública configurada, atualizações remotas são rejeitadas automaticamente.

3. **Migrations SQL em updates:** permanecem desabilitadas por padrão (`update_allow_sql_migrations = 0`). Prefira sempre `php scripts/migrate.php` sob controle do DBA.

**Manifesto esperado (exemplo):**

```json
{
  "version": "1.1.0",
  "changelog": "Descrição das mudanças",
  "released_at": "2026-12-18",
  "download_url": "https://updates.empresa.com/evokb-1.1.0.zip",
  "signature": "<assinatura RSA-SHA256 base64 do manifesto>"
}
```

---

## 7. Healthcheck e Observabilidade

- **Endpoint:** `GET /health`
- **Resposta saudável (`200`):** `{"status":"ok","checks":{"db":"ok","php":"ok","version":"...","disk_free_mb":...}}`
- **Resposta degradada (`503`):** `{"status":"degraded",...}` (sem vazamento de credenciais ou stack trace)
- **Política de Privacidade / LGPD:** acessível em `/privacidade` e `/privacy`.
- **Sentry / Webhook:** configuráveis via `SENTRY_DSN` e `ERROR_WEBHOOK_URL` para monitoramento externo de erros.

---

## 8. Testes, Qualidade e CI

```bash
php scripts/lint_all.php
vendor/bin/phpunit
vendor/bin/phpstan analyse --memory-limit=512M
```

O workflow [`.github/workflows/ci.yml`](.github/workflows/ci.yml) executa em `push`/`pull_request` para `main` e `develop`:

- `composer validate --strict`, `composer install` e `composer audit`
- Lint de sintaxe PHP (`scripts/lint_all.php`)
- Suíte PHPUnit (testes de segurança, busca/RAG, circuit breaker, env/proxy, monitoramento de erros, contratos de segurança e updates)
- PHPStan (`--memory-limit=512M`)
- Build dos assets locais (`npm ci` + `npm run build`) e verificação dos artefatos gerados

Testes disponíveis em `tests/`:

- `AICircuitBreakerTest.php`
- `EnvLoaderAndProxyTest.php`
- `ErrorMonitorServiceTest.php`
- `SanitizationAndSecurityTest.php`
- `SearchAndRagServiceTest.php`
- `StaticSecurityContractsTest.php`
- `UpdateSecurityServiceTest.php`

---

## 9. Documentação Adicional

- **Manual do usuário (HTML):** [`docs/documentacao.html`](docs/documentacao.html)
- **Exemplo de integração da API externa:** [`docs/exemplo_envio_api.php`](docs/exemplo_envio_api.php)
- **Template de variáveis de ambiente:** [`.env.example`](.env.example)

---

## 10. Observações Importantes

- Nunca versione `.env`, `config/config.local.php`, `install.lock`, backups, logs ou uploads de usuários — já cobertos pelo `.gitignore`.
- Em produção use HTTPS/TLS, credenciais fortes e banco separado com usuário dedicado.
- Após a instalação, confirme que a pasta `install/` foi removida e que `install.lock` existe.
- Faça backup periódico do banco e dos diretórios `uploads/` e `storage/private_uploads/`.
