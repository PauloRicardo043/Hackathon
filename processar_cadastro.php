<?php

session_start();

// Conectar ao banco de dados
include('config.php'); // Certifique-se de que o caminho do arquivo config.php esteja correto

// Obter os dados do formulário
$nome = $_POST['nome'];
$email = $_POST['email'];
$senha = $_POST['senha'];
$tipo_cadastro = $_POST['tipo_cadastro'];
$matricula_funcionario = $_POST['matricula_funcionario'] ?? null;
// Campos removidos conforme solicitação: estudante, curso, matricula_aluno, categoria
$deficiencia = $_POST['deficiencia'] ?? null;
$descricao_deficiencia = $_POST['descricao_deficiencia'] ?? null;

// Validar dados e inserir no banco de dados
$query = "
    INSERT INTO usuarios (
        nome, email, senha, tipo_cadastro,
        matricula_funcionario, deficiencia, descricao_deficiencia, status_aprovacao
    ) VALUES (
        '$nome', '$email', '$senha', '$tipo_cadastro',
        '$matricula_funcionario', '$deficiencia', '$descricao_deficiencia', 'Pendente'
    )
";

if (mysqli_query($conn, $query)) {
    echo "Cadastro realizado com sucesso! Aguardando aprovação do administrador.";
    // Redirecionar para a página de login, por exemplo
    header('Location: login.php?status=pending');
} else {
    echo "Erro ao cadastrar: " . mysqli_error($conn);
}

// Fechar a conexão com o banco de dados
mysqli_close($conn);
?>
