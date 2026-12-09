# KLOP — Gestão Rápida de Estoque

Painel web responsivo (desktop e mobile) para controle rápido de estoque em pequenos varejos e mercearias, com semáforo de estoque, movimentação em um clique (`+` / `-`), controle de acesso por perfil (`owner`, `manager`, `attendant`) e isolamento por loja.

## Tecnologias

- **Back-end:** PHP 8+ e MySQL/MariaDB (XAMPP)
- **Front-end:** HTML5 semântico, Tailwind CSS v4 (CDN), FlyonUI (CDN) e JavaScript puro
- **Tipografia:** Inter (Google Fonts)

## Estrutura do Repositório

```text
├── api/                          # Endpoints JSON (ex.: movimentação rápida)
├── config/                       # Configuração de conexão com o banco de dados
├── database/                     # Modelagem, schema SQL e script de seed
├── includes/                     # Autenticação, layout base e partials (nav, head, scripts)
├── KLOP_Navegacao_Design_Telas/  # Protótipos visuais de referência (telas)
├── index.php                     # Ponto de entrada
├── login.php / logout.php        # Autenticação
├── dashboard.php                 # Visão geral e semáforo de estoque
├── products.php                  # Lista de produtos e movimentação rápida
├── product-new.php               # Cadastro de produto
├── product-show.php              # Detalhes do produto
├── product-edit.php              # Edição de produto
├── categories-index.php          # Listagem de categorias
├── category-create.php           # Criação de categoria
├── category-show.php             # Detalhes da categoria
├── category-edit.php             # Edição de categoria
├── settings.php                  # Gestão da loja (categorias e equipe)
├── DESIGN.md                     # Diretrizes visuais e acessibilidade
├── NAVEGACAO.md                  # Fluxo de telas e permissões
└── PRODUCT.md                    # Visão do produto
```

## Como Executar Localmente (XAMPP)

1. Inicie os módulos **Apache** e **MySQL** no **XAMPP Control Panel**.
2. Importe o schema do banco de dados em `database/schema.sql` (via phpMyAdmin ou CLI).
3. Se necessário, execute `database/seed.php` para popular os dados iniciais.
4. Confira as credenciais de conexão em `config/database.php`.
5. Acesse no navegador:
   - `http://localhost/LABORATORIO/` (ou `http://localhost/LABORATORIO/login.php`)
