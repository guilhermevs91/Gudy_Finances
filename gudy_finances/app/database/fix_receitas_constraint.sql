-- Corrigir a constraint de chave estrangeira da tabela receitas
-- A constraint atual está referenciando a tabela errada (categorias_receitas)
-- Deveria referenciar a tabela 'categorias'

-- Primeiro, remover a constraint atual
ALTER TABLE receitas DROP CONSTRAINT receitas_categoria_id_fkey;

-- Adicionar a constraint correta que referencia 'categorias'
ALTER TABLE receitas 
ADD CONSTRAINT receitas_categoria_id_fkey 
FOREIGN KEY (categoria_id) 
REFERENCES categorias(id) 
ON DELETE SET NULL;
