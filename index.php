<?php
session_start();
// Incluir a configuração da conexão com o banco de dados
include('config.php');

// Consultar os três últimos eventos para o banner
$query_banner = "SELECT * FROM eventos ORDER BY data_inicio DESC LIMIT 3";
$result_banner = mysqli_query($conn, $query_banner);

// Consultar os eventos do quarto ao décimo
$query_eventos = "SELECT * FROM eventos ORDER BY data_inicio DESC LIMIT 3, 7";
$result_eventos = mysqli_query($conn, $query_eventos);

// Verificar se algum evento foi retornado para exibição
$banner_eventos = mysqli_num_rows($result_banner) > 0;
$eventos_disponiveis = mysqli_num_rows($result_eventos) > 0;
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Academia+ | Página Inicial</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>
    <header class="navbar">
        <div class="navbar__logo">
            <a href="index.php">
                <button type="button" class="btn btn-black"><img src="img/logo.png" alt="Página Inicial"></button>
            </a>
            <div>
                <span>Gerenciamento de Eventos Instituto Federal Farroupilha</span>
            </div>
        </div>
        <div class="navbar__right">
            <nav class="navbar__menu">
                <a href="index.php">Início</a>
                <a href="eventos.php">Eventos</a>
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
        <section class="hero-row">
            <div class="hero-carousel">
                <?php if ($banner_eventos): ?>
                    <?php while($evento = mysqli_fetch_assoc($result_banner)): ?>
                        <div class="hero-carousel__banner">
                            <h2 class="section-title"><?php echo $evento['nome']; ?></h2>
<p class="section-subtitle">
    <?php echo date('d/m/Y', strtotime($evento['data_inicio'])); ?> · <?php echo $evento['local_evento']; ?>
</p>
                            <div class="hero-carousel__image-placeholder">
                                <img src="img/<?php echo $evento['banner']; ?>" alt="Banner do evento">
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="hero-carousel__banner">
                        <h2 class="section-title">Ainda não há eventos cadastrados</h2>
                        <p class="section-subtitle">
                            Não há eventos disponíveis no momento. Fique atento à nossa página para atualizações!
                        </p>
                    </div>
                <?php endif; ?>
            </div>
        </section>

        <section class="card">
            <h2 class="section-title">Últimos eventos cadastrados</h2>
            <p class="section-subtitle">Mostra apenas nome do evento, data e local.</p>

            <div class="event-list">
                <?php if ($eventos_disponiveis): ?>
                    <?php while($evento = mysqli_fetch_assoc($result_eventos)): ?>
                        <div class="event-list__item">
                            <span class="event-list__item-title">
    <?php echo $evento['nome']; ?>
</span>
<span class="event-list__meta">
    <?php echo date('d/m/Y', strtotime($evento['data_inicio'])); ?> · <?php echo $evento['local_evento']; ?>
</span>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <p class="section-subtitle">Ainda não há eventos cadastrados.</p>
                <?php endif; ?>
            </div>

            <a href="eventos.php" class="btn">Ver mais</a>
        </section>
    </main>
</body>
</html>
