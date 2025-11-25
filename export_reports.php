<?php
session_start();
include 'config.php';

if (!isset($_SESSION['usuario_id']) || $_SESSION['usuario_tipo'] !== 'Administrador') {
    die("Acesso negado.");
}

$report_type = isset($_GET['type']) ? $_GET['type'] : '';

switch ($report_type) {
    case 'eventos_completo_csv':
        export_eventos_csv(true);
        break;
    case 'eventos_simplificado_csv':
        export_eventos_csv(false);
        break;
    case 'certificados_pdf':
        export_certificados_pdf();
        break;
    default:
        die("Tipo de relatório inválido.");
}

function export_eventos_csv($completo) {
    global $conn;
    
    $filename = $completo ? "relatorio_eventos_completo_" : "relatorio_eventos_simplificado_";
    $filename .= date('Ymd_His') . ".csv";

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');

    $output = fopen('php://output', 'w');
    
    // Colunas
    if ($completo) {
        $columns = ['ID', 'Nome', 'Tipo', 'Descrição', 'Área', 'Início', 'Fim', 'Local', 'Capacidade', 'Valor', 'Status', 'Organizador ID'];
        fputcsv($output, $columns, ';');
        
        $sql = "SELECT * FROM eventos";
    } else {
        $columns = ['ID', 'Nome', 'Data Início', 'Local', 'Status'];
        fputcsv($output, $columns, ';');
        
        $sql = "SELECT id, nome, data_inicio, local_evento, status FROM eventos";
    }
    
    $result = mysqli_query($conn, $sql);
    
    while ($row = mysqli_fetch_assoc($result)) {
        if ($completo) {
            $data = [
                $row['id'], $row['nome'], $row['tipo_evento'], $row['descricao'], $row['area_conhecimento'], 
                $row['data_inicio'], $row['data_fim'], $row['local_evento'], $row['capacidade_max'], 
                $row['valor'], $row['status'], $row['organizador_id']
            ];
        } else {
            $data = [
                $row['id'], $row['nome'], $row['data_inicio'], $row['local_evento'], $row['status']
            ];
        }
        fputcsv($output, $data, ';');
    }

    fclose($output);
    exit;
}

function export_certificados_pdf() {
    // Para exportar PDF, usaremos uma biblioteca como FPDF ou TCPDF.
    // Como não temos essas bibliotecas instaladas por padrão e o objetivo é apenas simular a funcionalidade,
    // vamos criar um arquivo de texto simples como placeholder.
    
    global $conn;
    
    $filename = "relatorio_certificados_" . date('Ymd_His') . ".txt";
    header('Content-Type: text/plain; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');

    $output = fopen('php://output', 'w');
    
    fwrite($output, "Relatório de Certificados\n");
    fwrite($output, "Gerado em: " . date('d/m/Y H:i:s') . "\n\n");
    
    $sql = "SELECT c.codigo_certificado, c.nome_participante, c.nome_evento, c.carga_horaria, c.data_evento 
            FROM certificados c";
    $result = mysqli_query($conn, $sql);
    
    if (mysqli_num_rows($result) > 0) {
        fwrite($output, "Código | Participante | Evento | Carga Horária | Data\n");
        fwrite($output, str_repeat('-', 80) . "\n");
        while ($row = mysqli_fetch_assoc($result)) {
            fwrite($output, sprintf("%s | %s | %s | %d | %s\n", 
                $row['codigo_certificado'], 
                $row['nome_participante'], 
                $row['nome_evento'], 
                $row['carga_horaria'], 
                $row['data_evento']
            ));
        }
    } else {
        fwrite($output, "Nenhum certificado encontrado.");
    }

    fclose($output);
    exit;
}
?>
