<?php
include ('config.php');
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}
$user_id = $_SESSION['user_id'];
$user_role = $_SESSION['user_role'];

try {
    $stmt = $pdo->prepare("SELECT * FROM utilisateur WHERE id_utilisateur = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();
    $nom_complet = $user['nom_uti'] . ' ' . $user['prenom_uti'];
    $initials = strtoupper(substr($user['nom_uti'], 0, 1) . substr($user['prenom_uti'], 0, 1));
    
    $filiere = "Développement Digital";
    $xp = 0;
    $aides_commpletees = 0;
    $skills = [];

    if ($user_role === 'stagiaire') {
        $stmt_stagiaire = $pdo->prepare("SELECT * FROM stagiaire WHERE id_utilisateur = ?");
        $stmt_stagiaire->execute([$user_id]);
        $stagiaire = $stmt_stagiaire->fetch();
        if ($stagiaire) {
            $filiere = !empty($stagiaire['filiere']) ? $stagiaire['filiere'] : "Digital Development";
            $xp = $stagiaire['score_global'] ?? 0;
        }
        
        $stmt_aides = $pdo->prepare("SELECT COUNT(*) FROM entraide WHERE id_mentor = ? AND statut_aide = 'terminee'");
        $stmt_aides->execute([$user_id]);
        $aides_commpletees = $stmt_aides->fetchColumn();
        $stmt_skills = $pdo->prepare("
            SELECT c.nom_comp, v.etat_validation 
            FROM validation v
            JOIN competence c ON v.id_comp = c.id_comp
            WHERE v.id_stagiaire = ? AND v.etat_validation = 'valide'
        ");
        $stmt_skills->execute([$user_id]);
        $skills = $stmt_skills->fetchAll();

        $niveau = floor($xp / 1000) + 1;

    } elseif ($user_role === 'formateur') {
        $filiere = "Formateur ISMO";
        
        $stmt_validation = $pdo->prepare("SELECT COUNT(*) FROM validation WHERE id_formateur = ? AND etat_validation = 'valide'");
        $stmt_validation->execute([$user_id]);
        $validations_faites = $stmt_validation->fetchColumn();
    } else {
        $filiere = "Administrateur";
    }

} catch (Exception $e) {
    die("Erreur : " . $e->getMessage());
}
$dashboard_link = "dashboard.php"; 
if ($user_role === 'formateur') {
    $dashboard_link = "dashboard_formateur.php";
} elseif ($user_role === 'administrateur' || $user_role === 'admin') {
    $dashboard_link = "dashboard_admin.php"; // تقدري تبدلي الإسم على حسب ملف الآدمين ديالك
}
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ISMO SkillSwap - Mon Profil</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --sidebar-bg: #1e293b;
            --primary: #6366f1;
            --main-bg: #f8fafc;
            --border: #e2e8f0;
            --text-main: #1e293b;
            --text-muted: #64748b;
        }

        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { display: flex; background: var(--main-bg); font-family: 'Inter', sans-serif; min-height: 100vh; color: var(--text-main); }

        .sidebar { width: 260px; background: var(--sidebar-bg); color: white; padding: 24px; display: flex; flex-direction: column; flex-shrink: 0; transition: 0.3s; }
        .sidebar h1 { font-size: 20px; font-weight: 700; margin-bottom: 32px; }
        .menu-title { font-size: 11px; color: #94a3b8; text-transform: uppercase; letter-spacing: 0.05em; margin: 20px 0 8px 8px; font-weight: 600; }
        .menu-item { display: flex; align-items: center; text-decoration: none; color: #cbd5e1; padding: 12px 16px; border-radius: 8px; margin-bottom: 4px; font-size: 14px; font-weight: 500; }
        .menu-item i { margin-right: 12px; width: 20px; text-align: center; }
        .menu-item:hover, .menu-item.active { background: var(--primary); color: white; }

        .main { flex: 1; padding: 40px; display: flex; flex-direction: column; gap: 24px; width: 100%; overflow-y: auto; }
        
        .top-header { display: flex; justify-content: space-between; align-items: center; gap: 20px; }
        .search-box { background: white; padding: 10px 16px; border-radius: 10px; border: 1px solid var(--border); flex: 1; max-width: 400px; display: flex; align-items: center; }
        .search-box input { border: none; outline: none; margin-left: 12px; width: 100%; font-size: 14px; }
        
        .avatar-top { width: 38px; height: 38px; background: var(--primary); color: white; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: 600; text-decoration: none; border: 2px solid white; box-shadow: 0 0 0 1px var(--border); overflow: hidden; }
        .avatar-top img { width: 100%; height: 100%; object-fit: cover; }

        .title-row { display: flex; justify-content: space-between; align-items: center; margin-top: 10px; }
        .page-title { font-size: 24px; font-weight: 700; }
        .btn-edit { background: var(--primary); color: white; padding: 10px 20px; border-radius: 8px; text-decoration: none; font-size: 14px; font-weight: 600; display: inline-flex; align-items: center; gap: 8px; border: none; cursor: pointer; }

        .profile-card { background: white; border-radius: 16px; border: 1px solid var(--border); padding: 32px; display: flex; gap: 32px; align-items: center; }
        
        .avatar-large { width: 110px; height: 110px; background: #4f46e5; color: white; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 38px; font-weight: 700; flex-shrink: 0; box-shadow: 0 4px 6px -1px rgba(79, 70, 229, 0.2); overflow: hidden; }
        .avatar-large img { width: 100%; height: 100%; object-fit: cover; }
        
        .profile-details { flex: 1; }
        .profile-details h2 { font-size: 24px; font-weight: 700; margin-bottom: 4px; display: flex; align-items: center; gap: 10px; }
        .xp-badge { background: #eef2ff; color: var(--primary); font-size: 11px; padding: 3px 8px; border-radius: 6px; font-weight: 600; }
        .job-title { font-size: 15px; margin-bottom: 8px; font-weight: 500; }
        .bio { font-size: 14px; line-height: 1.6; color: #334155; margin-bottom: 16px; max-width: 800px; }
        .profile-meta { display: flex; gap: 20px; flex-wrap: wrap; font-size: 13px; color: var(--text-muted); }
        .profile-meta span { display: flex; align-items: center; gap: 6px; }

        /* Stats Grid */
        .stats-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 24px; }
        .card-stat { background: white; padding: 20px; border-radius: 16px; border: 1px solid var(--border); text-align: center; }
        .card-stat .val { font-size: 28px; font-weight: 700; display: block; margin-bottom: 4px; }
        .card-stat .label { color: var(--text-muted); font-size: 12px; font-weight: 500; }
        
        .card-stat.xp-box { background: #f5f3ff; border-color: #ddd6fe; .val { color: #4f46e5; } }
        .card-stat.badges-box { background: #fffbeb; border-color: #fef3c7; .val { color: #b45309; } }
        .card-stat.aides-box { background: #f0fdf4; border-color: #dcfce7; .val { color: #16a34a; } }

        .section-card { background: white; border-radius: 16px; border: 1px solid var(--border); padding: 28px; display: flex; flex-direction: column; gap: 20px; }
        .section-card h3 { font-size: 16px; font-weight: 700; color: #1e293b; }

        .skills-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 24px; }
        .skill-item { display: flex; flex-direction: column; gap: 8px; }
        .skill-info { display: flex; justify-content: space-between; font-size: 14px; font-weight: 500; }
        .bar-bg { width: 100%; height: 6px; background: #e2e8f0; border-radius: 10px; overflow: hidden; }
        .bar-fill { height: 100%; background: var(--primary); border-radius: 10px; }

        .badges-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
        .badge-box { display: flex; align-items: center; gap: 16px; padding: 18px; border-radius: 12px; border: 1px solid var(--border); background: #ffffff; position: relative; }
        .badge-box.locked { background: #fafafa; opacity: 0.6; }
        .b-icon { width: 44px; height: 44px; border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: 18px; }
        .b-icon.blue { background: #eff6ff; color: #2563eb; }
        .b-icon.indigo { background: #e0e7ff; color: #4f46e5; }
        .b-icon.purple { background: #f3e8ff; color: #a855f7; }
        .b-details h4 { font-size: 14px; font-weight: 700; margin-bottom: 2px; }
        .b-details p { font-size: 12px; color: var(--text-muted); margin-bottom: 4px; }
        .lock-icon { position: absolute; right: 16px; top: 16px; color: #94a3b8; font-size: 13px; }

        @media (max-width: 1024px) {
            .sidebar { width: 80px; padding: 20px 10px; }
            .sidebar h1, .sidebar span, .menu-title { display: none; }
            .menu-item { justify-content: center; padding: 12px; }
            .menu-item i { margin-right: 0; }
            .skills-grid, .badges-grid { grid-template-columns: 1fr; }
        }
    </style>
</head>

<body>

    <aside class="sidebar">
        <h1>ISMO SkillSwap</h1>
        <p class="menu-title">GENERAL</p>
        <nav>
            <!-- 🌟 هنا استعملنا المتغير الديناميكي اللي حددناه الفوق -->
            <a href="<?php echo $dashboard_link; ?>" class="menu-item"><i class="fas fa-th-large"></i> <span>Dashboard</span></a>
            <a href="profil.php" class="menu-item active"><i class="far fa-user"></i> <span>Profil</span></a>

            <p class="menu-title">ACTIVITÉ</p>
            <a href="demandes_aide.php" class="menu-item" id="nav-demandes"><i class="far fa-question-circle"></i> <span><?php echo ($user_role === 'formateur') ? "Offres d'aide" : "Demandes d'aide"; ?></span></a>
            <?php if($user_role === 'stagiaire'): ?>
                <a href="creer_demande.php" class="menu-item" id="nav-creer"><i class="far fa-plus-square"></i> <span>Créer une demande</span></a>
            <?php endif; ?>
            <a href="recherche.php" class="menu-item"><i class="fas fa-search"></i> <span>Recherche</span></a>

            <p class="menu-title">COMPÉTENCES</p>
            <a href="competence.php" class="menu-item"><i class="fas fa-award"></i> <span>Compétences</span></a>
            <a href="mentors.php" class="menu-item"><i class="fas fa-user-graduate"></i> <span>Mentors</span></a>

            <p class="menu-title">COMPTE</p>
            <a href="logout.php" class="menu-item" style="color: #f87171;"><i class="fas fa-sign-out-alt"></i> <span>Déconnexion</span></a>
        </nav>
    </aside>

    <main class="main">
        <header class="top-header">
            <div class="search-box">
                <i class="fas fa-search" style="color: #94a3b8;"></i>
                <input type="text" placeholder="Rechercher...">
            </div>
            <div class="header-actions">
                <div class="avatar-top">
                    <?php if(!empty($user['photo']) && $user['photo'] !== 'default.png' && file_exists('uploads/' . $user['photo'])): ?>
                        <img src="uploads/<?php echo htmlspecialchars($user['photo']); ?>" alt="Avatar">
                    <?php else: ?>
                        <?php echo $initials; ?>
                    <?php endif; ?>
                </div>
            </div>
        </header>

        <div class="title-row">
            <h2 class="page-title">Mon Profil</h2>
            <a href="modifier_profil.php" class="btn-edit"><i class="fas fa-edit"></i> Modifier</a>
        </div>

        <div class="profile-card">
            <div class="avatar-large">
                <?php if(!empty($user['photo']) && $user['photo'] !== 'default.png' && file_exists('uploads/' . $user['photo'])): ?>
                    <img src="uploads/<?php echo htmlspecialchars($user['photo']); ?>" alt="Avatar">
                <?php else: ?>
                    <?php echo $initials; ?>
                <?php endif; ?>
            </div>
            <div class="profile-details">
                <h2>
                    <span><?php echo htmlspecialchars($nom_complet); ?></span> 
                    <?php if($user_role === 'stagiaire'): ?>
                        <span class="xp-badge">Niveau <?php echo $niveau; ?></span>
                    <?php endif; ?>
                </h2>
                <div class="job-title" style="color: <?php echo ($user_role === 'formateur') ? '#a855f7' : '#4f46e5'; ?>;">
                    <?php echo htmlspecialchars($filiere); ?>
                </div>
                <p class="bio">
                    <?php if($user_role === 'formateur'): ?>
                        Formateur officiel au sein de l'ISMO Tétouan. Responsable du suivi pédagogique, de l'encadrement des projets et de la validation des compétences des stagiaires.
                    <?php else: ?>
                        Membre actif de la communauté ISMO SkillSwap. Prêt à partager mes compétences et à collaborer sur des projets technologiques.
                    <?php endif; ?>
                </p>
                <div class="profile-meta">
                    <span><i class="far fa-envelope"></i> <span><?php echo htmlspecialchars($user['email_uti']); ?></span></span>
                    <span><i class="fas fa-map-marker-alt"></i> Tétouan, Maroc</span>
                </div>
            </div>
        </div>

        <!-- 🟢 الجزء الأول: إيلا كان المستخدم STAGIAIRE -->
        <?php if($user_role === 'stagiaire'): ?>
            <div class="stats-grid">
                <div class="card-stat xp-box">
                    <span class="val" style="color: #4f46e5;"><?php echo $xp; ?></span>
                    <span class="label">Points XP</span>
                </div>
                <div class="card-stat badges-box">
                    <span class="val" style="color: #b45309;"><?php echo count($skills); ?></span>
                    <span class="label">Compétences validées</span>
                </div>
                <div class="card-stat aides-box">
                    <span class="val" style="color: #16a34a;"><?php echo $aides_commpletees; ?></span>
                    <span class="label">Aides complétées</span>
                </div>
            </div>

            <div class="section-card">
                <h3>Compétences Validées</h3>
                <div class="skills-grid">
                    <?php if(count($skills) > 0): ?>
                        <?php foreach($skills as $skill): ?>
                            <div class="skill-item">
                                <div class="skill-info"><span><?php echo htmlspecialchars($skill['nom_comp']); ?></span><span style="color: #6366f1;">100%</span></div>
                                <div class="bar-bg"><div class="bar-fill" style="width: 100%;"></div></div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p style="color: var(--text-muted); font-size: 14px;">Aucune compétence validée pour le moment.</p>
                    <?php endif; ?>
                </div>
            </div>

            <div class="section-card">
                <h3>Badges et réalisations</h3>
                <div class="badges-grid">
                    <div class="badge-box <?php echo ($aides_commpletees >= 1) ? '' : 'locked'; ?>">
                        <div class="b-icon blue"><i class="fas fa-users"></i></div>
                        <div class="b-details">
                            <h4>Premier Pas</h4>
                            <p>Réalisez votre première aide avec succès</p>
                        </div>
                        <?php if($aides_commpletees < 1): ?><i class="fas fa-lock lock-icon"></i><?php endif; ?>
                    </div>
                    
                    <div class="badge-box <?php echo ($aides_commpletees >= 5) ? '' : 'locked'; ?>">
                        <div class="b-icon indigo"><i class="fas fa-award"></i></div>
                        <div class="b-details">
                            <h4>Mentor Actif</h4>
                            <p>Aidez 5 étudiants sur la plateforme</p>
                        </div>
                        <?php if($aides_commpletees < 5): ?><i class="fas fa-lock lock-icon"></i><?php endif; ?>
                    </div>
                </div>
            </div>
        <?php elseif($user_role === 'formateur'): ?>
            <div class="stats-grid">
                <div class="card-stat aides-box" style="grid-column: span 3; background: #f3e8ff; border-color: #e9d5ff;">
                    <span class="val" style="color: #a855f7;"><?php echo $validations_faites; ?></span>
                    <span class="label">Compétences validées pour les stagiaires</span>
                </div>
            </div>

            <div class="section-card">
                <h3>Actions de Formateur</h3>
                <p style="font-size: 14px; color: var(--text-muted);">En tant que formateur, vous pouvez consulter les compétences soumises par les étudiants et gérer les validations depuis votre espace dédié.</p>
                <div style="margin-top: 10px;">
                    <a href="competence.php" class="btn-edit" style="background: #a855f7;"><i class="fas fa-check-circle"></i> Voir l'espace de Validation</a>
                </div>
            </div>
        <?php endif; ?>

    </main>

</body>
</html>