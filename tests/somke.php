<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/src/Stockage.php';
require_once dirname(__DIR__) . '/src/Carnet.php';

function assertEquals(mixed $attendu, mixed $actuel, string $label): void
{
    if ($attendu !== $actuel) {
        fwrite(STDERR, "[SMOKE FAIL] $label (attendu: " . var_export($attendu, true) . ", reçu: " . var_export($actuel, true) . ")\n");
        exit(1);
    }
    echo "[SMOKE OK] $label\n";
}

$carnet = new Carnet();

$notes = [
    ['id' => '1', 'matiere' => 'PHP', 'note' => 16.0, 'coeff' => 2.0, 'semestre' => 'Semestre 1'],
    ['id' => '2', 'matiere' => 'Base de données', 'note' => 12.0, 'coeff' => 2.0, 'semestre' => 'Semestre 1'],
];

// Moyenne : (16*2 + 12*2) / 4 = 14.0
$bilan = $carnet->calculerBilan($notes, 15.0);

assertEquals(14.0, $bilan['moyenne'], 'Moyenne pondérée');
assertEquals('Bien', $bilan['mention'], 'Mention associée');
assertEquals(6.0, $bilan['margeProgression'], 'Marge de progression vers 20');
assertEquals(-1.0, $bilan['ecartObjectif'], 'Écart par rapport à l\'objectif');
assertEquals(null, $carnet->validerNote('Réseaux', 13.5, 1.5), 'Validation note valide');
assertEquals('La note doit être comprise entre 0 et 20.', $carnet->validerNote('Réseaux', -1.0, 1.5), 'Validation note invalide');

// Test stockage JSON temporaire et intégration avec Carnet
$fichierTemp = sys_get_temp_dir() . '/test_notes_' . uniqid('', true) . '.json';
try {
    $stockage = new Stockage($fichierTemp);
    $ajoutee = $stockage->ajouterNote('Algorithmique', 15.0, 2.0, 'Semestre 1');
    $notesLues = $stockage->lireNotes();
    assertEquals(1, count($notesLues), 'Ajout dans le fichier JSON');

    $bilanStockage = $carnet->calculerBilan($notesLues, 14.0);
    assertEquals(15.0, $bilanStockage['moyenne'], 'Calcul bilan depuis Stockage');

    assertEquals(true, $stockage->supprimerNote((string) $ajoutee['id']), 'Suppression note par ID');
    assertEquals(0, count($stockage->lireNotes()), 'Liste vide après suppression');

    // Compatibilité format historique avec clé "coefficient"
    $bilanLegacy = $carnet->calculerBilan([
        ['id' => 'legacy_1', 'matiere' => 'BD', 'note' => 15.5, 'coefficient' => 3],
        ['id' => 'legacy_2', 'matiere' => 'Web', 'note' => 14.0, 'coefficient' => 2],
    ]);
    assertEquals(14.9, $bilanLegacy['moyenne'], 'Compatibilité clé coefficient');
} finally {
    if (file_exists($fichierTemp)) {
        unlink($fichierTemp);
    }
}

echo "Tous les tests smoke sont passés.\n";