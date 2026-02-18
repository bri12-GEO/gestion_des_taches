<?php
//1-gestion du fichier json
$tabtache = []; // tableau des tâches

if (file_exists("tache.json")) {
    $jsoncontent = file_get_contents("tache.json");
    $tabtache = json_decode($jsoncontent, true) ?? [];
}

//2-variables pour les filtres 
$search = $_GET["search"] ?? "";
$filtreStatut = $_GET["statut"] ?? "";
$filtrePriorite = $_GET["priorite"] ?? ""; // Correction: $diltrePriorite → $filtrePriorite

//date du jour pour verifier les retards
$today = date("Y-m-d"); // Correction: "y-m-d" → "Y-m-d"

//traitement de l'ajout d'une tache
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['btnAJOUT'])) {
    $newtache = [
        "id" => uniqid(),
        "titre" => $_POST['titre'],
        "description" => $_POST['description'] ?? '', // Ajout du champ description
        "priorite" => $_POST['priorite'],
        "statut" => "à faire", // Correction orthographe
        "date_creation" => date("Y-m-d"),
        "date_limite" => $_POST['date_limite']
    ];
    $tabtache[] = $newtache; // Correction: $tache → $tabtache
    file_put_contents("tache.json", json_encode($tabtache, JSON_PRETTY_PRINT));
    header("Location: index.php");
    exit();
}

//traitement du changement de statut
if (isset($_GET['action']) && $_GET['action'] === 'statut' && isset($_GET['id'])) {
    foreach ($tabtache as &$task) { // Correction: $tasks → $tabtache
        if ($task["id"] === $_GET['id']) {
            if ($task["statut"] === "à faire") {
                $task["statut"] = "en cours";
            } elseif ($task["statut"] === "en cours") {
                $task["statut"] = "terminée";
            }
            break;
        }
    }
    file_put_contents("tache.json", json_encode($tabtache, JSON_PRETTY_PRINT)); // Correction variable
    header("Location: index.php");
    exit();
}

//traitement de la suppression
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $tabtache = array_filter($tabtache, fn($tache) => $tache['id'] !== $_GET['id']); // Correction variable
    $tabtache = array_values($tabtache);
    file_put_contents("tache.json", json_encode($tabtache, JSON_PRETTY_PRINT));
    header("Location: index.php");
    exit();
}

//filtrage des taches
$filteredTasks = array_filter($tabtache, function ($task) use ($search, $filtreStatut, $filtrePriorite) { // Correction: $tasks → $tabtache
    return
        (stripos($task["titre"], $search) !== false ||
         stripos($task["description"] ?? '', $search) !== false) && // Protection contre description manquante
        ($filtreStatut === "" || $task["statut"] === $filtreStatut) &&
        ($filtrePriorite === "" || $task["priorite"] === $filtrePriorite);
});

