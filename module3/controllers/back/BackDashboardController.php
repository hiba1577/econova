<?php
class BackDashboardController extends Controller
{
    public function __construct() { parent::__construct('back'); }

    public function index(): void
    {
        $rdvDao = new RendezVousDAO();
        $proDao = new ProfessionnelDAO();
        $rdvStats = $rdvDao->countParStatut();
        $proStats = $proDao->countParStatut();
        $this->render('dashboard/index', [
            'title' => 'Tableau de bord', 'active' => 'dashboard',
            'rdvStats' => $rdvStats, 'proStats' => $proStats,
            'parSpecialite' => $rdvDao->countParSpecialite(),
            'semaine' => $rdvDao->countSemaine(),
            'totalRdv' => array_sum($rdvStats),
            'prochains' => array_slice(array_reverse(array_filter(
                $rdvDao->findAllJoin(), fn($r) => in_array($r['statut'], STATUTS_ACTIFS) && strtotime($r['date_rdv']) >= time()
            )), 0, 5),
        ]);
    }
}
