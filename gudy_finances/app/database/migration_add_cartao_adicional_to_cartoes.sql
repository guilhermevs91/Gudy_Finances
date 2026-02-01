-- Migration: Add cartao_adicional_id to cartoes table
-- Purpose: Allow marking a card as an additional card that shares limit with parent card

ALTER TABLE cartoes ADD COLUMN IF NOT EXISTS cartao_adicional_id INTEGER REFERENCES cartoes(id) ON DELETE SET NULL;

-- Create index for performance
CREATE INDEX IF NOT EXISTS idx_cartao_adicional_id ON cartoes(cartao_adicional_id);
