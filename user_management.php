<?php
session_start();
include 'config.php';

if (!isset($_SESSION['usuario_id']) || $_SESSION['usuario_tipo'] !== 'Administrador') {
    header('Location: login.php');
    exit;
}

$tipo = isset($_GET['tipo']) ? $_GET['tipo'] : 'Todos';
$status = isset($_GET['status']) ? $_GET['status'] : 'Aprovado';

$title = "";
$where_clause = "";

if ($status === 'Pendente') {
    $title = "Usuários Pendentes de Aprovação";
    $where_clause = "WHERE status_aprovacao = 'Pendente'";
} else {
    $title = "Gerenciar Usuários - " . $tipo;
    $where_clause = "WHERE tipo_cadastro = '$tipo' AND status_aprovacao = 'Aprovado'";
}

if ($tipo === 'Todos' && $status === 'Pendente') {
    $where_clause = "WHERE status_aprovacao = 'Pendente'";
}

$sql = "SELECT id, nome, email, tipo_cadastro, status_aprovacao FROM usuarios $where_clause ORDER BY nome ASC";
$result = mysqli_query($conn, $sql);

?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title><?php echo $title; ?></title>
    <link rel="stylesheet" href="styles.css">
    <style>
        body { padding: 20px; font-family: Arial, sans-serif; }
        h1 { margin-bottom: 20px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        th { background-color: #f2f2f2; }
        .actions button { margin-right: 5px; }
        .modal {
            display: none; 
            position: fixed; 
            z-index: 1; 
            left: 0; 
            top: 0; 
            width: 100%; 
            height: 100%; 
            overflow: auto; 
            background-color: rgba(0,0,0,0.4); 
        }
        .modal-content {
            background-color: #fefefe;
            margin: 5% auto; 
            padding: 20px;
            border: 1px solid #888;
            width: 80%; 
            max-width: 600px;
        }
        .close {
            color: #aaa;
            float: right;
            font-size: 28px;
            font-weight: bold;
        }
        .close:hover,
        .close:focus {
            color: #000;
            text-decoration: none;
            cursor: pointer;
        }
        .form-group { margin-bottom: 15px; }
        .form-group label { display: block; margin-bottom: 5px; font-weight: bold; }
        .form-group input, .form-group select, .form-group textarea { width: 100%; padding: 8px; box-sizing: border-box; border: 1px solid #ccc; border-radius: 4px; }
    </style>
</head>
<body>
    <h1><?php echo $title; ?></h1>

    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Nome</th>
                <th>Email</th>
                <th>Tipo</th>
                <th>Status</th>
                <th>Ações</th>
            </tr>
        </thead>
        <tbody>
            <?php while ($user = mysqli_fetch_assoc($result)): ?>
            <tr>
                <td><?php echo $user['id']; ?></td>
                <td><?php echo $user['nome']; ?></td>
                <td><?php echo $user['email']; ?></td>
                <td><?php echo $user['tipo_cadastro']; ?></td>
                <td><?php echo $user['status_aprovacao']; ?></td>
                <td class="actions">
                    <button class="btn btn--outline" onclick="viewUser(<?php echo $user['id']; ?>)">Visualizar</button>
                    <button class="btn btn--outline" onclick="editUser(<?php echo $user['id']; ?>)">Editar</button>
                    <button class="btn btn--outline" onclick="deleteUser(<?php echo $user['id']; ?>)">Deletar</button>
                    <?php if ($user['status_aprovacao'] === 'Pendente'): ?>
                        <button class="btn btn--primary" onclick="approveUser(<?php echo $user['id']; ?>)">Aprovar</button>
                        <button class="btn btn--outline" onclick="rejectUser(<?php echo $user['id']; ?>)">Rejeitar</button>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>

    <!-- Modal de Edição/Visualização -->
    <div id="userModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeModal()">&times;</span>
            <h2>Detalhes do Usuário</h2>
            <form id="userForm">
                <input type="hidden" id="userId" name="id">
                
                <div class="form-group">
                    <label for="nome">Nome:</label>
                    <input type="text" id="nome" name="nome" required>
                </div>
                <div class="form-group">
                    <label for="email">Email:</label>
                    <input type="email" id="email" name="email" required>
                </div>
                <div class="form-group">
                    <label for="tipo_cadastro">Tipo de Cadastro:</label>
                    <select id="tipo_cadastro" name="tipo_cadastro" required>
                        <option value="Administrador">Administrador</option>
                        <option value="Organizador">Organizador</option>
                        <option value="Participante">Participante</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="status_aprovacao">Status de Aprovação:</label>
                    <select id="status_aprovacao" name="status_aprovacao" required>
                        <option value="Pendente">Pendente</option>
                        <option value="Aprovado">Aprovado</option>
                        <option value="Rejeitado">Rejeitado</option>
                    </select>
                </div>
                <!-- Campos adicionais do cadastro (login.php) -->
                <div class="form-group">
                    <label for="matricula_funcionario">Matrícula Funcionário (Organizador):</label>
                    <input type="text" id="matricula_funcionario" name="matricula_funcionario">
                </div>
                <div class="form-group">
                    <label for="estudante">Estudante:</label>
                    <select id="estudante" name="estudante">
                        <option value="Sim">Sim</option>
                        <option value="Não">Não</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="curso">Curso:</label>
                    <input type="text" id="curso" name="curso">
                </div>
                <div class="form-group">
                    <label for="matricula_aluno">Matrícula Aluno:</label>
                    <input type="text" id="matricula_aluno" name="matricula_aluno">
                </div>
                <div class="form-group">
                    <label for="categoria">Categoria:</label>
                    <input type="text" id="categoria" name="categoria">
                </div>
                <div class="form-group">
                    <label for="deficiencia">Deficiência:</label>
                    <select id="deficiencia" name="deficiencia">
                        <option value="Sim">Sim</option>
                        <option value="Não">Não</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="descricao_deficiencia">Descrição da Deficiência:</label>
                    <textarea id="descricao_deficiencia" name="descricao_deficiencia"></textarea>
                </div>
                
                <button type="submit" id="saveButton" class="btn btn--primary">Salvar Alterações</button>
            </form>
        </div>
    </div>

    <script>
        const modal = document.getElementById('userModal');
        const form = document.getElementById('userForm');
        const saveButton = document.getElementById('saveButton');
        const inputs = form.querySelectorAll('input, select, textarea');

        function closeModal() {
            modal.style.display = 'none';
        }

        function setFormReadOnly(readOnly) {
            inputs.forEach(input => {
                input.readOnly = readOnly;
                input.disabled = readOnly;
            });
            saveButton.style.display = readOnly ? 'none' : 'block';
        }

        function populateForm(data) {
            document.getElementById('userId').value = data.id;
            document.getElementById('nome').value = data.nome;
            document.getElementById('email').value = data.email;
            document.getElementById('tipo_cadastro').value = data.tipo_cadastro;
            document.getElementById('status_aprovacao').value = data.status_aprovacao;
            document.getElementById('matricula_funcionario').value = data.matricula_funcionario || '';
            document.getElementById('estudante').value = data.estudante || 'Não';
            document.getElementById('curso').value = data.curso || '';
            document.getElementById('matricula_aluno').value = data.matricula_aluno || '';
            document.getElementById('categoria').value = data.categoria || '';
            document.getElementById('deficiencia').value = data.deficiencia || 'Não';
            document.getElementById('descricao_deficiencia').value = data.descricao_deficiencia || '';
        }

        async function fetchUserDetails(id) {
            const response = await fetch(`admin_process.php?action=get_user_details&id=${id}`);
            const data = await response.json();
            return data;
        }

        async function viewUser(id) {
            const user = await fetchUserDetails(id);
            populateForm(user);
            setFormReadOnly(true);
            modal.style.display = 'block';
        }

        async function editUser(id) {
            const user = await fetchUserDetails(id);
            populateForm(user);
            setFormReadOnly(false);
            modal.style.display = 'block';
        }

        form.addEventListener('submit', async function(e) {
            e.preventDefault();
            const formData = new FormData(form);
            formData.append('action', 'update_user');

            const response = await fetch('admin_process.php', {
                method: 'POST',
                body: new URLSearchParams(formData)
            });
            const result = await response.json();

            alert(result.message);
            if (result.success) {
                closeModal();
                window.location.reload();
            }
        });

        async function deleteUser(id) {
            if (confirm('Tem certeza que deseja deletar este usuário?')) {
                const response = await fetch('admin_process.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: `action=delete_user&id=${id}`
                });
                const result = await response.json();
                alert(result.message);
                if (result.success) {
                    window.location.reload();
                }
            }
        }

        async function approveUser(id) {
            if (confirm('Tem certeza que deseja APROVAR este usuário?')) {
                const response = await fetch('admin_process.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: `action=approve_user&id=${id}`
                });
                const result = await response.json();
                alert(result.message);
                if (result.success) {
                    window.location.reload();
                }
            }
        }

        async function rejectUser(id) {
            if (confirm('Tem certeza que deseja REJEITAR este usuário?')) {
                const response = await fetch('admin_process.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: `action=reject_user&id=${id}`
                });
                const result = await response.json();
                alert(result.message);
                if (result.success) {
                    window.location.reload();
                }
            }
        }

        window.onclick = function(event) {
            if (event.target == modal) {
                closeModal();
            }
        }
    </script>
</body>
</html>
