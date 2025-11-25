<?php
session_start();

	if (!isset($_SESSION['usuario_id']) || $_SESSION['usuario_tipo'] !== 'Administrador') {
	    header('Location: login.php');
	    exit;
	}
	
	include 'config.php';
	
	// 1. Obter Estatísticas
	$sql_eventos = "SELECT COUNT(*) as total FROM eventos WHERE status = 'APROVADO'";
	$result_eventos = mysqli_query($conn, $sql_eventos);
	$eventos_total = mysqli_fetch_assoc($result_eventos)['total'];
	
	$sql_participantes = "SELECT COUNT(*) as total FROM usuarios WHERE tipo_cadastro = 'Participante' AND status_aprovacao = 'Aprovado'";
	$result_participantes = mysqli_query($conn, $sql_participantes);
	$participantes_total = mysqli_fetch_assoc($result_participantes)['total'];
	
	$sql_certificados = "SELECT COUNT(*) as total FROM certificados";
	$result_certificados = mysqli_query($conn, $sql_certificados);
	$certificados_total = mysqli_fetch_assoc($result_certificados)['total'];
	
	$stats = [
	    'eventos_total' => $eventos_total,
	    'participantes_total' => $participantes_total,
	    'certificados_total' => $certificados_total
	];
	
	// 2. Obter Eventos Pendentes (para a próxima fase)
	$sql_eventos_pendentes = "SELECT id, nome FROM eventos WHERE status = 'AGUARDANDO APROVAÇÃO' ORDER BY criado_em ASC";
	$result_eventos_pendentes = mysqli_query($conn, $sql_eventos_pendentes);
	
	// Fechar a conexão após obter todos os dados necessários
	mysqli_close($conn);
	
	?>

<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <title>Academia+ | Área do Administrador</title>
    <link rel="stylesheet" href="styles.css">
	    <script>
	        function openUserManagement(tipo, status) {
	            // Abre uma nova janela para o gerenciamento de usuários
	            window.open('user_management.php?tipo=' + tipo + '&status=' + status, '_blank', 'width=800,height=600,scrollbars=yes');
	        }
	
	        async function viewEventDetails(id) {
	            const response = await fetch(`event_process.php?action=get_event_details&id=${id}`);
	            const event = await response.json();
	            
	            if (event) {
	                alert(
	                    "Detalhes do Evento:\n" +
	                    "Nome: " + event.nome + "\n" +
	                    "Organizador: " + event.nome_organizador + "\n" +
	                    "Descrição: " + event.descricao.substring(0, 100) + "..." + "\n" +
	                    "Status: " + event.status + "\n" +
	                    "Data Início: " + event.data_inicio + "\n" +
	                    "Local: " + event.local_evento
	                    // Adicionar mais detalhes conforme necessário
	                );
	            } else {
	                alert("Detalhes do evento não encontrados.");
	            }
	        }
	
	        async function approveEvent(id) {
	            if (confirm('Tem certeza que deseja APROVAR este evento?')) {
	                const response = await fetch('event_process.php', {
	                    method: 'POST',
	                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
	                    body: `action=approve_event&id=${id}`
	                });
	                const result = await response.json();
	                alert(result.message);
	                if (result.success) {
	                    window.location.reload();
	                }
	            }
	        }
	
	        async function rejectEvent(id) {
	            const justificativa = prompt('Por favor, insira a justificativa para a recusa do evento:');
	            if (justificativa !== null && justificativa.trim() !== '') {
	                const response = await fetch('event_process.php', {
	                    method: 'POST',
	                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
	                    body: `action=reject_event&id=${id}&justificativa=${encodeURIComponent(justificativa)}`
	                });
	                const result = await response.json();
	                alert(result.message);
	                if (result.success) {
	                    window.location.reload();
	                }
	            } else if (justificativa !== null) {
	                alert('A justificativa é obrigatória para recusar o evento.');
	            }
	        }
	    </script>
</head>

