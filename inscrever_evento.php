<?php
session_start();
include('config.php');

// Verifica se o usuário está logado como participante
if (!isset($_SESSION['usuario_id']) || $_SESSION['usuario_tipo'] !== 'Participante') {
    header('Location: login.php');
    exit;
}

// Verifica se o ID do evento foi passado via GET e se é um número válido
if (empty($_GET['id']) || !filter_var($_GET['id'], FILTER_VALIDATE_INT)) {
    echo "Evento não encontrado. Parâmetro 'id' inválido.";
    exit;
}

$evento_id = $_GET['id'];
$participante_id = $_SESSION['usuario_id'];

// Depuração: Exibe o valor de 'id' para verificar
echo 'ID recebido: ' . $evento_id; // Para depuração

// Prepara a consulta SQL para verificar se o evento existe e está disponível para inscrição
$query_evento = "
    SELECT *
    FROM eventos
    WHERE id = ?
    AND (cancelado = 0 OR cancelado IS NULL)
    AND (insc_inicio IS NULL OR insc_inicio <= CURDATE())
    AND (insc_fim IS NULL OR insc_fim >= CURDATE())
";

// Preparar a consulta para evitar SQL Injection
$stmt_evento = $conn->prepare($query_evento);
$stmt_evento->bind_param("i", $evento_id); // "i" para inteiro
$stmt_evento->execute();
$result_evento = $stmt_evento->get_result();

// Verificar se houve erro na consulta ou se o evento não foi encontrado
if (!$result_evento || mysqli_num_rows($result_evento) == 0) {
    echo "Evento não encontrado ou inscrições encerradas.";
    exit;
}

// O evento foi encontrado
$evento = mysqli_fetch_assoc($result_evento);

// Verifica se o participante já está inscrito no evento
$query_inscricao = "SELECT * FROM inscricoes WHERE evento_id = ? AND participante_id = ?";  // ALTERADO para evento_id
$stmt_inscricao = $conn->prepare($query_inscricao);
$stmt_inscricao->bind_param("ii", $evento_id, $participante_id); // "ii" para inteiros
$stmt_inscricao->execute();
$result_inscricao = $stmt_inscricao->get_result();

// Se já estiver inscrito, exibe uma mensagem
if (mysqli_num_rows($result_inscricao) > 0) {
    echo "Você já está inscrito neste evento.";
    exit;
}

// Realiza a inscrição do participante no evento com status 'PENDENTE'
$query_inscricao_insert = "INSERT INTO inscricoes (evento_id, participante_id, status) VALUES (?, ?, 'PENDENTE')";
$stmt_insert = $conn->prepare($query_inscricao_insert);
$stmt_insert->bind_param("ii", $evento_id, $participante_id);

if ($stmt_insert->execute()) {
    // Redireciona o participante para a página de 'Meus Eventos' após a inscrição
    header('Location: participante.php');
    exit;
} else {
    echo "Erro ao realizar a inscrição. Tente novamente.";
}

// Fecha a conexão com o banco de dados
$stmt_evento->close();
$stmt_inscricao->close();
$stmt_insert->close();
mysqli_close($conn);
?>
