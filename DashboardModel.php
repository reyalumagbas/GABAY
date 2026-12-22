
<?php

class DashboardModel
{
    private function db(): PDO
    {
        require_once __DIR__ . '/../../config/pdo_v2.php';

        return getGabayV2PDO();
    }

    public function getDashboardStats(): array
    {
        $pdo = $this->db();

        $stmt = $pdo->query('SELECT COUNT(*) FROM mothers');
        $totalMothers = (int) $stmt->fetchColumn();

        $stmt = $pdo->query('SELECT COUNT(*) FROM postnatal_visits');
        $totalVisits = (int) $stmt->fetchColumn();

        $stmt = $pdo->query('SELECT COUNT(*) FROM appointments');
        $totalAppointments = (int) $stmt->fetchColumn();

        $stmt = $pdo->query('SELECT COUNT(*) FROM referrals');
        $totalReferrals = (int) $stmt->fetchColumn();

        return [
            'total_mothers' => $totalMothers,
            'total_visits' => $totalVisits,
            'total_appointments' => $totalAppointments,
            'total_referrals' => $totalReferrals
        ];
    }
}