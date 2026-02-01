<?php
try {
    $pdo = new PDO("pgsql:host=localhost;port=5432;dbname=Gui;user=postgres;password=.Guivis12");
    echo "Conexão OK!";
} catch (Exception $e) {
    echo "Erro: " . $e->getMessage();
}
?>
