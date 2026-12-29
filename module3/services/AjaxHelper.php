<?php

class AjaxHelper
{
    public static function creneaux(RendezVousService $service, int $proId, string $date, ?int $exclude = null): array
    {
        $d = DateTime::createFromFormat('Y-m-d', $date);
        if ($proId <= 0 || !$d || $d->format('Y-m-d') !== $date) {
            return ['ok' => false, 'message' => 'Choisissez un professionnel et une date.', 'slots' => []];
        }
        if (!$service->jourOuvre($date)) {
            return ['ok' => true, 'ferme' => true, 'message' => 'Cabinet fermé ce jour-là (dimanche).', 'slots' => []];
        }
        return ['ok' => true, 'ferme' => false, 'slots' => $service->disponibilites($proId, $date, $exclude)];
    }
}