<body>
    <!-- NAVBAR FIXA EM TODAS AS PÁGINAS -->
    <header class="navbar">
        <div class="navbar__logo">
            <a href="index.php">
                <button type="button" class="btn btn-black"><img src="img/logo.png" abbr title="Página Inicial"></button>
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
        <!-- Visão geral do administrador -->
        <section class="card">
            <h1 class="section-title">Painel do Administrador</h1>
            <p class="section-subtitle">Área administrativa para direção ou núcleo acadêmico da instituição administrar usuários e eventos criados.</p>

            <div class="card-grid">
                <!-- Card Gerenciar usuários -->
                <div class="card">
                    <h2 class="section-title">Gerenciar usuários</h2>
                    <p class="section-subtitle">
                        Aprovar funcionários, aprovar participantes e criar perfis de administrador.
                    </p>
                    <ul style="font-size:0.9rem; padding-left:1.1rem;">
                        <li>Aprovar solicitações de organizadores.</li>
                        <li>Validar participantes da instituição.</li>
                        <li>Definir usuários com perfil de administrador.</li>
                    </ul>
                    <button class="btn btn--outline" onclick="openUserManagement('Administrador', 'Aprovado')">Administradores (Aprovados)</button>
                    <button class="btn btn--outline" onclick="openUserManagement('Organizador', 'Aprovado')">Organizadores (Aprovados)</button>
                    <button class="btn btn--outline" onclick="openUserManagement('Participante', 'Aprovado')">Participantes (Aprovados)</button>
                    <button class="btn btn--primary" onclick="openUserManagement('Todos', 'Pendente')">Aprovações Pendentes</button>
                </div>

                <!-- Card Estatísticas -->
                <div class="card">
                    <h2 class="section-title">Ver estatísticas</h2>
                    <p class="section-subtitle">
                        Números gerais do sistema (dados fictícios no protótipo).
                    </p>
	                    <table class="table">
	                        <tr>
	                            <th>Indicador</th>
	                            <th>Valor</th>
	                        </tr>
	                        <tr>
	                            <td>Número de eventos</td>
	                            <td><?php echo $stats['eventos_total']; ?></td>
	                        </tr>
	                        <tr>
	                            <td>Participantes cadastrados</td>
	                            <td><?php echo $stats['participantes_total']; ?></td>
	                        </tr>
	                        <tr>
	                            <td>Certificados emitidos</td>
	                            <td><?php echo $stats['certificados_total']; ?></td>
	                        </tr>
	                    </table>
                </div>

                <!-- Card Relatórios -->
                <div class="card">
                    <h2 class="section-title">Relatórios exportáveis</h2>
                    <p class="section-subtitle">
                        Protótipo de opções de exportação (CSV/PDF).
                    </p>
	                    <div style="display:flex; flex-direction:column; gap:0.4rem;">
	                        <a href="export_reports.php?type=eventos_completo_csv" class="btn btn--outline">Exportar detalhes de eventos completo (CSV)</a>
	                        <a href="export_reports.php?type=eventos_simplificado_csv" class="btn btn--outline">Exportar detalhes de eventos simplificado (CSV)</a>
	                        <a href="export_reports.php?type=certificados_pdf" class="btn btn--outline">Exportar certificados (PDF)</a>
	                    </div>
                </div>

            </div>

	            <!-- As abas de gerenciamento de usuários foram substituídas por botões que abrem uma nova janela. -->

            <!-- Card Eventos -->
            <div class="event-list">
                <h2 class="section-title">Visualização de eventos</h2>
                <p class="section-subtitle">
                    Destinado para visualização e aprovação de eventos realizados na instituição.
                </p>
	                <!-- Lista de Eventos Pendentes -->
	                <?php if (mysqli_num_rows($result_eventos_pendentes) > 0): ?>
	                    <?php while ($evento = mysqli_fetch_assoc($result_eventos_pendentes)): ?>
	                        <div class="event-list__item">
	                            <span class="event-list__item-title"><?php echo htmlspecialchars($evento['nome']); ?></span>
	                            <nav class="btn_user">
	                                <button class="btn btn--outline" onclick="viewEventDetails(<?php echo $evento['id']; ?>)">Detalhes</button>
	                                <button class="btn btn--outline" onclick="approveEvent(<?php echo $evento['id']; ?>)">Aprovar</button>
	                                <button class="btn btn--outline" onclick="rejectEvent(<?php echo $evento['id']; ?>)">Recusar</button>
	                            </nav>
	                        </div>
	                    <?php endwhile; ?>
	                <?php else: ?>
	                    <p>Nenhum evento aguardando aprovação.</p>
	                <?php endif; ?>
            </div>

        </section>
    </main>
</body>

</html>
