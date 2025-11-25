<?php
/**
 * Página: organizador.php
 * Área do Organizador
 * - Criação de eventos
 * - Edição de eventos
 * - Cancelamento de eventos
 * - Listagem dos eventos do organizador
 */

session_start();
include('config.php');

// ---------------------------------------------------------
// 1) Segurança: garante que o usuário logado é Organizador
// ---------------------------------------------------------
if (!isset($_SESSION['usuario_id']) || ($_SESSION['usuario_tipo'] ?? '') !== 'Organizador') {
    header('Location: login.php');
    exit;
}

$organizador_id = (int) $_SESSION['usuario_id'];

// Mensagem flash (aparece uma vez após redirecionar)
$mensagem = $_SESSION['flash_msg'] ?? null;
unset($_SESSION['flash_msg']);

// ---------------------------------------------------------
// 2) Função auxiliar para upload de arquivos
// ---------------------------------------------------------
function upload_arquivo($campo, $pasta = 'uploads')
{
    if (!isset($_FILES[$campo]) || $_FILES[$campo]['error'] !== UPLOAD_ERR_OK) {
        return null; // não enviaram arquivo ou deu erro
    }

    if (!is_dir($pasta)) {
        @mkdir($pasta, 0777, true);
    }

    $nomeOriginal = basename($_FILES[$campo]['name']);
    $ext = pathinfo($nomeOriginal, PATHINFO_EXTENSION);
    $novoNome = uniqid($campo . '_') . '.' . $ext;
    $destino = rtrim($pasta, '/') . '/' . $novoNome;

    if (move_uploaded_file($_FILES[$campo]['tmp_name'], $destino)) {
        // salvamos no banco o caminho relativo:
        // ex.: uploads/banners/abc123.png
        return $destino;
    }

    return null;
}

