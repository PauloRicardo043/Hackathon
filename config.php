<?php
// Configuração de conexão com o banco de dados
$host = 'localhost'; // Host do banco de dados (geralmente 'localhost')
$user = 'root';      // Usuário do banco de dados (no caso do XAMPP, o padrão é 'root')
$password = '';      // Senha do banco de dados (deixe vazio se estiver usando o XAMPP)
$dbname = 'iffar_eventos'; // Nome do banco de dados que você criou

// Criar a conexão
$conn = mysqli_connect($host, $user, $password, $dbname);

// Verificar a conexão
if (!$conn) {
    die("Conexão falhou: " . mysqli_connect_error());
}
?>
