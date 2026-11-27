# FloraViva — vaso inteligente e plataforma web

## Requisitos
- PHP 8.1+ com extensões PDO MySQL e mbstring
- MySQL 8+ ou MariaDB 10.5+
- Apache (XAMPP) ou servidor PHP local

## Instalação (XAMPP)
1. Copie a pasta `floraviva` para `C:/xampp/htdocs/`.
2. Inicie Apache e MySQL no XAMPP.
3. Importe `database/schema.sql` no phpMyAdmin.
4. Ajuste `config/conexao.php` (ou variáveis DB_HOST, DB_NAME, DB_USER, DB_PASS).
5. Acesse `http://localhost/floraviva/`.
6. Crie um usuário pelo Cadastro.

## Tornar um usuário administrador
Execute no MySQL (após cadastrar a conta):
```sql
UPDATE usuarios SET papel='admin' WHERE email='seu-email@exemplo.com';
```
Saia e entre novamente para atualizar o papel na sessão.

## Funcionalidades
- RF01: cadastro com nome, e-mail, senha com hash e quantidade de plantas; e-mail único.
- RF02: login com sessão segura e mensagem genérica para credenciais inválidas.
- RF03: solicitação de redefinição com registro de token com hash no banco; e-mail não cadastrado é avisado. **O envio real de e-mail não está configurado**. Para produção, integre SMTP e envie o link `nova_senha.php?token=...` no momento da criação; o token bruto não é armazenado.
- RF04: administrador cria, edita e exclui espécies; controle de acesso no servidor. Espécies usadas por plantas não podem ser excluídas para preservar dados.
- RF05: cadastro de plantas vinculadas ao usuário; visualização de mensagens, histórico de leituras e regas; validação de 0–100%.
- RNF01: `password_hash` e `password_verify`.
- RNF02: interface responsiva.

## Simulação de sensores
Em `Minhas plantas`, abra `Ver detalhes`, informe umidade, luz e temperatura e registre a leitura. Se a umidade estiver abaixo da ideal, é criada uma **rega automática simulada**. Isso não aciona bomba física. O LCD e o relé são parte do protótipo Wokwi a desenvolver separadamente.

## API opcional para Wokwi / dispositivo
Defina `DEVICE_API_KEY` como segredo forte no servidor. Envie `POST /floraviva/api/leitura.php`, cabeçalho `X-Device-Key: <segredo>` e corpo JSON:
```json
{"planta_id":1,"umidade":35,"luz":60,"temperatura":24.5}
```
Resposta JSON contém `mensagem` e `regar` (boolean). O dispositivo deve implementar seu próprio controle seguro de bomba. Em produção, use HTTPS, credenciais por dispositivo e limites de frequência. Wokwi remoto não alcança `localhost` diretamente.

## Testes
- CT-01: cadastre Sofia Martins, `sofia.martins@teste.com`, `Teste@123`, quantidade 3; verifique hash no banco e bloqueio de duplicado.
- CT-02: senha errada `Errada@999` é recusada; correta entra sem menu de administrador.
- CT-03: e-mail inexistente gera aviso; cadastrado gera solicitação em `recuperacoes` (não envia e-mail nesta versão).
- CT-04: admin cadastra Samambaia 70/40, edita umidade 65, verifica lista, exclui se não vinculada; usuário comum recebe HTTP 403.
- CT-05: cadastre Jiboia da sala, espécie Jiboia, umidade 50; confira no banco e teste rejeição de 101%.

## Segurança e limites
Aplicação de demonstração educacional: formulários com CSRF, consultas preparadas, saída escapada, hash de senhas, regeneração de sessão e autorização no servidor. Antes de publicar, configure HTTPS, cookies seguros, rate limiting de login/recuperação, serviço SMTP, gerenciamento de segredos e políticas de privacidade. Não há comunicação direta com o relé/bomba nesta entrega.