// ---------------------------------------------------------
// 3) Tratamento das ações via POST (criar / editar / cancelar)
// ---------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['acao'])) {
    $acao = $_POST['acao'];

    // ---------------------------------------------
    // 3.1) Criar novo evento
    // ---------------------------------------------
    if ($acao === 'criar_evento') {

        // Coleta de dados do formulário
        $nome              = mysqli_real_escape_string($conn, $_POST['nome_evento'] ?? '');
        $tipo_evento       = mysqli_real_escape_string($conn, $_POST['tipo_evento'] ?? '');
        $descricao         = mysqli_real_escape_string($conn, $_POST['descricao'] ?? '');
        $area_conhecimento = mysqli_real_escape_string($conn, $_POST['area_conhecimento'] ?? '');

        $data_inicio = $_POST['data_inicio'] ?? '';
        $data_fim    = $_POST['data_fim'] ?? '';
        $hora_inicio = $_POST['hora_inicio'] ?? '';
        $hora_fim    = $_POST['hora_fim'] ?? '';

        $local_evento   = mysqli_real_escape_string($conn, $_POST['local_evento'] ?? '');
        $capacidade_max = (int) ($_POST['capacidade_max'] ?? 0);

        // Público destinado (checkbox + multi-select)
        $publico_destinado_arr    = $_POST['publico_destinado'] ?? [];
        $cursos_participantes = ''; // Removido conforme solicitação

        $publico_destinado    = mysqli_real_escape_string($conn, implode(',', $publico_destinado_arr));

        // Período de inscrições
        $insc_inicio = $_POST['insc_inicio'] ?: null;
        $insc_fim    = $_POST['insc_fim'] ?: null;

        // Valor (float) - 0 = gratuito
        $valor = ($_POST['valor'] !== '' ? (float) $_POST['valor'] : 0);

        $link_pagamento = mysqli_real_escape_string($conn, $_POST['link_pagamento'] ?? '');
        $confirmacao_inscricao = mysqli_real_escape_string($conn, $_POST['confirmacao_inscricao'] ?? 'auto');

        // Modalidades (Presencial, Online, Híbrido)
        $modalidades_arr = $_POST['modalidades'] ?? [];
        $modalidades = mysqli_real_escape_string($conn, implode(',', $modalidades_arr));

        $link_transmissao = mysqli_real_escape_string($conn, $_POST['link_transmissao'] ?? '');
        $forma_presenca   = mysqli_real_escape_string($conn, $_POST['forma_presenca'] ?? '');

        // Certificado
        $carga_total       = ($_POST['carga_total'] !== '' ? (int) $_POST['carga_total'] : null);
        $carga_certificado = ($_POST['carga_certificado'] !== '' ? (int) $_POST['carga_certificado'] : null);
        $criterio_certificacao = mysqli_real_escape_string($conn, $_POST['criterio_certificacao'] ?? '');
        $texto_certificado     = mysqli_real_escape_string($conn, $_POST['texto_certificado'] ?? '');

        // Uploads de arquivos
        $banner             = upload_arquivo('banner_evento', 'uploads/banners');
        $assinatura         = upload_arquivo('assinatura', 'uploads/assinaturas');
        $layout_certificado = upload_arquivo('layout_certificado', 'uploads/certificados');

        // Status inicial do evento
        $status = 'AGUARDANDO APROVAÇÃO';

        // Montagem do INSERT direto (sem prepared)
        $sql = "
            INSERT INTO eventos (
                nome,
                tipo_evento,
                descricao,
                area_conhecimento,
                data_inicio,
                data_fim,
                hora_inicio,
                hora_fim,
                local_evento,
                capacidade_max,
                publico_destinado,
                insc_inicio,
                insc_fim,
                valor,
                link_pagamento,
                confirmacao_inscricao,
                modalidades,
                link_transmissao,
                forma_presenca,
                carga_total,
                carga_certificado,
                criterio_certificacao,
                assinatura,
                texto_certificado,
                layout_certificado,
                banner,
                status,
                organizador_id
            ) VALUES (
                '$nome',
                '$tipo_evento',
                '$descricao',
                '$area_conhecimento',
                '$data_inicio',
                " . ($data_fim ? "'$data_fim'" : "NULL") . ",
                '$hora_inicio',
                " . ($hora_fim ? "'$hora_fim'" : "NULL") . ",
                '$local_evento',
                $capacidade_max,
                '$publico_destinado',
                " . ($insc_inicio ? "'$insc_inicio'" : "NULL") . ",
                " . ($insc_fim ? "'$insc_fim'" : "NULL") . ",
                $valor,
                '$link_pagamento',
                '$confirmacao_inscricao',
                '$modalidades',
                '$link_transmissao',
                '$forma_presenca',
                " . ($carga_total !== null ? $carga_total : "NULL") . ",
                " . ($carga_certificado !== null ? $carga_certificado : "NULL") . ",
                '$criterio_certificacao',
                " . ($assinatura ? "'$assinatura'" : "NULL") . ",
                '$texto_certificado',
                " . ($layout_certificado ? "'$layout_certificado'" : "NULL") . ",
                " . ($banner ? "'" . $banner . "'" : "NULL") . ",
                '$status',
                $organizador_id
            )
        ";

        if (!mysqli_query($conn, $sql)) {
            $_SESSION['flash_msg'] = 'Erro ao criar evento. Verifique os dados.';
        } else {
            $_SESSION['flash_msg'] = 'Evento enviado para aprovação.';
        }

        header('Location: organizador.php?tab=meus');
        exit;
    }

    // ---------------------------------------------
    // 3.2) Editar evento existente
    // ---------------------------------------------
    if ($acao === 'editar_evento') {
        // ... lógica de edição ...
    }

    // ---------------------------------------------
    // 3.3) Enviar certificados
    // ---------------------------------------------
    if ($acao === 'enviar_certificados') {
        $id_evento = (int) ($_POST['id_evento'] ?? 0);

        // 1. Garante que o evento pertence a este organizador
        $check = mysqli_query($conn, "SELECT * FROM eventos WHERE id = $id_evento AND organizador_id = $organizador_id");
        if (!$check || mysqli_num_rows($check) === 0) {
            $_SESSION['flash_msg'] = 'Evento não encontrado ou não pertence a você.';
            header('Location: organizador.php?tab=meus');
            exit;
        }

        // 2. Atualiza o status do certificado para todos os inscritos no evento
        // NOTA: Em um sistema real, aqui seria a lógica de geração e envio (e-mail) do certificado.
        // Por enquanto, apenas atualizamos o status na tabela de inscrições.
        if ($acao === 'enviar_certificados') {
    $id_evento = (int) ($_POST['id_evento'] ?? 0);

    // 1. Garante que o evento pertence a este organizador
    $check = mysqli_query($conn, "SELECT * FROM eventos WHERE id = $id_evento AND organizador_id = $organizador_id");
    if (!$check || mysqli_num_rows($check) === 0) {
        $_SESSION['flash_msg'] = 'Evento não encontrado ou não pertence a você.';
        header('Location: organizador.php?tab=meus');
        exit;
    }

    // 2. Atualiza o status do certificado para todos os participantes no evento
    // Removendo a condição de status "Confirmado"
    $sql_update = "
        UPDATE inscricoes
        SET status_certificado = 'Concluído'
        WHERE evento_id = $id_evento
    ";

    if (mysqli_query($conn, $sql_update)) {
        $linhas_afetadas = mysqli_affected_rows($conn);
        $_SESSION['flash_msg'] = "Certificados marcados como 'Concluído' para $linhas_afetadas participantes do evento ID $id_evento.";
    } else {
        $_SESSION['flash_msg'] = 'Erro ao tentar marcar certificados: ' . mysqli_error($conn);
    }

    header('Location: organizador.php?tab=meus');
    exit;
}


        if (mysqli_query($conn, $sql_update)) {
            $linhas_afetadas = mysqli_affected_rows($conn);
            $_SESSION['flash_msg'] = "Certificados marcados como 'Concluído' para $linhas_afetadas participantes do evento ID $id_evento.";
        } else {
            $_SESSION['flash_msg'] = 'Erro ao tentar marcar certificados: ' . mysqli_error($conn);
        }

        header('Location: organizador.php?tab=meus');
        exit;
    }

    if ($acao === 'editar_evento') {
        $id_evento = (int) ($_POST['id_evento'] ?? 0);

        // Garante que o evento pertence a este organizador
        $check = mysqli_query($conn, "SELECT * FROM eventos WHERE id = $id_evento AND organizador_id = $organizador_id");
        if (!$check || mysqli_num_rows($check) === 0) {
            $_SESSION['flash_msg'] = 'Evento não encontrado ou não pertence a você.';
            header('Location: organizador.php?tab=meus');
            exit;
        }
        $eventoAtual = mysqli_fetch_assoc($check);

        // Campos editáveis
        $data_inicio = $_POST['data_inicio'] ?? '';
        $data_fim    = $_POST['data_fim'] ?? '';
        $hora_inicio = $_POST['hora_inicio'] ?? '';
        $hora_fim    = $_POST['hora_fim'] ?? '';

        $local_evento   = mysqli_real_escape_string($conn, $_POST['local_evento'] ?? '');
        $capacidade_max = (int) ($_POST['capacidade_max'] ?? 0);

        $publico_destinado_arr    = $_POST['publico_destinado'] ?? [];
        $publico_destinado    = mysqli_real_escape_string($conn, implode(',', $publico_destinado_arr));
        $cursos_participantes = ''; // Removido conforme solicitação

        $insc_inicio = $_POST['insc_inicio'] ?: null;
        $insc_fim    = $_POST['insc_fim'] ?: null;

        $valor = ($_POST['valor'] !== '' ? (float) $_POST['valor'] : 0);
        $link_pagamento = mysqli_real_escape_string($conn, $_POST['link_pagamento'] ?? '');
        $confirmacao_inscricao = mysqli_real_escape_string($conn, $_POST['confirmacao_inscricao'] ?? 'auto');

        $modalidades_arr = $_POST['modalidades'] ?? [];
        $modalidades = mysqli_real_escape_string($conn, implode(',', $modalidades_arr));

        $link_transmissao = mysqli_real_escape_string($conn, $_POST['link_transmissao'] ?? '');
        $forma_presenca   = mysqli_real_escape_string($conn, $_POST['forma_presenca'] ?? '');

        $carga_total       = ($_POST['carga_total'] !== '' ? (int) $_POST['carga_total'] : null);
        $carga_certificado = ($_POST['carga_certificado'] !== '' ? (int) $_POST['carga_certificado'] : null);
        $criterio_certificacao = mysqli_real_escape_string($conn, $_POST['criterio_certificacao'] ?? '');
        $texto_certificado     = mysqli_real_escape_string($conn, $_POST['texto_certificado'] ?? '');

        // Uploads (se não enviar novo, mantém o antigo)
        $banner = $eventoAtual['banner'];
        $novoBanner = upload_arquivo('banner_evento_ed', 'uploads/banners');
        if ($novoBanner) {
            $banner = $novoBanner;
        }

        $assinatura = $eventoAtual['assinatura'];
        $novaAssinatura = upload_arquivo('assinatura_ed', 'uploads/assinaturas');
        if ($novaAssinatura) {
            $assinatura = $novaAssinatura;
        }

        $layout_certificado = $eventoAtual['layout_certificado'];
        $novoLayout = upload_arquivo('layout_certificado_ed', 'uploads/certificados');
        if ($novoLayout) {
            $layout_certificado = $novoLayout;
        }

        $sql = "
            UPDATE eventos SET
                data_inicio = '$data_inicio',
                data_fim = " . ($data_fim ? "'$data_fim'" : "NULL") . ",
                hora_inicio = '$hora_inicio',
                hora_fim = " . ($hora_fim ? "'$hora_fim'" : "NULL") . ",
                local_evento = '$local_evento',
                capacidade_max = $capacidade_max,
            publico_destinado = '$publico_destinado',
            insc_inicio = " . ($insc_inicio ? "'$insc_inicio'" : "NULL") . ",
                insc_fim = " . ($insc_fim ? "'$insc_fim'" : "NULL") . ",
                valor = $valor,
                link_pagamento = '$link_pagamento',
                confirmacao_inscricao = '$confirmacao_inscricao',
                modalidades = '$modalidades',
                link_transmissao = '$link_transmissao',
                forma_presenca = '$forma_presenca',
                carga_total = " . ($carga_total !== null ? $carga_total : "NULL") . ",
                carga_certificado = " . ($carga_certificado !== null ? $carga_certificado : "NULL") . ",
                criterio_certificacao = '$criterio_certificacao',
                texto_certificado = '$texto_certificado',
                banner = " . ($banner ? "'$banner'" : "NULL") . ",
                assinatura = " . ($assinatura ? "'$assinatura'" : "NULL") . ",
                layout_certificado = " . ($layout_certificado ? "'$layout_certificado'" : "NULL") . "
            WHERE id = $id_evento AND organizador_id = $organizador_id
        ";

        mysqli_query($conn, $sql);

        $_SESSION['flash_msg'] = 'Evento atualizado com sucesso.';
        header('Location: organizador.php?tab=meus');
        exit;
    }

    // ---------------------------------------------
    // 3.3) Cancelar evento
    // ---------------------------------------------
    if ($acao === 'cancelar_evento') {
        $id_evento = (int) ($_POST['id_evento'] ?? 0);
        $justificativa = mysqli_real_escape_string($conn, $_POST['justificativa_cancelamento'] ?? '');

        // Garante que o evento pertence a este organizador
        $check = mysqli_query($conn, "SELECT id FROM eventos WHERE id = $id_evento AND organizador_id = $organizador_id");
        if (!$check || mysqli_num_rows($check) === 0) {
            $_SESSION['flash_msg'] = 'Evento não encontrado ou não pertence a você.';
            header('Location: organizador.php?tab=meus');
            exit;
        }

        $sql = "
            UPDATE eventos SET
                cancelado = 1,
                status = 'ENCERRADOS',
                justificativa_cancelamento = '$justificativa'
            WHERE id = $id_evento AND organizador_id = $organizador_id
        ";
        mysqli_query($conn, $sql);

        $_SESSION['flash_msg'] = 'Evento cancelado com sucesso.';
        header('Location: organizador.php?tab=meus');
        exit;
    }
}