// statistiques - Corrections variables et noms
$total = count($tabtache);
$done = count(array_filter($tabtache, fn($t) => $t["statut"] === "terminée"));
$retard = count(array_filter($tabtache, fn($t) => 
    $t["statut"] !== "terminée" && $t["date_limite"] < $today
));
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des tâches</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
        }
        h1 {
            text-shadow: 2px 2px 4px rgba(0,0,0,0.3);
        }
        .priorite-haute { border-left: 5px solid #dc3545; }
        .priorite-moyenne { border-left: 5px solid #ffc107; }
        .priorite-basse { border-left: 5px solid #28a745; }
        .retard { box-shadow: 0 0 10px rgba(220,53,69,0.5); }
.violet-bg {
    background-color: #6f42c1 !important;
    color: white;
}
.violet-gradient {
    background: linear-gradient(45deg, #6f42c1, #6610f2) !important;
    color: white;
}
.rose-bg {
    background-color: #d63384 !important;
    color: white;
}
.rose-gradient {
    background: linear-gradient(45deg, #d63384, #e83e8c) !important;
    color: white;
}
.rose-light {
    background-color: #f8d7da !important;
    color: #721c24;
}


   

    </style>
</head>
<body>
    <div class="container mt-4 pb-5">
        <h1 class="text-center text-white mb-5">📋 GESTION DES TÂCHES</h1>

        <!-- Formulaire d'ajout -->
        <div class="card mx-auto mb-4" style="max-width: 600px;">
            <div class="card-header text-white fw-semibold violet-gradient">
                ➕ Ajouter une tâche
            </div>
            <div class="card-body">
                <form method="POST">
                    <div class="mb-3">
                        <label for="titre" class="form-label">Titre</label>
                        <input type="text" class="form-control" id="titre" name="titre" required>
                    </div>
                    <div class="mb-3">
                        <label for="description" class="form-label">Description</label>
                        <textarea name="description" id="description" class="form-control" rows="3"></textarea>
                    </div>
                    <div class="mb-3">
                        <label for="priorite" class="form-label">Priorité</label>
                        <select name="priorite" id="priorite" class="form-select" required>
                            <option value="basse">Basse</option>
                            <option value="moyenne">Moyenne</option>
                            <option value="haute">Haute</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="date_limite" class="form-label">Date limite</label>
                        <input type="date" class="form-control" id="date_limite" name="date_limite" required>
                    </div>
                    <button type="submit" name="btnAJOUT" class="btn btn-primary w-10 violet-gradient">Ajouter la tâche</button>
                </form>
            </div>
        </div>

        <!-- Filtres -->
        <div class="card mb-4">
            <div class="card-header text-white fw-semibold rose-gradient">🔍 Filtres</div>
            <div class="card-body">
                <form method="GET">
                    <div class="row g-3">
                        <div class="col-md-5">
                            <input type="text" name="search" class="form-control" placeholder="Rechercher..." 
                                   value="<?= htmlspecialchars($search) ?>">
                        </div>
                        <div class="col-md-3">
                            <select name="statut" class="form-select">
                                <option value="">Tous statuts</option>
                                <option value="à faire" <?= $filtreStatut === "à faire" ? "selected" : "" ?>>À faire</option>
                                <option value="en cours" <?= $filtreStatut === "en cours" ? "selected" : "" ?>>En cours</option>
                                <option value="terminée" <?= $filtreStatut === "terminée" ? "selected" : "" ?>>Terminée</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <select name="priorite" class="form-select">
                                <option value="">Toutes priorités</option>
                                <option value="basse" <?= $filtrePriorite === "basse" ? "selected" : "" ?>>Basse</option>
                                <option value="moyenne" <?= $filtrePriorite === "moyenne" ? "selected" : "" ?>>Moyenne</option>
                                <option value="haute" <?= $filtrePriorite === "haute" ? "selected" : "" ?>>Haute</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <button type="submit" class="btn btn-secondary w-100 ">Filtrer</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <!-- Liste des tâches -->
        <div class="mb-4">
            <h2 class="text-white mb-3">📌 Liste des tâches (<?= count($filteredTasks) ?>)</h2>
            <?php if (empty($filteredTasks)): ?>
                <div class="alert alert-info text-center">Aucune tâche trouvée</div>
            <?php else: ?>
                <div class="row g-3">
                    <?php foreach ($filteredTasks as $task): 
                        $isLate = $task["statut"] !== "terminée" && $task["date_limite"] < $today;
                    ?>
                        <div class="col-12 col-md-6 col-lg-4">
                            <div class="card h-100 priorite-<?= $task["priorite"] ?> <?= $isLate ? 'retard' : '' ?>">
                                <div class="card-body">
                                    <h5 class="card-title"><?= htmlspecialchars($task["titre"]) ?></h5>
                                    <?php if (!empty($task["description"])): ?>
                                        <p class="card-text"><?= nl2br(htmlspecialchars($task["description"])) ?></p>
                                    <?php endif; ?>
                                    
                                    <div class="mb-2">
                                        <span class="badge bg-info me-1">Priorité: <?= ucfirst($task["priorite"]) ?></span>
                                        <span class="badge <?= $task["statut"] === 'terminée' ? 'bg-success' : ($task["statut"] === 'en cours' ? 'bg-warning' : 'bg-secondary') ?>">
                                            <?= $task["statut"] ?>
                                        </span>
                                        <?php if ($isLate): ?>
                                            <span class="badge bg-danger">⏰ En retard</span>
                                        <?php endif; ?>
                                    </div>

                                    <div class="mb-3">
                                        <small class="text-muted d-block">Créée le: <?= $task["date_creation"] ?></small>
                                        <small class="text-muted">Limite: <?= $task["date_limite"] ?></small>
                                    </div>

                                    <div class="d-flex gap-2">
                                        <?php if ($task["statut"] !== "terminée"): ?>
                                            <a href="?action=statut&id=<?= $task["id"] ?>" 
                                               class="btn btn-primary btn-sm flex-fill">
                                                ⏭️ <?= $task["statut"] === "à faire" ? "En cours" : "Terminer" ?>
                                            </a>
                                        <?php endif; ?>
                                        <a href="?action=delete&id=<?= $task["id"] ?>" 
                                           class="btn btn-danger btn-sm" 
                                           onclick="return confirm('Supprimer cette tâche ?')">
                                            🗑️ Supprimer
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <!-- Statistiques -->
            <div class="card mt-4">
                <div class="card-header bg-primary text-white ">📊 Statistiques</div>
                <div class="card-body">
                    <div class="row text-center">
                        <div class="col-md-3">
                            <h5>Total</h5>
                            <p class="text-primary fw-bold fs-3"><?= $total ?></p>
                        </div>
                        <div class="col-md-3">
                            <h5>Terminées</h5>
                            <p class="text-success fw-bold fs-3"><?= $done ?></p>
                        </div>
                        <div class="col-md-3">
                            <h5>Progression</h5>
                            <p class="text-info fw-bold fs-3"><?= $total ? round($done / $total * 100) : 0 ?>%</p>
                        </div>
                        <div class="col-md-3">
                            <h5>En retard</h5>
                            <p class="text-danger fw-bold fs-3"><?= $retard ?></p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
