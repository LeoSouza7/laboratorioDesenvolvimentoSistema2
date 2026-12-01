# PRODUCT.md - Painel de Gestão de Estoque

# Problema

Pequenos varejistas perdem vendas por falta de mercadoria e imobilizam capital com produtos encalhados devido ao controle de estoque ineficiente (papel, planilhas ou apenas memória).

# Público-Alvo

Pequenos e microempreendedores do varejo e seus atendentes, com nível técnico básico, que precisam de visualização rápida e operação simplificada.

# Escopo do MVP (Funcionalidades Essenciais)

## 1. Cadastro Básico de Produto

- **História de Usuário:** Como lojista, quero cadastrar um produto rapidamente (nome, quantidade e categoria) para poder gerenciá-lo no sistema.
- **Critério de Aceitação:** O formulário deve ter no máximo 3 campos obrigatórios. Ao salvar, o produto deve aparecer imediatamente na lista geral.
- **Dependências:** Nenhuma.

## 2. Registro Rápido de Movimentação

- **História de Usuário:** Como atendente, quero adicionar ou remover unidades de um produto com um clique para manter o estoque real atualizado.
- **Critério de Aceitação:** A lista de produtos deve exibir botões de "+" (entrada) e "-" (saída) diretos. A quantidade deve ser atualizada na mesma hora.
- **Dependências:** Requer a funcionalidade 1 (Cadastro).

## 3. Dashboard: Semáforo de Estoque

- **História de Usuário:** Como gestor, quero visualizar o status dos produtos por cores para saber rapidamente o que comprar.
- **Critério de Aceitação:** Na listagem, produtos com estoque zero ficam com indicador vermelho; estoque menor ou igual a 5 ficam com indicador amarelo; os demais ficam em verde.
- **Dependências:** Requer funcionalidades 1 e 2.

## 4. Dashboard: Ranking de Movimentação

- **História de Usuário:** Como lojista, quero ver o "Top 5 Mais Vendidos" e "Top 5 Parados" para tomar decisões de compra ou promoção.
- **Critério de Aceitação:** A tela inicial deve exibir duas listas claras mostrando os 5 itens com maior saída e os 5 itens com zero ou menor saída no mês atual.
- **Dependências:** Requer funcionalidades 1 e 2, necessitando de um registro histórico de saídas.

# Melhorias Futuras (Fora do MVP)

- **Alerta de Custo Oculto:** Cálculo financeiro em R$ do estoque parado (foi retirado do MVP pois exige lógica de gestão financeira e custo médio, o que encarece e atrasa a primeira entrega).
- **Filtros rápidos por categorias:** Interface avançada de pesquisa.
- **Integração com leitor de código de barras:** Funcionalidade de hardware para o futuro.

# Regras de Negócio

- O estoque de um produto nunca pode ser menor que zero (não existe estoque negativo).
- Produtos com o mesmo nome não podem ser duplicados no cadastro, o usuário deve apenas alterar a quantidade do existente.