// ---------------------------------------------------------
// 4) Endpoint AJAX para buscar dados de um evento
// ---------------------------------------------------------
if (isset($_GET['acao']) && $_GET['acao'] === 'get_evento' && isset($_GET['id'])) {
    $id = (int) $_GET['id'];
    $res = mysqli_query($conn, "SELECT * FROM eventos WHERE id = $id AND organizador_id = $organizador_id");
    header('Content-Type: application/json; charset=utf-8');
    if ($res && mysqli_num_rows($res) > 0) {
        echo json_encode(mysqli_fetch_assoc($res));
    } else {
        echo json_encode(null);
    }
    exit;
}

// ---------------------------------------------------------
// 5) Buscar os eventos deste organizador
// ---------------------------------------------------------
$query_eventos = "SELECT * FROM eventos WHERE organizador_id = $organizador_id ORDER BY criado_em DESC";
$result_eventos = mysqli_query($conn, $query_eventos);

// Controle da aba ativa
$tab = (isset($_GET['tab']) && $_GET['tab'] === 'meus') ? 'meus' : 'criar';

?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Academia+ | Área do Organizador</title>
    <link rel="stylesheet" href="styles.css">
    <!-- Font Awesome 6 (ícones) -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body>
    <!-- NAVBAR PADRÃO -->
    <header class="navbar">
        <div class="navbar__logo">
            <a href="index.php">
                <button type="button" class="btn btn-black">
                    <img src="img/logo.png" abbr title="Página Inicial">
                </button>
            </a>
            <div>
                <span>Gerenciamento de Eventos Instituto Federal Farroupilha</span>
            </div>
        </div>

        <div class="navbar__right">
            <nav class="navbar__menu">
                <a href="index.php">Início</a>
                <a href="validacao.php">Validar Certificado</a>
            </nav>

            <?php if (isset($_SESSION['usuario_id'])): ?>
                <a href="logout.php" class="navbar__login">Sair</a>
            <?php else: ?>
                <a href="login.php" class="navbar__login">Login</a>
            <?php endif; ?>
        </div>
    </header>

    <main class="page-wrapper">
        <section class="card">
            <h1 class="section-title">Área do Organizador</h1>

            <?php if ($mensagem): ?>
                <div class="toast-demo">
                    ✅ <?php echo htmlspecialchars($mensagem); ?> &nbsp;
                    <a href="organizador.php?tab=meus">
                        Ver meus eventos
                    </a>
                </div>
            <?php endif; ?>

            <!-- Abas: Criar Evento / Meus Eventos -->
            <div class="tabs">
                <input type="radio" name="org-tabs" id="tab1" <?php echo $tab === 'criar' ? 'checked' : ''; ?>>
                <input type="radio" name="org-tabs" id="tab2" <?php echo $tab === 'meus' ? 'checked' : ''; ?>>

                <div class="tabs__labels">
                    <label for="tab1">Criar Evento</label>
                    <label for="tab2">Meus Eventos</label>
                </div>

                <div class="tabs__content">
                    <!-- ABA 1: Criar Evento -->
                    <div id="panel1" class="tab-panel">
                        <h2 class="section-title">Cadastro de novo evento</h2>

                        <form method="post" enctype="multipart/form-data">
                            <input type="hidden" name="acao" value="criar_evento">

                            <!-- 1. Informações gerais -->
                            <h3 class="section-title">1. Informações gerais</h3>
                            <div class="form-grid-2">
                                <div>
                                    <label>Nome do evento</label>
                                    <input type="text" name="nome_evento" placeholder="Ex.: Semana Acadêmica de Computação" required>
                                </div>
                                <div>
                                    <label>Tipo de evento</label>
                                    <select name="tipo_evento" required>
                                        <option value="Palestra">Palestra</option>
                                        <option value="Minicurso">Minicurso</option>
                                        <option value="Semana acadêmica">Semana acadêmica</option>
                                        <option value="Workshop">Workshop</option>
                                    </select>
                                </div>
                            </div>

                            <label>Descrição</label>
                            <textarea name="descricao" placeholder="Descreva o objetivo do evento..." required></textarea>

                            <label>Área do conhecimento</label>
                            <input type="text" name="area_conhecimento" placeholder="Ex.: Ciências Exatas, Humanas, etc.">

                            <!-- 2. Banner -->
                            <h3 class="section-title">2. Banner do evento</h3>
                            <p class="section-subtitle">
                                Aqui o organizador irá carregar a imagem do banner de divulgação.
                            </p>
                            <label>Upload do banner (imagem)</label>
                            <input type="file" name="banner_evento" accept="image/*">

                            <!-- 3. Datas e local -->
                            <h3 class="section-title">3. Datas, horários e local</h3>
                            <div class="form-grid-2">
                                <div>
                                    <label>Data de início</label>
                                    <input type="date" name="data_inicio" required>
                                </div>
                                <div>
                                    <label>Data de término</label>
                                    <input type="date" name="data_fim">
                                </div>
                                <div>
                                    <label>Horário de início</label>
                                    <input type="time" name="hora_inicio" required>
                                </div>
                                <div>
                                    <label>Horário de término</label>
                                    <input type="time" name="hora_fim">
                                </div>
                            </div>

                            <div class="form-grid-2">
                                <div>
                                    <label>Local / ambiente reservado</label>
                                    <select name="local_evento" required>
                                        <option value="">Selecione um ambiente</option>
                                        <option value="Auditório Principal">Auditório Principal</option>
                                        <option value="Laboratório 1">Laboratório 1</option>
                                        <option value="Laboratório 2">Laboratório 2</option>
                                    </select>
                                    <p class="section-subtitle">
                                        (Futuramente integrado ao sistema de reservas da instituição.)
                                    </p>
                                </div>
                                <div>
                                    <label>Capacidade máxima</label>
                                    <input type="number" name="capacidade_max" placeholder="Ex.: 80">
                                </div>
                            </div>

                            <!-- 4. Público destinatário -->
