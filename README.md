# BeTalent Payment API

Sistema gerenciador de pagamentos multi-gateway. Processa cobranças tentando gateways em ordem de prioridade com fallback automático.

## Nível implementado

**Nível 1** — O valor da compra vem diretamente pela API e os gateways operam sem autenticação (`REMOVE_AUTH=true`).

---

## Requisitos

- [Docker](https://www.docker.com/) e [Docker Compose](https://docs.docker.com/compose/)
- (Opcional para dev local) PHP 8.2+, Composer 2+

---

## Como instalar e rodar

### Com Docker (recomendado)

```bash
# 1. Clone o repositório
git clone <repo-url> betalent-payment
cd betalent-payment

# 2. Suba os containers (app + MySQL + mock dos gateways)
docker-compose up -d --build

# A API estará disponível em: http://localhost:8000/api
# Gateway 1: http://localhost:3001
# Gateway 2: http://localhost:3002
```

O container já executa `migrate` e `db:seed` automaticamente na inicialização.

### Sem Docker (desenvolvimento local)

```bash
# 1. Instale as dependências
composer install

# 2. Configure o ambiente
cp .env.example .env
php artisan key:generate

# 3. Ajuste o .env com suas credenciais MySQL

# 4. Suba o mock dos gateways
docker run -p 3001:3001 -p 3002:3002 -e REMOVE_AUTH='true' matheusprotzen/gateways-mock

# 5. Execute migrations e seeders
php artisan migrate --seed

# 6. Inicie o servidor
php artisan serve
```

---

## Usuário padrão (após seed)

| Email                 | Senha    |
|-----------------------|----------|
| admin@betalent.tech   | password |

---

## Rodando os testes

```bash
# Com Docker
docker-compose exec app php artisan test

# Localmente
php artisan test
```

---

## Rotas da API

### Rotas Públicas

| Método | Endpoint      | Descrição                |
|--------|---------------|--------------------------|
| POST   | /api/login    | Autenticar e obter token |
| POST   | /api/purchase | Realizar uma compra      |

#### POST `/api/login`
```json
{
  "email": "admin@betalent.tech",
  "password": "password"
}
```

#### POST `/api/purchase`
```json
{
  "name": "João Silva",
  "email": "joao@email.com",
  "amount": 15000,
  "card_number": "5569000000006063",
  "cvv": "010"
}
```
> `amount` em centavos (ex: 15000 = R$ 150,00)

---

### Rotas Privadas
> Todas requerem header: `Authorization: Bearer {token}`

#### Gateways

| Método | Endpoint                        | Descrição                     |
|--------|---------------------------------|-------------------------------|
| GET    | /api/gateways                   | Listar gateways               |
| PATCH  | /api/gateways/{id}/toggle       | Ativar/desativar gateway      |
| PATCH  | /api/gateways/{id}/priority     | Alterar prioridade do gateway |

#### Usuários

| Método | Endpoint        | Descrição           |
|--------|-----------------|---------------------|
| GET    | /api/users      | Listar usuários     |
| POST   | /api/users      | Criar usuário       |
| GET    | /api/users/{id} | Detalhes do usuário |
| PUT    | /api/users/{id} | Atualizar usuário   |
| DELETE | /api/users/{id} | Deletar usuário     |

#### Produtos

| Método | Endpoint           | Descrição           |
|--------|--------------------|---------------------|
| GET    | /api/products      | Listar produtos     |
| POST   | /api/products      | Criar produto       |
| GET    | /api/products/{id} | Detalhes do produto |
| PUT    | /api/products/{id} | Atualizar produto   |
| DELETE | /api/products/{id} | Deletar produto     |

#### Clientes

| Método | Endpoint           | Descrição                            |
|--------|--------------------|--------------------------------------|
| GET    | /api/clients       | Listar todos os clientes             |
| GET    | /api/clients/{id}  | Detalhes do cliente com suas compras |

#### Transações

| Método | Endpoint                      | Descrição                  |
|--------|-------------------------------|----------------------------|
| GET    | /api/transactions             | Listar todas as transações |
| GET    | /api/transactions/{id}        | Detalhes de uma transação  |
| POST   | /api/transactions/{id}/refund | Reembolsar uma transação   |

---

## Arquitetura dos Gateways

O sistema utiliza o **padrão Strategy** para isolamento de cada gateway. O `GatewayManager` orquestra o fallback:

```
POST /api/purchase
       │
       ▼
 GatewayManager
       │
       ├─► Gateway1Service ──► sucesso → salva transação
       │         │
       │       falha
       │         │
       └─► Gateway2Service ──► sucesso → salva transação
                 │
               falha
                 │
            retorna erro 422
```

### Adicionando um novo gateway

1. Crie `app/Services/Gateways/Gateway3Service.php` implementando `GatewayInterface`
2. Registre no `GatewayManager::$drivers`: `'gateway3' => Gateway3Service::class`
3. Insira o registro no banco via seeder com a prioridade desejada

---

## Tecnologias

- **Laravel 10** (PHP 8.2)
- **MySQL 8** via Docker
- **Laravel Sanctum** para autenticação por token
- **Guzzle HTTP** para comunicação com os gateways
- **PestPHP** para testes (TDD)
- **Docker Compose** para orquestração
