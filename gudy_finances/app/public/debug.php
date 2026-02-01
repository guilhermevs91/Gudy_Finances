<?php
echo "PDO Drivers Disponíveis:\n";
var_dump(PDO::getAvailableDrivers());
echo "\n\nExtensões carregadas:\n";
var_dump(extension_loaded('pdo'));
var_dump(extension_loaded('pdo_pgsql'));
var_dump(extension_loaded('pgsql'));
?>