<h3 class="section-title">4. Público destinado</h3>
<p class="section-subtitle">
    Marcar quem pode participar do evento.
</p>
<div class="inline-options">
    <label><input type="checkbox" name="publico_destinado[]" value="Professores"> Professores</label>
    <label><input type="checkbox" name="publico_destinado[]" value="Alunos"> Alunos</label>
    <label><input type="checkbox" name="publico_destinado[]" value="Comunidade em geral"> Comunidade em geral</label>
</div>

<!-- Seleção de cursos removida conforme solicitação. -->


                            <!-- 5. Inscrições e pagamento -->
                            <h3 class="section-title">5. Inscrições e pagamento</h3>
                            <div class="form-grid-2">
                                <div>
                                    <label>Início das inscrições</label>
                                    <input type="date" name="insc_inicio">
                                </div>
                                <div>
                                    <label>Fim das inscrições</label>
                                    <input type="date" name="insc_fim">
                                </div>
                                <div>
                                    <label>Valor (R$)</label>
                                    <input type="number" step="0.01" name="valor" placeholder="0,00 para gratuito">
                                </div>
                                <div>
                                    <label>Link/código para pagamento (Pix etc.)</label>
                                    <input type="text" name="link_pagamento" placeholder="Cole aqui o link ou código Pix">
                                </div>
                            </div>

                            <label>Confirmação automática da inscrição</label>
                            <select name="confirmacao_inscricao">
                                <option value="auto">Inscrição confirmada automaticamente</option>
                                <option value="aprovacao_organizador">Precisa de aprovação do organizador</option>
                            </select>

                            <!-- 6. Modalidade e presença -->
                            <h3 class="section-title">6. Modalidade e presença</h3>
                            <p class="section-subtitle">
                                Modalidade do evento e forma de presença.
                            </p>
                            <div class="inline-options">
                                <label><input type="checkbox" name="modalidades[]" value="Presencial"> Presencial</label>
                                <label><input type="checkbox" name="modalidades[]" value="Online"> Online</label>
                                <label><input type="checkbox" name="modalidades[]" value="Híbrido"> Híbrido</label>
                            </div>

                            <label>Link de transmissão (caso online)</label>
                            <input type="text" name="link_transmissao" placeholder="Cole o link da transmissão (Teams, Meet, etc.)">

                            <label>Forma de presença</label>
                            <select name="forma_presenca">
                                <option value="QR Code">QR Code (check-in/check-out)</option>
                                <option value="Manual">Controle manual de presença</option>
                            </select>

                            <!-- 7. Certificado -->
                            <h3 class="section-title">7. Certificado</h3>
                            <p class="section-subtitle">
                                Use as variáveis <strong>$participante</strong>, <strong>$evento</strong>, <strong>$cargaHoraria</strong>.
                            </p>

                            <div class="form-grid-2">
                                <div>
                                    <label>Carga horária total do evento (h)</label>
                                    <input type="number" name="carga_total" placeholder="Ex.: 8">
                                </div>
                                <div>
                                    <label>Carga horária a constar no certificado (h)</label>
                                    <input type="number" name="carga_certificado" placeholder="Ex.: 6">
                                </div>
                            </div>

                            <label>Critério de certificação</label>
                            <textarea name="criterio_certificacao" placeholder="Ex.: presença mínima de 75%, participação em X dias..."></textarea>

                            <label>Assinatura digital (imagem)</label>
                            <input type="file" name="assinatura" accept="image/*">

                            <label>Texto do certificado (com variáveis)</label>
                            <textarea id="texto_certificado" name="texto_certificado" placeholder="Ex.: Certificamos que $participante participou do evento $evento com carga horária de $cargaHoraria."></textarea>

                            <div class="section-subtitle" id="preview_certificado">
                                Prévia do certificado aparecerá aqui.
                            </div>

                            <label>Layout do certificado (imagem de fundo)</label>
                            <input type="file" name="layout_certificado" accept="image/*">

                            <!-- 8. Resumo e botão -->
                            <h3 class="section-title">8. Resumo e publicação</h3>
                            <p class="section-subtitle">
                                Ao criar, o evento será enviado para a administração (<strong>admin.php</strong>) para aprovação.
                            </p>

                            <button class="btn" type="submit">Criar evento</button>
                        </form>
                    </div>

                    <!-- ABA 2: Meus eventos -->
                    <div id="panel2" class="tab-panel">
                        <h2 class="section-title">Meus eventos</h2>
                        <p class="section-subtitle">
                            Listagem de eventos do organizador, com status e ações.
                        </p>

                        <button class="btn" id="btnCriarNovoEvento">Criar novo evento</button>

                        <table class="table">
                            <tr>
                                <th>Nome</th>
                                <th>Período</th>
                                <th>Status</th>
                                <th>Ações</th>
                            </tr>
                            <?php if ($result_eventos && mysqli_num_rows($result_eventos) > 0): ?>
                                <?php while ($ev = mysqli_fetch_assoc($result_eventos)): ?>
                                    <?php
                                        $periodo = '';
                                        if (!empty($ev['data_inicio']) && !empty($ev['data_fim'])) {
                                            $periodo = date('d/m/Y', strtotime($ev['data_inicio'])) . ' - ' . date('d/m/Y', strtotime($ev['data_fim']));
                                        } elseif (!empty($ev['data_inicio'])) {
                                            $periodo = date('d/m/Y', strtotime($ev['data_inicio']));
                                        }

                                        $status = strtoupper($ev['status']);
                                        $classe = 'badge--gray';
                                        if ($sstatus = 'AGUARDANDO APROVAÇÃO') $classe = 'badge--orange';
                                        if ($status === 'APROVADOS')             $classe = 'badge--green';
                                        if ($status === 'NÃO APROVADOS' || $status === 'NAO APROVADOS') $classe = 'badge--red';
                                        if ($status === 'INSCRIÇÕES ABERTAS' || $status === 'INSCRICOES ABERTAS') $classe = 'badge--green';
                                        if ($status === 'EM ANDAMENTO')          $classe = 'badge--orange';
                                        if ($status === 'ENCERRADOS')            $classe = 'badge--gray';
                                    ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($ev['nome']); ?></td>
                                        <td><?php echo htmlspecialchars($periodo); ?></td>
                                        <td>
                                            <span class="badge <?php echo $classe; ?>">
                                                <?php echo htmlspecialchars($status); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <button class="btn-icon btn-editar" data-id="<?php echo $ev['id']; ?>" title="Editar">
                                                <i class="fa-regular fa-pen-to-square"></i>
                                            </button>
                                            <button class="btn-icon btn-ver" data-id="<?php echo $ev['id']; ?>" title="Visualizar">
                                                <i class="fa-regular fa-eye"></i>
                                            </button>
                                            <button class="btn-icon btn-cancelar" data-id="<?php echo $ev['id']; ?>" title="Cancelar">
                                                <i class="fa-solid fa-ban"></i>
                                            </button>
                                            <form method="POST" action="organizador.php" style="display: inline;" onsubmit="return confirm('Tem certeza que deseja enviar os certificados para todos os participantes inscritos neste evento?');">
                                                <input type="hidden" name="acao" value="enviar_certificados">
                                                <input type="hidden" name="id_evento" value="<?php echo $ev['id']; ?>">
                                                <button type="submit" class="btn-icon" title="Enviar Certificados">
                                                    <i class="fa-solid fa-certificate"></i>
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="4">Você ainda não cadastrou nenhum evento.</td>
                                </tr>
                            <?php endif; ?>
                        </table>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <!-- MODAL EDITAR EVENTO -->
    <dialog id="modalEditar" class="modal">
        <div class="card">
            <button type="button" class="modal-close" id="closeEditarX">✕</button>
            <h2 class="section-title">Editar evento</h2>
            <form method="post" enctype="multipart/form-data">
                <input type="hidden" name="acao" value="editar_evento">
                <input type="hidden" name="id_evento" id="ed_id_evento">

                <div class="form-grid-2">
                    <div>
                        <label>Nome do evento</label>
                        <input type="text" id="ed_nome_evento" disabled>
                    </div>
                    <div>
                        <label>Tipo de evento</label>
                        <input type="text" id="ed_tipo_evento" disabled>
                    </div>
                </div>

                <label>Descrição</label>
                <textarea id="ed_descricao" disabled></textarea>

                <label>Área do conhecimento</label>
                <input type="text" id="ed_area_conhecimento" disabled>

                <h3 class="section-title">Banner e período</h3>
                <label>Banner do evento (imagem)</label>
                <input type="file" name="banner_evento_ed" accept="image/*">

                <div class="form-grid-2">
                    <div>
                        <label>Data de início</label>
                        <input type="date" name="data_inicio" id="ed_data_inicio">
                    </div>
                    <div>
                        <label>Data de término</label>
                        <input type="date" name="data_fim" id="ed_data_fim">
                    </div>
                    <div>
                        <label>Horário de início</label>
                        <input type="time" name="hora_inicio" id="ed_hora_inicio">
                    </div>
                    <div>
                        <label>Horário de término</label>
                        <input type="time" name="hora_fim" id="ed_hora_fim">
                    </div>
                </div>

                <h3 class="section-title">Local e capacidade</h3>
                <div class="form-grid-2">
                    <div>
                        <label>Local / ambiente reservado</label>
                        <input type="text" name="local_evento" id="ed_local_evento">
                    </div>
                    <div>
                        <label>Capacidade máxima</label>
                        <input type="number" name="capacidade_max" id="ed_capacidade_max">
                    </div>
                </div>

                <h3 class="section-title">Público destinado</h3>
                <div class="inline-options">
                    <label><input type="checkbox" name="publico_destinado[]" value="Professores" class="ed_publico"> Professores</label>
                    <label><input type="checkbox" name="publico_destinado[]" value="Alunos" class="ed_publico"> Alunos</label>
                    <label><input type="checkbox" name="publico_destinado[]" value="Comunidade em geral" class="ed_publico"> Comunidade em geral</label>
                </div>

