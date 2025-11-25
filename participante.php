<?php
// Conectar ao banco de dados
include('config.php');

// Consultar eventos disponíveis para o participante (com base no curso)
session_start();

// Garante que o usuário esteja logado como participante
if (!isset($_SESSION['usuario_id']) || ($_SESSION['usuario_tipo'] ?? '') !== 'Participante') {
    header('Location: login.php');
    exit;
}

$participante_id = $_SESSION['usuario_id']; // ID do participante logado
$tipo_usuario    = $_SESSION['usuario_tipo']; // normalmente "Participante"

// Consultar os eventos disponíveis para o participante (sem filtro de curso)
// O filtro será apenas por público destinado (se houver) e status de inscrição.
$query_eventos = "
    SELECT *
    FROM eventos
    WHERE
        (cancelado = 0 OR cancelado IS NULL)
        AND (publico_destinado IS NULL
             OR publico_destinado = ''
             OR publico_destinado LIKE '%Participante%')
        AND (insc_inicio IS NULL OR insc_inicio <= CURDATE())
        AND (insc_fim IS NULL OR insc_fim >= CURDATE())
    ORDER BY data_inicio DESC
";
$result_eventos = mysqli_query($conn, $query_eventos);

// Consultar os eventos em que o participante está inscrito
$query_inscricoes = "SELECT * FROM inscricoes WHERE participante_id = '$participante_id'";
$result_inscricoes = mysqli_query($conn, $query_inscricoes);
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Academia+ | Área do Participante</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>
    <header class="navbar">
        <div class="navbar__logo">
            <a href="index.php">
                <button type="button" class="btn btn-black">
                    <img src="img/logo.png" alt="Página Inicial">
                </button>
            </a>
            <div>
                <span>Gerenciamento de Eventos Instituto Federal Farroupilha</span>
            </div>
        </div>

        <div class="navbar__right">
            <nav class="navbar__menu">
                <a href="index.php">Início</a>
                <a href="eventos.php">Eventos</a>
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
            <h1 class="section-title">Área do Participante</h1>

            <div class="tabs">
                <input type="radio" name="part-tabs" id="tab1" checked>
                <input type="radio" name="part-tabs" id="tab2">
                <input type="radio" name="part-tabs" id="tab3">

                <div class="tabs__labels">
                    <label for="tab1">Eventos disponíveis</label>
                    <label for="tab2">Meus eventos</label>
                    <label for="tab3">Meus certificados</label>
                </div>

                <div class="tabs__content">
                    <!-- TAB 1 - Eventos disponíveis -->
                    <div id="panel1" class="tab-panel">
                        <h2 class="section-title">Eventos com inscrição aberta</h2>

                        <div class="card-grid">
                            <?php if ($result_eventos && mysqli_num_rows($result_eventos) > 0): ?>
                                <?php while ($evento = mysqli_fetch_assoc($result_eventos)): ?>
                                    <div class="card">
                                        <h3><?php echo htmlspecialchars($evento['nome']); ?></h3>
                                        <p class="section-subtitle">
                                            <?php echo date('d/m/Y', strtotime($evento['data_inicio'])); ?>
                                            <?php if (!empty($evento['data_fim']) && $evento['data_fim'] !== $evento['data_inicio']): ?>
                                                a <?php echo date('d/m/Y', strtotime($evento['data_fim'])); ?>
                                            <?php endif; ?>
                                            · <?php echo htmlspecialchars($evento['local_evento']); ?>
                                        </p>
                                        <?php if (!empty($evento['descricao'])): ?>
                                            <p><?php echo nl2br(htmlspecialchars($evento['descricao'])); ?></p>
                                        <?php endif; ?>

                                        <!-- Aqui você pode apontar para um script de inscrição, ex: inscrever_evento.php -->
                                        <form action="inscrever_evento.php" method="get">
    <input type="hidden" name="id" value="<?php echo $evento['id']; ?>">
    <button type="submit" class="btn">Inscrever-se</button>
</form>
                                    </div>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <p class="section-subtitle">
                                    Ainda não há eventos disponíveis no momento.
                                </p>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- TAB 2 - Meus eventos -->
                    <div id="panel2" class="tab-panel">
                        <h2 class="section-title">Meus eventos</h2>
                        <table class="table">
                            <tr>
                                <th>Evento</th>
                                <th>Data / horário</th>
                                <th>Status</th>
                                <th>Presença</th>
                            </tr>

                            <?php if ($result_inscricoes && mysqli_num_rows($result_inscricoes) > 0): ?>
                                <?php while ($inscricao = mysqli_fetch_assoc($result_inscricoes)): ?>
                                    <?php
                                        // Consultar o evento
                                        $evento_id = $inscricao['evento_id'];
                                        $query_evento = "SELECT * FROM eventos WHERE id = '$evento_id'";
                                        $evento_result = mysqli_query($conn, $query_evento);
                                        $evento = $evento_result ? mysqli_fetch_assoc($evento_result) : null;
                                    ?>
                                    <?php if ($evento): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($evento['nome']); ?></td>
                                            <td>
                                                <?php echo date('d/m/Y', strtotime($evento['data_inicio'])); ?>
                                                <?php if (!empty($evento['hora_inicio'])): ?>
                                                    · <?php echo substr($evento['hora_inicio'], 0, 5); ?>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <span class="badge badge--green">
                                                    <?php echo htmlspecialchars($inscricao['status']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <?php if ($evento['data_inicio'] == date('Y-m-d')): ?>
                                                    <button class="btn btn--outline">Check-in</button>
                                                    <button class="btn btn--outline">Check-out</button>
                                                <?php endif; ?>

                                                <?php if ($inscricao['status_certificado'] === 'Concluído'): ?>
                                                    <button class="btn btn--outline">Ver Certificado</button>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endif; ?>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="4">Você ainda não está inscrito em nenhum evento.</td>
                                </tr>
                            <?php endif; ?>
                        </table>
                    </div>

                    <!-- TAB 3 - Meus certificados (exemplo estático) -->
                    <div id="panel3" class="tab-panel">
                        <h2 class="section-title">Meus certificados</h2>
                        <table class="table">
                            <tr>
                                <th>Evento</th>
                                <th>Carga horária</th>
                                <th>Código</th>
                                <th>Ações</th>
                            </tr>
                            
                        </table>
                    </div>

                </div> <!-- .tabs__content -->
            </div> <!-- .tabs -->
        </section>
    </main>
</body>
</html>
