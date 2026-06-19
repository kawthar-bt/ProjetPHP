<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header("Location: login.php");
    exit();
}
require_once 'config.php';
$userId = $_SESSION['user_id'];
try {    
    $infosuser = $pdo->prepare("SELECT * FROM utilisateur WHERE id_utilisateur =?");
    $infosuser->execute([$userId]);
    $user = $infosuser->fetch();
    if ($user) {
        $userNomComplet = $user['prenom_uti'] . ' ' . $user['nom_uti'];
        $initials = strtoupper(substr($user['prenom_uti'], 0, 1) . substr($user['nom_uti'], 0, 1));
    } else {
        $userNomComplet = "Administrateur";
        $initials = "AD";
    }
    $statTotalUsers = $pdo->query("SELECT COUNT(*) FROM utilisateur")->fetchColumn();
    $statTotalDemandes = $pdo->query("SELECT COUNT(*) FROM demande_aide")->fetchColumn();
    $statTotalSuccess = $pdo->query("SELECT COUNT(*) FROM validation WHERE etat_validation = 'valide'")->fetchColumn();
} catch (Exception $e) {
    echo "Erreur Database : " . $e->getMessage();
    exit();
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ISMO SkillSwap - Dashboard Admin</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root { --sidebar-bg: #0f172a; --primary: #ef4444; --main-bg: #f8fafc; --border: #e2e8f0; --text-main: #1e293b; --text-muted: #64748b; }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { display: flex; background: var(--main-bg); font-family: 'Inter', sans-serif; min-height: 100vh; color: var(--text-main); }
        
        .sidebar { width: 260px; background: var(--sidebar-bg); color: white; padding: 24px; display: flex; flex-direction: column; flex-shrink: 0; }
        .sidebar h1 { font-size: 20px; font-weight: 700; margin-bottom: 32px; color: #ffffff; }
        .menu-title { font-size: 11px; color: #64748b; text-transform: uppercase; letter-spacing: 0.05em; margin: 20px 0 8px 8px; font-weight: 600; }
        .menu-item { display: flex; align-items: center; text-decoration: none; color: #cbd5e1; padding: 12px 16px; border-radius: 8px; margin-bottom: 4px; font-size: 14px; font-weight: 500; transition: all 0.2s; }
        .menu-item i { margin-right: 12px; width: 20px; text-align: center; }
        .menu-item:hover, .menu-item.active { background: var(--primary); color: white; }
        
        .main { flex: 1; padding: 40px; display: flex; flex-direction: column; gap: 24px; overflow-y: auto; }
        header { display: flex; justify-content: space-between; align-items: center; }
        .admin-badge { background: #fee2e2; color: var(--primary); padding: 6px 12px; border-radius: 20px; font-size: 13px; font-weight: 600; display: flex; align-items: center; gap: 6px; }
        .avatar-top { width: 40px; height: 40px; background: var(--primary); color: white; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: 600; }
        
        .page-title { font-size: 24px; font-weight: 700; }
        .welcome-sub { color: var(--text-muted); font-size: 14px; margin-top: 4px; }
        
        .stats-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 24px; }
        .card-stat { background: white; padding: 24px; border-radius: 16px; border: 1px solid var(--border); }
        .card-stat .val { font-size: 32px; font-weight: 700; color: var(--primary); display: block; margin-bottom: 6px; }
        .card-stat .label { color: var(--text-muted); font-size: 14px; font-weight: 500; }
        
        .section-card { background: white; border-radius: 16px; border: 1px solid var(--border); padding: 24px; }
        .section-card h3 { font-size: 18px; font-weight: 700; margin-bottom: 16px; }
        
        .btn-action-swap { display: inline-flex; align-items: center; gap: 8px; background: var(--primary); color: white; padding: 12px 24px; border-radius: 10px; text-decoration: none; font-size: 14px; font-weight: 600; border: none; cursor: pointer; transition: opacity 0.2s; }
        .btn-action-swap:hover { opacity: 0.9; }
    </style>
</head>
<body>

    <aside class="sidebar">
        <h1>AdminPanel</h1>
        <p class="menu-title">SUPERVISION</p>
<nav>
    <a href="dashboard_admin.php" class="menu-item active"><i class="fas fa-chart-line"></i> <span>Vue Générale (Dashboard)</span></a>
    
    <p class="menu-title">CONTRÔLE</p>
    <a href="validation_competences.php" class="menu-item"><i class="fas fa-check-circle"></i> <span>Valider Compétences</span></a>
    <a href="gestion_utilisateurs.php" class="menu-item"><i class="fas fa-users-cog"></i> <span>Gérer Utilisateurs</span></a>
    <a href="gestion_badges.php" class="menu-item"><i class="fas fa-medal"></i> <span>Gestion des Badges</span></a>
    <a href="satisfaction.php" class="menu-item"><i class="far fa-star"></i> <span>Avis & Satisfaction</span></a>
</nav>
        <div style="margin-top: auto;">
            <a href="logout.php" class="menu-item" style="color: #f87171;"><i class="fas fa-power-off"></i> <span>Déconnexion</span></a>
        </div>
    </aside>

    <main class="main">
        <header>
            <div class="admin-badge"><i class="fas fa-user-shield"></i> Mode Administrateur Principal</div>
            <div class="avatar-top"><?php echo $initials; ?></div>
        </header>

        <div>
            <h2 class="page-title">Panneau de Contrôle Global</h2>
            <p class="welcome-sub">Bienvenue, <strong><?php echo htmlspecialchars($userNomComplet); ?></strong>. Surveillance de la plateforme ISMO SkillSwap.</p>
        </div>

        <div class="stats-grid">
            <div class="card-stat"><span class="val"><?php echo $statTotalUsers; ?></span><span class="label">Membres inscrits</span></div>
            <div class="card-stat"><span class="val"><?php echo $statTotalDemandes; ?></span><span class="label">Total demandes créées</span></div>
            <div class="card-stat"><span class="val"><?php echo $statTotalSuccess; ?></span><span class="label">Échanges réussis</span></div>
        </div>

        <div class="section-card">
            <h3>Administration Système</h3>
            <p style="color: var(--text-muted); font-size: 14px; margin-bottom: 20px;">Vous pouvez modifier les rôles, suspendre des comptes, ou ajouter de nouvelles compétences d'études au catalogue d'ISMO.</p>
            <button class="btn-action-swap" onclick="window.location.href='gestion_utilisateurs.php'">
                <i class="fas fa-users-cog"></i> Ouvrir la gestion des utilisateurs
            </button>
        </div>
    </main>

</body>
</html>