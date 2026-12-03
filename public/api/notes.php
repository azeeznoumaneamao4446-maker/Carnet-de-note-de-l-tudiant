<?php
declare(strict_types=1);

/** Dev B — API REST : GET (résumé), POST (ajout), DELETE ?id= (suppression), GET ?objectif= */
require __DIR__ . '/../../src/Stockage.php';
require __DIR__ . '/../../src/Carnet.php';

header('Content-Type: application/json; charset=utf-8');

$fichier = getenv('NOTES_FILE') ?: __DIR__ . '/../../data/notes.json';
$stockage = new Stockage($fichier);

function repondre(int $code, array $data): never
{
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    switch ($_SERVER['REQUEST_METHOD'] ?? 'GET') {
        case 'GET':
            $notes = $stockage->lire();
            $resume = Carnet::resume($notes);
            if (isset($_GET['objectif'])) {
                $obj = (float)$_GET['objectif'];
                $coef = isset($_GET['coef']) ? (float)$_GET['coef'] : 1;
                $resume['noteNecessaire'] = Carnet::noteNecessaire($notes, $obj, $coef);
            }
            repondre(200, $resume);
        case 'POST':
            $corps = json_decode(file_get_contents('php://input') ?: '', true);
            if (!is_array($corps)) repondre(400, ['erreurs' => ['Corps JSON invalide.']]);
            [$note, $erreurs] = Carnet::valider($corps);
            if ($erreurs) repondre(422, ['erreurs' => $erreurs]);
            repondre(201, $stockage->ajouter($note));
        case 'DELETE':
            $id = (string)($_GET['id'] ?? '');
            if ($id === 'all') { $stockage->vider(); repondre(200, ['ok' => true]); }
            if ($id === '' || !$stockage->supprimer($id)) repondre(404, ['erreurs' => ['Note introuvable.']]);
            repondre(200, ['ok' => true]);
        default:
            repondre(405, ['erreurs' => ['Méthode non autorisée.']]);
    }
} catch (Throwable $e) {
    repondre(500, ['erreurs' => ['Erreur serveur.']]);
}
