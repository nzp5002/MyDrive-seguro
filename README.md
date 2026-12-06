# ☁️ MyDrive

<div align="center">

<img src="https://raw.githubusercontent.com/nzp5002/MyDrive/main/Screenshot_20260516_041624_Chrome.jpg" alt="MyDrive" width="140">

# MyDrive — armazenamento de arquivos

**Uma solução pessoal para enviar, organizar e acessar arquivos pela web.**

<p>
  <img src="https://img.shields.io/github/forks/nzp5002/MyDrive?style=for-the-badge&logo=github" alt="Forks">
  <img src="https://img.shields.io/github/repo-size/nzp5002/MyDrive?style=for-the-badge" alt="Tamanho do repositório">
</p>

</div>

---

## 📖 Sobre o projeto

O **MyDrive** é um projeto de armazenamento de arquivos com interface web, desenvolvido em PHP e integrado a um banco de dados MySQL. A proposta é facilitar o envio e a organização de arquivos em um servidor próprio.

O projeto busca oferecer:

- 📤 **Envio de arquivos:** suporte a uploads divididos em partes (*chunks*), útil para arquivos maiores.
- 📁 **Organização:** gerenciamento de arquivos e pastas.
- 🔐 **Acesso por conta:** autenticação para acessar o sistema.
- 🛡️ **Proteção de arquivos:** recursos de criptografia no lado do servidor.
- 🖥️ **Hospedagem flexível:** possibilidade de execução em ambientes Linux com PHP, incluindo Termux, desde que as dependências estejam configuradas.

## ✨ Funcionalidades

- Upload de arquivos em partes.
- Organização de arquivos por pastas.
- Login de usuários.
- Compartilhamento e acesso a arquivos, conforme a configuração e os recursos disponíveis na instalação.
- Integração com PHP e MySQL.

## 🧰 Tecnologias

- **Backend:** PHP
- **Banco de dados:** MySQL
- **Interface:** HTML, CSS e JavaScript, conforme os arquivos do projeto
- **Servidor:** ambiente web compatível com PHP

## ⚙️ Requisitos

Antes de instalar, verifique se o seu ambiente possui:

- PHP e as extensões necessárias ao projeto.
- MySQL ou MariaDB.
- Um servidor web compatível com PHP, como Apache ou Nginx.
- Git, para clonar o repositório.

## 🚀 Instalação (qualquer ambiente)

Funciona em qualquer ambiente PHP com MySQL/MariaDB: servidor Linux, Apache, Nginx, Docker ou PHP embutido. Não é preciso nenhuma pasta fora do projeto — o `config.php` já está dentro do repositório.

1. Clone o repositório:

   ```bash
   git clone https://github.com/nzp5002/MyDrive-seguro.git
   cd MyDrive-seguro
   ```

2. Crie o banco e importe o esquema:

   ```bash
   mysql -u seu_usuario -p seu_banco < Database.sql
   ```

3. Configure as variáveis de ambiente. Copie o exemplo e preencha com os seus valores — **nunca** commite o arquivo `.env`:

   ```bash
   cp .env.example .env
   ```

   Preencha `DB_HOST`, `DB_USER`, `DB_PASS`, `DB_NAME`, `DB_PORT` e `SKEY`. Se os arquivos `.enc` atuais foram cifrados com uma chave antiga, coloque essa chave em `SKEY_LEGACY` (só para leitura). Se o banco exigir SSL, defina `DB_SSL_CA` com o caminho do `ca.pem`.

4. Rode o servidor. Exemplos:

   ```bash
   # Teste local, com o PHP embutido:
   php -S localhost:8000
   # ou aponte o Apache/Nginx para a pasta do projeto.
   ```

5. Abra o endereço no navegador e crie a primeira conta em `registro.php`.

> **Importante:** se aparecer "Banco de dados indisponível", é porque alguma variável de ambiente está faltando — confira o `.env`. Não crie nenhuma pasta `../db/config.php`: ela não é mais usada.


## 🔐 Configuração segura (esta versão)

Esta versão **não contém segredos no código**. Antes de rodar, defina as variáveis de ambiente no servidor:

```bash
DB_HOST=
DB_USER=
DB_PASS=
DB_NAME=
DB_PORT=3306
SKEY=
# SKEY_LEGACY=   # opcional, só para ler arquivos .enc antigos
```

- `SKEY` é a chave-mestra atual: cifra arquivos novos e gera os tokens de download.
- `SKEY_LEGACY` é opcional e serve **somente para descriptografar** arquivos `.enc` antigos que foram cifrados com a chave anterior. Nunca é usada para cifrar arquivos novos.
- Rode a senha do banco no provedor (Aiven) e a `SKEY` **depois** de confirmar, com backup, qual chave descriptografa os arquivos atuais. Não rode a `SKEY` sozinha sem a legada, senão os arquivos antigos ficam ilegíveis.
- Não mova nem renomeie os arquivos `uploads/*.enc`: o banco aponta para esses nomes.
- Não mude o `salt_fixo` de `login.php`: ele também protege o acesso compartilhado existente.

### Primeira conta

`Database.sql` traz só o esquema, sem usuário de teste. Crie a primeira conta em `registro.php` e aprove-a no banco (campo `status = 'ativo'`). Não existe mais conta de teste embutida.

### O que mudou nesta versão (dia 1)

- Removidos `debug.php` e `debug_upload.txt`; removido o log de upload.
- Credenciais do banco e chave de criptografia saíram do código e foram para variáveis de ambiente.
- `.htaccess` bloqueia `*.sql`, `*.txt`, arquivos de debug, `chunks/` e execução de PHP em pastas de armazenamento.
- `display_errors` desligado em produção; CSRF exigido em exclusão, compartilhamento, amizade, pastas, tema e perfil.
- Login com `session_regenerate_id()`, mensagem de erro genérica e rate-limit (5 tentativas / 15 min).
- `stream.php` com `Cache-Control: private, no-store`.


## 🖼️ Capturas de tela

<div align="center">

<img src="https://raw.githubusercontent.com/nzp5002/MyDrive/main/Screenshot_20260516_040440_Chrome.jpg" alt="Tela de login do MyDrive" width="320">

*Tela de login*

</div>

## 🔒 Segurança

- Não mantenha senhas padrão ou credenciais de teste em uma instalação pública.
- Use uma senha forte para o banco de dados e para as contas do sistema.
- Não publique arquivos de configuração, chaves de criptografia ou segredos no repositório.
- Em produção, use HTTPS e mantenha PHP, banco de dados e servidor web atualizados.
- Revise as permissões de arquivos e pastas; evite permissões amplas como `777`.

## 🤝 Contribuições

Sugestões, relatos de erros e melhorias são bem-vindos. Abra uma *issue* para descrever o problema ou envie um *pull request* com a alteração proposta.

## 📄 Licença

Consulte os arquivos do repositório para verificar os termos de licença aplicáveis.

---

<div align="center">

Feito com ☁️ para facilitar o armazenamento de arquivos.

</div>
