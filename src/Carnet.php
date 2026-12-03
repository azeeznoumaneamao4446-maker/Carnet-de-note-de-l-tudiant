<?php
declare(strict_types=1);

/** Dev B — Logique : validation, moyenne pondérée, mention, progression. */
final class Carnet
{
    /**
     * Valide et normalise une note saisie.
     * @return array{0: array<string, mixed>|null, 1: string[]} [note, erreurs]
     */
    public static function valider(array $e): array
    {
        $err = [];
        $matiere = trim((string)($e['matiere'] ?? ''));
        $intitule = trim((string)($e['intitule'] ?? ''));
        $note = $e['note'] ?? null;
        $coef = $e['coefficient'] ?? 1;
        $date = (string)($e['date'] ?? date('Y-m-d'));

        if ($matiere === '' || mb_strlen($matiere) > 50) $err[] = 'La matière est obligatoire (50 caractères max).';
        if (mb_strlen($intitule) > 80) $err[] = "L'intitulé fait 80 caractères max.";
        if (!is_numeric($note) || (float)$note < 0 || (float)$note > 20) $err[] = 'La note doit être comprise entre 0 et 20.';
        if (!is_numeric($coef) || (float)$coef <= 0 || (float)$coef > 10) $err[] = 'Le coefficient doit être entre 0 (exclu) et 10.';
        $d = DateTime::createFromFormat('Y-m-d', $date);
        if (!$d || $d->format('Y-m-d') !== $date) $err[] = 'Date invalide (AAAA-MM-JJ).';

        if ($err) return [null, $err];
        return [[
            'matiere' => $matiere,
            'intitule' => $intitule === '' ? 'Évaluation' : $intitule,
            'note' => round((float)$note, 2),
            'coefficient' => round((float)$coef, 2),
            'date' => $date,
        ], []];
    }

    public static function moyenne(array $notes): ?float
    {
        $somme = 0.0; $coefs = 0.0;
        foreach ($notes as $n) {
            $somme += $n['note'] * $n['coefficient'];
            $coefs += $n['coefficient'];
        }
        return $coefs > 0 ? round($somme / $coefs, 2) : null;
    }

    public static function mention(?float $m): string
    {
        if ($m === null) return 'Aucune note';
        if ($m >= 16) return 'Très bien';
        if ($m >= 14) return 'Bien';
        if ($m >= 12) return 'Assez bien';
        if ($m >= 10) return 'Passable';
        return 'Insuffisant';
    }

    /** Moyenne par matière. */
    public static function parMatiere(array $notes): array
    {
        $groupes = [];
        foreach ($notes as $n) $groupes[$n['matiere']][] = $n;
        $res = [];
        foreach ($groupes as $matiere => $liste) {
            $m = self::moyenne($liste);
            $res[] = [
                'matiere' => $matiere,
                'moyenne' => $m,
                'nb' => count($liste),
                'min' => min(array_column($liste, 'note')),
                'max' => max(array_column($liste, 'note')),
                'mention' => self::mention($m),
            ];
        }
        usort($res, fn($a, $b) => $b['moyenne'] <=> $a['moyenne']);
        return $res;
    }

    /** Moyenne générale cumulée après chaque note (ordre chronologique). */
    public static function progression(array $notes): array
    {
        usort($notes, fn($a, $b) => [$a['date'], $a['id'] ?? ''] <=> [$b['date'], $b['id'] ?? '']);
        $cumul = []; $points = [];
        foreach ($notes as $n) {
            $cumul[] = $n;
            $points[] = ['date' => $n['date'], 'note' => $n['note'], 'moyenne' => self::moyenne($cumul)];
        }
        return $points;
    }

    /** Tendance : écart entre la moyenne actuelle et celle avant les 3 dernières notes. */
    public static function tendance(array $progression): ?float
    {
        $n = count($progression);
        if ($n < 2) return null;
        $ref = $progression[max(0, $n - 4)]['moyenne'];
        return round($progression[$n - 1]['moyenne'] - $ref, 2);
    }

    /** Note moyenne nécessaire sur un devoir de coefficient $coef pour atteindre $objectif. */
    public static function noteNecessaire(array $notes, float $objectif, float $coef = 1): ?float
    {
        $somme = 0.0; $coefs = 0.0;
        foreach ($notes as $n) { $somme += $n['note'] * $n['coefficient']; $coefs += $n['coefficient']; }
        if ($coef <= 0) return null;
        return round(($objectif * ($coefs + $coef) - $somme) / $coef, 2);
    }

    public static function resume(array $notes): array
    {
        $m = self::moyenne($notes);
        $prog = self::progression($notes);
        $valeurs = array_column($notes, 'note');
        return [
            'notes' => $notes,
            'moyenne' => $m,
            'mention' => self::mention($m),
            'nbNotes' => count($notes),
            'meilleure' => $valeurs ? max($valeurs) : null,
            'pire' => $valeurs ? min($valeurs) : null,
            'matieres' => self::parMatiere($notes),
            'progression' => $prog,
            'tendance' => self::tendance($prog),
        ];
    }
}
