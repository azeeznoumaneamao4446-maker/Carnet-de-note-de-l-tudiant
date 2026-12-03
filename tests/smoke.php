<?php
declare(strict_types=1);
// Tests de fumée : logique du carnet et stockage JSON.
require __DIR__ . '/../src/Stockage.php';
require __DIR__ . '/../src/Carnet.php';

$ok = 0; $ko = 0;
function verifier(string $nom, bool $cond): void {
    global $ok, $ko;
    echo ($cond ? 'OK   ' : 'FAIL ') . $nom . PHP_EOL;
    $cond ? $ok++ : $ko++;
}

$notes = [
    ['note' => 10, 'coefficient' => 1, 'matiere' => 'A', 'date' => '2026-01-01'],
    ['note' => 16, 'coefficient' => 2, 'matiere' => 'B', 'date' => '2026-01-02'],
];
verifier('moyenne pondérée = 14', Carnet::moyenne($notes) === 14.0);
verifier('moyenne vide = null', Carnet::moyenne([]) === null);
verifier('mention 14 = Bien', Carnet::mention(14.0) === 'Bien');
verifier('mention 9.99 = Insuffisant', Carnet::mention(9.99) === 'Insuffisant');
verifier('mention 16 = Très bien', Carnet::mention(16.0) === 'Très bien');
verifier('note > 20 refusée', Carnet::valider(['matiere' => 'X', 'note' => 21, 'coefficient' => 1, 'date' => '2026-01-01'])[1] !== []);
verifier('matière vide refusée', Carnet::valider(['matiere' => ' ', 'note' => 12, 'coefficient' => 1, 'date' => '2026-01-01'])[1] !== []);
verifier('note valide acceptée', Carnet::valider(['matiere' => 'X', 'note' => '12.5', 'coefficient' => 2, 'date' => '2026-01-01'])[1] === []);
$prog = Carnet::progression($notes);
verifier('progression : 10 puis 14', $prog[0]['moyenne'] === 10.0 && $prog[1]['moyenne'] === 14.0);
verifier('note nécessaire pour 15 (coef 1) = 18', Carnet::noteNecessaire($notes, 15, 1) === 18.0);

$tmp = sys_get_temp_dir() . '/notes_test_' . uniqid() . '.json';
$s = new Stockage($tmp);
$n = $s->ajouter(['matiere' => 'X', 'note' => 12, 'coefficient' => 1, 'date' => '2026-01-01']);
verifier('ajout puis lecture', count($s->lire()) === 1);
verifier('suppression', $s->supprimer($n['id']) && count($s->lire()) === 0);
unlink($tmp);

echo PHP_EOL . "$ok réussis, $ko échoués" . PHP_EOL;
exit($ko ? 1 : 0);