<!-- Seleção de cursos removida conforme solicitação. -->

                <h3 class="section-title">Inscrições e pagamento</h3>
                <div class="form-grid-2">
                    <div>
                        <label>Início das inscrições</label>
                        <input type="date" name="insc_inicio" id="ed_insc_inicio">
                    </div>
                    <div>
                        <label>Fim das inscrições</label>
                        <input type="date" name="insc_fim" id="ed_insc_fim">
                    </div>
                    <div>
                        <label>Valor (R$)</label>
                        <input type="number" step="0.01" name="valor" id="ed_valor">
                    </div>
                    <div>
                        <label>Link/código para pagamento</label>
                        <input type="text" name="link_pagamento" id="ed_link_pagamento">
                    </div>
                </div>

                <label>Confirmação automática da inscrição</label>
                <select name="confirmacao_inscricao" id="ed_confirmacao_inscricao">
                    <option value="auto">Inscrição confirmada automaticamente</option>
                    <option value="aprovacao_organizador">Precisa de aprovação do organizador</option>
                </select>

                <h3 class="section-title">Modalidade e certificado</h3>
                <div class="inline-options">
                    <label><input type="checkbox" name="modalidades[]" value="Presencial" class="ed_modalidade"> Presencial</label>
                    <label><input type="checkbox" name="modalidades[]" value="Online" class="ed_modalidade"> Online</label>
                    <label><input type="checkbox" name="modalidades[]" value="Híbrido" class="ed_modalidade"> Híbrido</label>
                </div>

                <label>Link de transmissão (caso online)</label>
                <input type="text" name="link_transmissao" id="ed_link_transmissao">

                <label>Forma de presença</label>
                <select name="forma_presenca" id="ed_forma_presenca">
                    <option value="QR Code">QR Code (check-in/check-out)</option>
                    <option value="Manual">Controle manual de presença</option>
                </select>

                <div class="form-grid-2">
                    <div>
                        <label>Carga horária total (h)</label>
                        <input type="number" name="carga_total" id="ed_carga_total">
                    </div>
                    <div>
                        <label>Carga horária do certificado (h)</label>
                        <input type="number" name="carga_certificado" id="ed_carga_certificado">
                    </div>
                </div>

                <label>Critério de certificação</label>
                <textarea name="criterio_certificacao" id="ed_criterio_certificacao"></textarea>

                <label>Texto do certificado</label>
                <textarea name="texto_certificado" id="ed_texto_certificado"></textarea>

                <label>Assinatura digital (imagem)</label>
                <input type="file" name="assinatura_ed" accept="image/*">

                <label>Layout do certificado (imagem de fundo)</label>
                <input type="file" name="layout_certificado_ed" accept="image/*">

                <div>
                    <button type="button" class="btn" id="btnFecharEditar">Fechar</button>
                    <button type="submit" class="btn">Salvar alterações</button>
                </div>
            </form>
        </div>
    </dialog>

    <!-- MODAL VISUALIZAR EVENTO -->
    <dialog id="modalVisualizar" class="modal">
        <div class="card">
            <button type="button" class="modal-close" id="closeVisualizarX">✕</button>
            <h2 class="section-title">Visualizar evento</h2>
            <div id="vis_conteudo"></div>

            <h3 class="section-title">Justificativa da administração</h3>
            <p id="vis_justificativa"></p>

            <div>
                <button type="button" class="btn" id="btnFecharVisualizar">Fechar</button>
            </div>
        </div>
    </dialog>

    <!-- MODAL CANCELAR EVENTO -->
    <dialog id="modalCancelar" class="modal">
        <div class="card">
            <button type="button" class="modal-close" id="closeCancelarX">✕</button>
            <h2 class="section-title">Cancelar evento</h2>
            <form method="post">
                <input type="hidden" name="acao" value="cancelar_evento">
                <input type="hidden" name="id_evento" id="cancelar_id_evento">

                <label>Justificativa do organizador</label>
                <textarea name="justificativa_cancelamento" required placeholder="Explique o motivo do cancelamento..."></textarea>

                <div>
                    <button type="button" class="btn" id="btnFecharCancelar">Voltar</button>
                    <button type="submit" class="btn">Confirmar cancelamento</button>
                </div>
            </form>
        </div>
    </dialog>

    <script>

                // ===========================================
        // MULTI-SELECT DE CURSOS (COM CHECKBOX + CHIPS)
        // ===========================================
        (function () {
            const btnToggle = document.getElementById('cursosToggle');
            const dropdown  = document.getElementById('cursosDropdown');
            const hiddenSel = document.getElementById('cursosHidden');
            const chipsBox  = document.getElementById('cursosSelecionados');

            if (!btnToggle || !dropdown || !hiddenSel || !chipsBox) return;

            // Abrir / fechar dropdown
            btnToggle.addEventListener('click', function (e) {
                e.stopPropagation();
                dropdown.classList.toggle('is-open');
            });

            // Fechar dropdown ao clicar fora
            document.addEventListener('click', function (e) {
                if (!dropdown.contains(e.target) && e.target !== btnToggle) {
                    dropdown.classList.remove('is-open');
                }
            });

            function addOptionToHidden(value) {
                // Verifica se já existe
                for (let i = 0; i < hiddenSel.options.length; i++) {
                    if (hiddenSel.options[i].value === value) {
                        hiddenSel.options[i].selected = true;
                        return;
                    }
                }
                // Se não existir, cria
                const opt = new Option(value, value, true, true);
                hiddenSel.add(opt);
            }

            function removeOptionFromHidden(value) {
                for (let i = hiddenSel.options.length - 1; i >= 0; i--) {
                    if (hiddenSel.options[i].value === value) {
                        hiddenSel.remove(i);
                    }
                }
            }

            function createChip(value) {
                // Evita chip duplicado
                if (chipsBox.querySelector('[data-value="'+value+'"]')) return;

                const chip = document.createElement('span');
                chip.className = 'chip';
                chip.dataset.value = value;
                chip.innerHTML = `
                    ${value}
                    <button type="button" class="chip__remove">&times;</button>
                `;
                chipsBox.appendChild(chip);

                // Remover ao clicar no X
                chip.querySelector('.chip__remove').addEventListener('click', function () {
                    chip.remove();
                    // Desmarca checkbox correspondente
                    const chk = dropdown.querySelector('input.cursos-option[value="'+value+'"]');
                    if (chk) chk.checked = false;
                    removeOptionFromHidden(value);
                });
            }

            function removeChip(value) {
                const chip = chipsBox.querySelector('[data-value="'+value+'"]');
                if (chip) chip.remove();
            }

            // Quando marcar/desmarcar um checkbox da lista
            dropdown.querySelectorAll('input.cursos-option').forEach(chk => {
                chk.addEventListener('change', function () {
                    const value = this.value;

                    if (this.checked) {
                        addOptionToHidden(value);
                        createChip(value);
                    } else {
                        removeOptionFromHidden(value);
                        removeChip(value);
                    }
                });
            });
        })();

        // Botão "Criar novo evento" -> vai para a aba de criação
        document.getElementById('btnCriarNovoEvento')?.addEventListener('click', function () {
            document.getElementById('tab1').checked = true;
        });

        // Prévia do texto do certificado
        const txtCert = document.getElementById('texto_certificado');
        const prevCert = document.getElementById('preview_certificado');
        function atualizarPreviewCert() {
            if (!txtCert || !prevCert) return;
            let t = txtCert.value || '';
            t = t.replace(/\$participante/g, 'Fulano da Silva');
            t = t.replace(/\$evento/g, 'Semana Acadêmica de Tecnologia');
            t = t.replace(/\$cargaHoraria/g, '8h');
            prevCert.textContent = t || 'Prévia do certificado aparecerá aqui.';
        }
        txtCert?.addEventListener('input', atualizarPreviewCert);
        atualizarPreviewCert();

        // Funções auxiliares de modal (usando o elemento nativo <dialog>)
        function abrirModal(id) {
            const m = document.getElementById(id);
            if (m && m.tagName === 'DIALOG') {
                m.showModal();
            }
        }
        function fecharModal(id) {
            const m = document.getElementById(id);
            if (m && m.tagName === 'DIALOG') {
                m.close();
            }
        }

        // Garante que os modais estão fechados ao carregar a página
        document.addEventListener('DOMContentLoaded', () => {
            document.querySelectorAll('.modal').forEach(m => {
                if (m.tagName === 'DIALOG') {
                    m.close();
                }
            });
        });

        // Editar evento (carrega dados via AJAX e abre modal)
        document.querySelectorAll('.btn-editar').forEach(btn => {
            btn.addEventListener('click', () => {
                const id = btn.getAttribute('data-id');
                fetch('organizador.php?acao=get_evento&id=' + id)
                    .then(r => r.json())
                    .then(ev => {
                        if (!ev) return;
                        document.getElementById('ed_id_evento').value = ev.id;
                        document.getElementById('ed_nome_evento').value = ev.nome || '';
                        document.getElementById('ed_tipo_evento').value = ev.tipo_evento || '';
                        document.getElementById('ed_descricao').value = ev.descricao || '';
                        document.getElementById('ed_area_conhecimento').value = ev.area_conhecimento || '';

                        document.getElementById('ed_data_inicio').value = ev.data_inicio || '';
                        document.getElementById('ed_data_fim').value = ev.data_fim || '';
                        document.getElementById('ed_hora_inicio').value = ev.hora_inicio || '';
                        document.getElementById('ed_hora_fim').value = ev.hora_fim || '';
                        document.getElementById('ed_local_evento').value = ev.local_evento || '';
                        document.getElementById('ed_capacidade_max').value = ev.capacidade_max || '';

                        // Público destinado (checkboxes)
                        const pubs = (ev.publico_destinado || '').split(',');
                        document.querySelectorAll('.ed_publico').forEach(chk => {
                            chk.checked = pubs.includes(chk.value);
                        });

                        // Cursos participantes (multi select)
                        const cursos = (ev.cursos_participantes || '').split(',');
                        const selCursos = document.getElementById('ed_cursos_participantes');
                        Array.from(selCursos.options).forEach(opt => {
                            opt.selected = cursos.includes(opt.value);
                        });

                        // Inscrições / pagamento
                        document.getElementById('ed_insc_inicio').value = ev.insc_inicio || '';
                        document.getElementById('ed_insc_fim').value = ev.insc_fim || '';
                        document.getElementById('ed_valor').value = ev.valor || '';
                        document.getElementById('ed_link_pagamento').value = ev.link_pagamento || '';
                        document.getElementById('ed_confirmacao_inscricao').value = ev.confirmacao_inscricao || 'auto';

                        // Modalidades
                        const mods = (ev.modalidades || '').split(',');
                        document.querySelectorAll('.ed_modalidade').forEach(chk => {
                            chk.checked = mods.includes(chk.value);
                        });

                        document.getElementById('ed_link_transmissao').value = ev.link_transmissao || '';
                        document.getElementById('ed_forma_presenca').value = ev.forma_presenca || 'QR Code';
                        document.getElementById('ed_carga_total').value = ev.carga_total || '';
                        document.getElementById('ed_carga_certificado').value = ev.carga_certificado || '';
                        document.getElementById('ed_criterio_certificacao').value = ev.criterio_certificacao || '';
                        document.getElementById('ed_texto_certificado').value = ev.texto_certificado || '';

                        abrirModal('modalEditar');
                    });
            });
        });
        document.getElementById('btnFecharEditar')?.addEventListener('click', () => fecharModal('modalEditar'));
        document.getElementById('closeEditarX')?.addEventListener('click', () => fecharModal('modalEditar'));

        // Visualizar evento
        document.querySelectorAll('.btn-ver').forEach(btn => {
            btn.addEventListener('click', () => {
                const id = btn.getAttribute('data-id');
                fetch('organizador.php?acao=get_evento&id=' + id)
                    .then(r => r.json())
                    .then(ev => {
                        if (!ev) return;
                        const cont = document.getElementById('vis_conteudo');
                        const just = document.getElementById('vis_justificativa');

                        const periodo =
                            (ev.data_inicio ? new Date(ev.data_inicio).toLocaleDateString('pt-BR') : '') +
                            (ev.data_fim ? ' - ' + new Date(ev.data_fim).toLocaleDateString('pt-BR') : '');

                        cont.innerHTML = `
                            <p><strong>Nome:</strong> ${ev.nome || ''}</p>
                            <p><strong>Tipo:</strong> ${ev.tipo_evento || ''}</p>
                            <p><strong>Descrição:</strong> ${ev.descricao || ''}</p>
                            <p><strong>Área do conhecimento:</strong> ${ev.area_conhecimento || ''}</p>
                            <p><strong>Período:</strong> ${periodo}</p>
                            <p><strong>Horário:</strong> ${(ev.hora_inicio || '') + ' - ' + (ev.hora_fim || '')}</p>
                            <p><strong>Local:</strong> ${ev.local_evento || ''}</p>
                            <p><strong>Capacidade:</strong> ${ev.capacidade_max || ''}</p>
                            <p><strong>Público destinado:</strong> ${(ev.publico_destinado || '').replaceAll(',', ', ')}</p>
                            <p><strong>Cursos participantes:</strong> ${(ev.cursos_participantes || '').replaceAll(',', ', ')}</p>
                            <p><strong>Inscrições:</strong> ${(ev.insc_inicio || '') + ' até ' + (ev.insc_fim || '')}</p>
                            <p><strong>Valor:</strong> R$ ${ev.valor || 0}</p>
                            <p><strong>Modalidades:</strong> ${(ev.modalidades || '').replaceAll(',', ', ')}</p>
                            <p><strong>Forma de presença:</strong> ${ev.forma_presenca || ''}</p>
                            <p><strong>Carga horária total:</strong> ${ev.carga_total || ''}</p>
                            <p><strong>Carga no certificado:</strong> ${ev.carga_certificado || ''}</p>
                            <p><strong>Critério de certificação:</strong> ${ev.criterio_certificacao || ''}</p>
                            <p><strong>Status:</strong> ${ev.status || ''}</p>
                        `;

                        just.textContent = ev.justificativa_admin || 'Sem justificativa registrada pela administração.';

                        abrirModal('modalVisualizar');
                    });
            });
        });
        document.getElementById('btnFecharVisualizar')?.addEventListener('click', () => fecharModal('modalVisualizar'));
        document.getElementById('closeVisualizarX')?.addEventListener('click', () => fecharModal('modalVisualizar'));

        // Cancelar evento
        document.querySelectorAll('.btn-cancelar').forEach(btn => {
            btn.addEventListener('click', () => {
                const id = btn.getAttribute('data-id');
                document.getElementById('cancelar_id_evento').value = id;
                abrirModal('modalCancelar');
            });
        });
        document.getElementById('btnFecharCancelar')?.addEventListener('click', () => fecharModal('modalCancelar'));
        document.getElementById('closeCancelarX')?.addEventListener('click', () => fecharModal('modalCancelar'));
    </script>
</body>
</html>
