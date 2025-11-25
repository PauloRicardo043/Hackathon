<?php
session_start();
include 'config.php';

// Verifica se o usuário é administrador
if (!isset($_SESSION['usuario_id']) || $_SESSION['usuario_tipo'] !== 'Administrador') {
    header('Location: login.php');
    exit;
}

// Função para sanitizar e validar dados
function sanitize_input($data) {
    global $conn;
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    $data = mysqli_real_escape_string($conn, $data);
    return $data;
}

$action = isset($_GET['action']) ? sanitize_input($_GET['action']) : (isset($_POST['action']) ? sanitize_input($_POST['action']) : '');

switch ($action) {
    case 'get_users':
        $tipo = sanitize_input($_GET['tipo']);
        $status = sanitize_input($_GET['status']);
        
        $sql = "SELECT id, nome, email, tipo_cadastro, status_aprovacao FROM usuarios WHERE tipo_cadastro = '$tipo' AND status_aprovacao = '$status'";
        $result = mysqli_query($conn, $sql);
        
        $users = [];
        while ($row = mysqli_fetch_assoc($result)) {
            $users[] = $row;
        }
        
        header('Content-Type: application/json');
        echo json_encode($users);
        break;

    case 'get_user_details':
        $id = (int)sanitize_input($_GET['id']);
        $sql = "SELECT * FROM usuarios WHERE id = $id";
        $result = mysqli_query($conn, $sql);
        $user = mysqli_fetch_assoc($result);
        
        header('Content-Type: application/json');
        echo json_encode($user);
        break;

    case 'update_user':
        $id = (int)sanitize_input($_POST['id']);
        $nome = sanitize_input($_POST['nome']);
        $email = sanitize_input($_POST['email']);
        $tipo_cadastro = sanitize_input($_POST['tipo_cadastro']);
        $matricula_funcionario = sanitize_input($_POST['matricula_funcionario']);
        $estudante = sanitize_input($_POST['estudante']);
        $curso = sanitize_input($_POST['curso']);
        $matricula_aluno = sanitize_input($_POST['matricula_aluno']);
        $categoria = sanitize_input($_POST['categoria']);
        $deficiencia = sanitize_input($_POST['deficiencia']);
        $descricao_deficiencia = sanitize_input($_POST['descricao_deficiencia']);
        $status_aprovacao = sanitize_input($_POST['status_aprovacao']);

        $sql = "UPDATE usuarios SET 
                nome = '$nome', 
                email = '$email', 
                tipo_cadastro = '$tipo_cadastro', 
                matricula_funcionario = '$matricula_funcionario', 
                estudante = '$estudante', 
                curso = '$curso', 
                matricula_aluno = '$matricula_aluno', 
                categoria = '$categoria', 
                deficiencia = '$deficiencia', 
                descricao_deficiencia = '$descricao_deficiencia',
                status_aprovacao = '$status_aprovacao'
                WHERE id = $id";

        if (mysqli_query($conn, $sql)) {
            echo json_encode(['success' => true, 'message' => 'Usuário atualizado com sucesso.']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Erro ao atualizar usuário: ' . mysqli_error($conn)]);
        }
        break;

    case 'delete_user':
        $id = (int)sanitize_input($_POST['id']);
        $sql = "DELETE FROM usuarios WHERE id = $id";

        if (mysqli_query($conn, $sql)) {
            echo json_encode(['success' => true, 'message' => 'Usuário deletado com sucesso.']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Erro ao deletar usuário: ' . mysqli_error($conn)]);
        }
        break;

    case 'approve_user':
    case 'reject_user':
        $id = (int)sanitize_input($_POST['id']);
        $new_status = ($action == 'approve_user') ? 'Aprovado' : 'Rejeitado';
        
        $sql = "UPDATE usuarios SET status_aprovacao = '$new_status' WHERE id = $id";

        if (mysqli_query($conn, $sql)) {
            echo json_encode(['success' => true, 'message' => 'Status de aprovação atualizado para ' . $new_status . '.']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Erro ao atualizar status de aprovação: ' . mysqli_error($conn)]);
        }
        break;

    default:
        echo json_encode(['success' => false, 'message' => 'Ação inválida.']);
        break;
}

mysqli_close($conn);
?>
