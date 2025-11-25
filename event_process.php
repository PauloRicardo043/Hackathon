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
    case 'approve_event':
    case 'reject_event':
        $id = (int)sanitize_input($_POST['id']);
        $justificativa = isset($_POST['justificativa']) ? sanitize_input($_POST['justificativa']) : '';
        $new_status = ($action == 'approve_event') ? 'APROVADO' : 'REJEITADO';
        
        $sql = "UPDATE eventos SET status = '$new_status', justificativa_admin = '$justificativa' WHERE id = $id";

        if (mysqli_query($conn, $sql)) {
            echo json_encode(['success' => true, 'message' => 'Status do evento atualizado para ' . $new_status . '.']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Erro ao atualizar status do evento: ' . mysqli_error($conn)]);
        }
        break;

    case 'get_event_details':
        $id = (int)sanitize_input($_GET['id']);
        $sql = "SELECT e.*, u.nome as nome_organizador FROM eventos e JOIN usuarios u ON e.organizador_id = u.id WHERE e.id = $id";
        $result = mysqli_query($conn, $sql);
        $event = mysqli_fetch_assoc($result);
        
        header('Content-Type: application/json');
        echo json_encode($event);
        break;

    default:
        echo json_encode(['success' => false, 'message' => 'Ação inválida.']);
        break;
}

mysqli_close($conn);
?>