## Atualização visual v2
- Interface renovada, animações com suporte a movimento reduzido, fotos das plantas e perfil editável.
- **Banco já instalado:** execute `database/atualizacao_v2.sql` uma única vez no phpMyAdmin. Para instalação nova, importe apenas `database/schema.sql`.
- Fotos aceitas: JPG, PNG, WebP, até 3 MB. Requer extensão PHP fileinfo, diretório `uploads/plantas` gravável e configuração `upload_max_filesize` >= 3M.
- Sem upload, cada planta exibe uma ilustração local conforme a espécie (ou uma genérica para espécies novas).
- Perfil permite alterar nome, quantidade de plantas, foto e senha. E-mail permanece fixo.


## Atualização visual 3.0
Homepage editorial inspirada na organização das referências Weblium fornecidas pelo cliente; tipografia editorial, fotografias de plantas, motion com IntersectionObserver, cards de funcionalidades e seções responsivas. Fotografias externas usam images.unsplash.com e exigem conexão à internet. Sem alterações no banco em relação à v2.


## Atualização v4 — identidade visual unificada
- Tipografia global: Manrope para textos e Fraunces para títulos (Google Fonts; fallback local).
- Footer editorial em quatro colunas, responsivo, com navegação funcional.
- Login e cadastro redesenhados com fotografias, espaçamento e cartões no mesmo padrão da página inicial.
- Administrador com capa editorial, catálogo e formulário harmonizados.
- Não há alterações de esquema SQL nesta versão; mantenha o banco já atualizado para v2.
- As imagens editoriais remotas dependem de conexão com a internet.


## Versão 5 — fotografias das espécies
- Imagens enviadas pelo cliente convertidas para WebP: jiboia, samambaia, suculenta, espada-de-são-jorge e lírio-da-paz.
- Imagens armazenadas em `assets/img/*.webp` (padrão por espécie) e `uploads/plantas/*.webp` (registros antigos).
- A função `plant_image()` utiliza a foto personalizada da planta quando existir; caso contrário, usa a fotografia correspondente à espécie.
- **Para atualizar plantas já existentes no banco**, execute `database/atualizacao_v5_fotos.sql` no phpMyAdmin após copiar os arquivos. O script não substitui fotos personalizadas.
- Algumas fotos editoriais do site são referências externas do Unsplash e precisam de internet; outras foram substituídas por imagens locais fornecidas pelo cliente.
- Fotos padrão do cliente são fornecidas por ele; imagens externas: https://unsplash.com/license.


## Atualização visual v6
Foram substituídas as cinco fotos padrão por novas imagens botânicas geradas, sem marcas d’água e com fundo transparente. Foram atualizadas tanto assets/img quanto uploads/plantas, mantendo os nomes de arquivo e os vínculos do banco. Nenhuma migração SQL é necessária.


## Versão 7 — fotografias editoriais
A página inicial usa fotografia do Unsplash no banner principal. Login e Cadastro possuem fotografias editoriais distintas. As imagens são carregadas a partir de `images.unsplash.com`, portanto requerem internet. O site permanece em PHP/MySQL e os registros das plantas não foram alterados.

### Visualizar localmente
Com XAMPP: copie a pasta `floraviva` para `htdocs`, importe `database/schema.sql` se ainda não existir e abra `http://localhost/floraviva/`.
Com PHP CLI: na pasta `floraviva`, execute `php -S 127.0.0.1:8000` e acesse `http://127.0.0.1:8000/`. As páginas que consultam MySQL precisam do banco configurado em `config/conexao.php`.


## Atualização v10 — imagens e contraste
- Login: card branco translúcido sobre a fotografia para melhorar legibilidade.
- Página inicial: imagem principal enviada pelo usuário preservada; seções editoriais agora usam versões locais da mesma fotografia e imagens locais das espécies, sem depender de URLs remotas para essas seções.
- Nova seção visual sobre sensores e cuidados.
- Sem migração SQL necessária.
