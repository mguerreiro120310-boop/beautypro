# BeautyPro — Sistema Multi-Salão (SaaS)

Plataforma completa em **HTML, CSS, JavaScript, PHP e MySQL** desenvolvida para atender múltiplos salões de beleza de forma independente (multi-tenant por `salon_id` e URL amigável `/slug-do-salao`).

## Como executar

1. Certifique-se de que o **MySQL do XAMPP** esteja ativo (configurado em `config/config.php` na porta `3308`).
2. Para criar/resetar o banco `beautypro` com os salões demonstrativos:
   ```powershell
   C:\xampp\php\php.exe database/install.php
   ```
3. Inicie o servidor clicando duas vezes em `iniciar.bat` ou executando:
   ```powershell
   C:\xampp\php\php.exe -S localhost:8000 -t public public/index.php
   ```
4. Acesse **http://localhost:8000**.

*(Se preferir rodar via Apache do XAMPP, aponte um VirtualHost ou copie a pasta para `C:\xampp\htdocs\beautypro` apontando para `public/`).*

## Acessos de demonstração

| Perfil | Endereço | Login | Senha |
|---|---|---|---|
| **Vitrine da Plataforma** | `http://localhost:8000/` | — | — |
| **Controle Total (`/admin`)** | `http://localhost:8000/admin` | `super@beautypro.com` | `123456` |
| **Portal Geral do Profissional** | `http://localhost:8000/profissional` | `camila@beautypro.com` | `123456` |
| **Super-Admin (dono do sistema)** | `http://localhost:8000/plataforma` | `super@beautypro.com` | `123456` |
| **Site Salão 1 (BeautyPro)** | `http://localhost:8000/beautypro-studio` | — | — |
| **Área do Profissional (Salão 1)** | `http://localhost:8000/beautypro-studio/profissional` | `camila@beautypro.com` | `123456` |
| **Painel Admin Salão 1** | `http://localhost:8000/beautypro-studio/admin` | `admin@beautypro.com` | `123456` |
| **Área da Cliente Salão 1** | `http://localhost:8000/beautypro-studio/entrar` | `cliente@beautypro.com` | `123456` |
| **Site Salão 2 (Maison Lumière)** | `http://localhost:8000/maison-lumiere` | — | — |
| **Área do Profissional (Salão 2)** | `http://localhost:8000/maison-lumiere/profissional` | `helena@lumiere.com` | `123456` |
| **Painel Admin Salão 2** | `http://localhost:8000/maison-lumiere/admin` | `admin@lumiere.com` | `123456` |

## Funcionalidades implementadas

1. **Página inicial personalizável por salão**: nome, cores, logo, foto de capa, fotos do estabelecimento, apresentação da equipe, botão de WhatsApp e CTA de agendamento.
2. **Agendamento online em 4 etapas**: escolha de serviço → profissional (ou "Sem preferência") → data e horários livres calculados automaticamente sem conflito → confirmação.
3. **Serviços e preços**: catálogo agrupado por categoria (*Corte feminino, Escova, Manicure e pedicure, Coloração, Hidratação, Maquiagem* e qualquer outro cadastrado pelo salão).
4. **Painel administrativo do salão**:
   - Dashboard com indicadores e gráficos de 7 dias;
   - Agendamentos em **Lista** e em **Agenda visual por coluna de profissional**, além de criação manual;
   - Cadastro e histórico de clientes (visitas e total gasto);
   - Cadastro de serviços, preços e durações;
   - Gestão de profissionais, fotos, comissões, dias/horários de jornada e serviços que cada um realiza;
   - Relatório de faturamento por período, profissional (com cálculo de comissão), serviço, forma de pagamento e **exportação CSV**;
   - Configurações de identidade visual (seletor de cores com pré-visualização instantânea, galeria de fotos e horários).
5. **Área do cliente**: criação de conta, login, próximos horários, histórico, **cancelamento** e **remarcação online**.
6. **Super-Admin Multi-Salão (`/plataforma`)**: criação de novos salões em segundos já com catálogo inicial, ativação/suspensão e acesso rápido ao painel de qualquer unidade.


## Deploy no Render (via GitHub + Docker)

O projeto já inclui `Dockerfile`, `docker-entrypoint.sh` e `render.yaml`:

1. Crie um banco **MySQL** gratuito (ex.: **Aiven**, **Filess.io**, **TiDB Cloud** ou **FreeSQLDatabase**) e anote `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER` e `DB_PASS` (ou `MYSQL_URL`).
2. Envie este repositório para o **GitHub**.
3. No painel do **Render**, clique em **New → Web Service** (ou **Blueprint** usando `render.yaml`) e conecte o repositório do GitHub.
4. Preencha as variáveis de ambiente (`DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS` e `AUTO_INSTALL_DB=1`).
5. Ao subir, o container cria as tabelas e os dados iniciais automaticamente na primeira inicialização.
