-- FloraViva v5: aplicar no phpMyAdmin APÓS copiar os arquivos da versão 5.
-- Preenche fotos de plantas já cadastradas que ainda não possuem foto.
-- Não altera fotografias personalizadas dos usuários.
UPDATE plantas p JOIN especies e ON e.id = p.especie_id
SET p.foto = CASE
 WHEN LOWER(e.nome) LIKE '%jiboia%' THEN 'jiboia.webp'
 WHEN LOWER(e.nome) LIKE '%samambaia%' THEN 'samambaia.webp'
 WHEN LOWER(e.nome) LIKE '%suculenta%' THEN 'suculenta.webp'
 WHEN LOWER(e.nome) LIKE '%espada%' THEN 'espada.webp'
 WHEN LOWER(e.nome) LIKE '%lírio%' OR LOWER(e.nome) LIKE '%lirio%' THEN 'lirio.webp'
 ELSE NULL END
WHERE (p.foto IS NULL OR p.foto = '')
AND (LOWER(e.nome) LIKE '%jiboia%' OR LOWER(e.nome) LIKE '%samambaia%' OR LOWER(e.nome) LIKE '%suculenta%' OR LOWER(e.nome) LIKE '%espada%' OR LOWER(e.nome) LIKE '%lírio%' OR LOWER(e.nome) LIKE '%lirio%');
