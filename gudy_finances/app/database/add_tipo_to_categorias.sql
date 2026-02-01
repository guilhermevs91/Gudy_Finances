-- Adicionar coluna 'tipo' à tabela categorias
ALTER TABLE categorias ADD COLUMN tipo VARCHAR(50) DEFAULT 'Despesas';

-- Atualizar registros existentes (padrão para Despesas)
UPDATE categorias SET tipo = 'Despesas' WHERE tipo IS NULL;

-- Criar índice para melhor performance
CREATE INDEX idx_categorias_tipo ON categorias(tipo);
