<?php
DB::statement("SELECT setval('fase_denuncias_id_seq', (SELECT MAX(id) FROM fase_denuncias));");
echo "Sequencia do banco corrigida com sucesso.\n";
