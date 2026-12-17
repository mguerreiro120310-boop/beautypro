# BeautyPro — Sistema Multi-Salão (PHP & MySQL)

Plataforma completa em **HTML, CSS, JavaScript, PHP e MySQL** organizada integralmente na **pasta raiz** com nomes em português para facilitar manutenção e diagnóstico, mantendo **apenas `assets/` e `uploads/` como subpastas**.

## Estrutura de Arquivos na Raiz

### Pastas permitidas
- `assets/` — folhas de estilo (`css/site.css`, `css/admin.css`), scripts (`js/site.js`, `js/admin.js`) e ícone (`icon.svg`)
- `uploads/` — fotos enviadas por salões, profissionais e clientes

### Os 5 PHPs Base do Sistema
- `index.php` — página inicial e roteador principal do site
- `conexao.php` — conexão central PDO com o banco de dados MySQL (`db()`, `q()`, `one()`, `all()`)
- `login.php` — tela e processamento unificado de login (Cliente, Profissional, Admin do Salão e Admin Geral)
- `dashboard.php` — painel autenticado central com indicadores, atalhos e agendamentos do usuário conectado
- `logout.php` — encerramento seguro da sessão do usuário

### Módulos Complementares de Configuração e Banco
- `php_configuracao.php` — credenciais do banco MySQL e variáveis de ambiente
- `php_funcoes_gerais.php` — conexão PDO, sessão verificada única, temas visuais e mapa de telas (`MAPA_TELAS`)
- `php_regras_agendamento.php` — cálculo de horários livres, pausas e criação segura de agendamentos
- `php_pesquisa_inteligente.php` — busca inteligente por serviços, sinônimos e faixa de preço
- `php_instalador_banco_dados.php` — criador do banco e carga inicial demonstrativa (uso via terminal)
- `banco_dados_estrutura.sql` — estrutura SQL completa das tabelas

### Controladores (Regras de Negócio)
- `php_controlador_admin_geral.php` — espaço interno **`/admin`** com controle total sobre o site inteiro
- `php_controlador_plataforma.php` — vitrine inicial (`/`) e criação de salões (`/plataforma`)
- `php_controlador_site_e_area_cliente.php` — site público do salão e área do cliente
- `php_controlador_area_profissional.php` — portal exclusivo do profissional
- `php_controlador_admin_salao.php` — painel administrativo individual de cada salão (`/{salao}/admin`)

### Layouts e Telas por Função (Português)
- **Layouts:** `php_layout_site_publico.php`, `php_layout_area_profissional.php`, `php_layout_admin_salao.php`, `php_layout_admin_geral.php`, `php_layout_simples.php`, `php_pagina_erro.php`
- **Site Público & Área do Cliente:** `php_pagina_inicial_plataforma.php`, `php_pagina_inicial_site.php`, `php_servicos_precos_site.php`, `php_perfil_publico_profissional_site.php`, `php_agendamento_site.php`, `php_entrada_global_area_cliente.php`, `php_login_area_cliente.php`, `php_cadastro_area_cliente.php`, `php_minha_conta_area_cliente.php`
- **Área do Profissional:** `php_entrada_global_area_profissional.php`, `php_login_area_profissional.php`, `php_cadastro_area_profissional.php`, `php_agenda_area_profissional.php`, `php_servicos_area_profissional.php`, `php_horarios_area_profissional.php`, `php_perfil_local_area_profissional.php`, `php_configuracoes_area_profissional.php`
- **Admin do Salão (`/{salao}/admin`):** `php_login_admin_salao.php`, `php_resumo_admin_salao.php`, `php_agendamentos_admin_salao.php`, `php_clientes_admin_salao.php`, `php_servicos_admin_salao.php`, `php_profissionais_admin_salao.php`, `php_faturamento_admin_salao.php`, `php_configuracoes_admin_salao.php`
- **Admin Geral (`/admin` — Controle Total):** `php_login_admin_geral.php`, `php_resumo_admin_geral.php`, `php_profissionais_admin_geral.php`, `php_servicos_admin_geral.php`, `php_clientes_admin_geral.php`, `php_agendamentos_admin_geral.php`, `php_saloes_admin_geral.php`

---

## Acessos de Demonstração

| Perfil | Endereço (XAMPP) | Login | Senha |
|---|---|---|---|
| **Controle Total do Site (`/admin`)** | `http://localhost/beautypro/admin` | `super@beautypro.com` | `123456` |
| **Vitrine Principal** | `http://localhost/beautypro/` | — | — |
| **Site Salão 1 (BeautyPro)** | `http://localhost/beautypro/beautypro-studio` | — | — |
| **Área da Cliente (Salão 1)** | `http://localhost/beautypro/beautypro-studio/entrar` | `cliente@beautypro.com` | `123456` |
| **Área do Profissional (Salão 1)** | `http://localhost/beautypro/beautypro-studio/profissional` | `camila@beautypro.com` | `123456` |
| **Admin do Salão 1** | `http://localhost/beautypro/beautypro-studio/admin` | `admin@beautypro.com` | `123456` |

## Como executar pelo XAMPP

1. O projeto fica hospedado em `C:\xampp\htdocs\beautypro`.
2. Abra o **XAMPP Control Panel** e clique em **Start** nos módulos **Apache** (porta `80`) e **MySQL** (porta `3308`).
3. Acesse no navegador do computador: `http://localhost/beautypro` (e `http://localhost/beautypro/admin` para o Controle Total).
4. Para abrir no celular conectado ao mesmo Wi-Fi, acesse `http://SEU-IP-LOCAL/beautypro`.
5. Caso precise reinstalar/resetar o banco inicial: `C:\xampp\php\php.exe C:\xampp\htdocs\beautypro\php_instalador_banco_dados.php`
