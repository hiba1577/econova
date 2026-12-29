<?php

class RendezVous
{
    public function __construct(
        private ?int $id,
        private int $professionnelId,
        private int $utilisateurId,
        private string $dateRdv,      
        private string $motif,
        private string $statut = 'en_attente'
    ) {}

    public static function fromArray(array $r): self
    {
        $dt = $r['date_rdv'] ?? '';
        if (!empty($r['heure_rdv']) && !empty($r['date_rdv']) && strlen($dt) === 10) {
            $dt = $r['date_rdv'] . ' ' . $r['heure_rdv'] . ':00';
        }
        return new self(
            isset($r['id']) ? (int) $r['id'] : null,
            (int) ($r['professionnel_id'] ?? 0),
            (int) ($r['utilisateur_id'] ?? 0),
            $dt,
            trim($r['motif'] ?? ''),
            $r['statut'] ?? 'en_attente'
        );
    }

    public function getId(): ?int { return $this->id; }
    public function setId(int $id): void { $this->id = $id; }
    public function getProfessionnelId(): int { return $this->professionnelId; }
    public function getUtilisateurId(): int { return $this->utilisateurId; }
    public function getDateRdv(): string { return $this->dateRdv; }
    public function getDate(): string { return substr($this->dateRdv, 0, 10); }
    public function getHeure(): string { return substr($this->dateRdv, 11, 5); }
    public function getTimestamp(): int { return (int) strtotime($this->dateRdv); }
    public function getMotif(): string { return $this->motif; }
    public function getStatut(): string { return $this->statut; }
    public function setStatut(string $s): void { $this->statut = $s; }
}
