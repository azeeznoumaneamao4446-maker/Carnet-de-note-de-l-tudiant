<?php
declare(strict_types=1);

/** Dev A — Stockage des notes dans un fichier JSON (lire, ajouter, supprimer). */
final class Stockage
{
    public function __construct(private string $fichier)
    {
        if (!file_exists($this->fichier)) {
            if (!is_dir(dirname($this->fichier))) {
                mkdir(dirname($this->fichier), 0775, true);
            }
            file_put_contents($this->fichier, '[]');
        }
    }

    /** @return array<int, array<string, mixed>> */
    public function lire(): array
    {
        $contenu = file_get_contents($this->fichier);
        $data = json_decode($contenu === false ? '[]' : $contenu, true);
        return is_array($data) ? array_values($data) : [];
    }

    /** @param array<string, mixed> $note */
    public function ajouter(array $note): array
    {
        $note['id'] = 'n' . bin2hex(random_bytes(6));
        $notes = $this->lire();
        $notes[] = $note;
        $this->ecrire($notes);
        return $note;
    }

    public function supprimer(string $id): bool
    {
        $notes = $this->lire();
        $restantes = array_values(array_filter($notes, fn($n) => ($n['id'] ?? '') !== $id));
        if (count($restantes) === count($notes)) {
            return false;
        }
        $this->ecrire($restantes);
        return true;
    }

    public function vider(): void
    {
        $this->ecrire([]);
    }

    private function ecrire(array $notes): void
    {
        $json = json_encode($notes, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        file_put_contents($this->fichier, $json, LOCK_EX);
    }
}
