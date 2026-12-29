<?php

class Professionnel
{
    public function __construct(
        private ?int $id,
        private string $nom,
        private string $prenom,
        private string $specialite,
        private string $email,
        private string $telephone,
        private string $ville,
        private string $adresse,
        private float $tarif,
        private bool $cabinetAccessible,
        private string $statut = 'en_attente'
    ) {}

    public static function fromArray(array $r): self
    {
        return new self(
            isset($r['id']) ? (int) $r['id'] : null,
            trim($r['nom'] ?? ''),
            trim($r['prenom'] ?? ''),
            trim($r['specialite'] ?? ''),
            trim($r['email'] ?? ''),
            trim($r['telephone'] ?? ''),
            trim($r['ville'] ?? ''),
            trim($r['adresse'] ?? ''),
            (float) ($r['tarif'] ?? 0),
            !empty($r['cabinet_accessible']),
            $r['statut'] ?? 'en_attente'
        );
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id, 'nom' => $this->nom, 'prenom' => $this->prenom,
            'specialite' => $this->specialite, 'email' => $this->email,
            'telephone' => $this->telephone, 'ville' => $this->ville,
            'adresse' => $this->adresse, 'tarif' => $this->tarif,
            'cabinet_accessible' => $this->cabinetAccessible ? 1 : 0, 'statut' => $this->statut,
        ];
    }

    public function getId(): ?int { return $this->id; }
    public function setId(int $id): void { $this->id = $id; }
    public function getNom(): string { return $this->nom; }
    public function getPrenom(): string { return $this->prenom; }
    public function getNomComplet(): string { return $this->prenom . ' ' . $this->nom; }
    public function getSpecialite(): string { return $this->specialite; }
    public function getEmail(): string { return $this->email; }
    public function getTelephone(): string { return $this->telephone; }
    public function getVille(): string { return $this->ville; }
    public function getAdresse(): string { return $this->adresse; }
    public function getTarif(): float { return $this->tarif; }
    public function isCabinetAccessible(): bool { return $this->cabinetAccessible; }
    public function getStatut(): string { return $this->statut; }
    public function setStatut(string $s): void { $this->statut = $s; }
}
