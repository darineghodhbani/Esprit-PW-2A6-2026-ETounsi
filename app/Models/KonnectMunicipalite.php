<?php
declare(strict_types=1);

/** Confirmation serveur des paiements municipaux Konnect. */
final class KonnectMunicipalite
{
    public static function config(): array
    {
        $path = __DIR__ . '/../../config.local.php';
        return is_file($path) ? require $path : [];
    }

    public static function api(array $config, string $path, ?array $payload = null): array
    {
        $base = rtrim((string) ($config['konnect_api_base'] ?? 'https://api.sandbox.konnect.network/api/v2'), '/');
        if (!in_array($base, ['https://api.sandbox.konnect.network/api/v2', 'https://api.konnect.network/api/v2'], true)
            || empty($config['konnect_api_key'])) {
            throw new RuntimeException('Configuration Konnect invalide.');
        }
        $headers = "Accept: application/json\r\nx-api-key: " . $config['konnect_api_key'] . "\r\n";
        if ($payload !== null) $headers .= "Content-Type: application/json\r\n";
        $context = stream_context_create(['http' => [
            'method' => $payload === null ? 'GET' : 'POST',
            'header' => $headers,
            'content' => $payload === null ? '' : json_encode($payload, JSON_THROW_ON_ERROR),
            'timeout' => 20,
            'ignore_errors' => true,
            'follow_location' => 0,
        ]]);
        $raw = @file_get_contents($base . $path, false, $context);
        $status = $http_response_header[0] ?? '';
        if ($raw === false || !preg_match('~^HTTP/\S+ 2\d\d~', $status)) {
            throw new RuntimeException('API Konnect indisponible.');
        }
        $json = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
        if (!is_array($json)) throw new RuntimeException('Réponse Konnect invalide.');
        return $json;
    }

    public static function confirmer(PDO $db, string $reference, array $config): bool
    {
        if (!preg_match('/^[a-f0-9]{24}$/i', $reference)) return false;
        $query = $db->prepare('SELECT p.*,d.id_citoyen FROM municipalite_paiement p
            JOIN municipalite_demande d ON d.id_demande=p.id_demande
            WHERE p.reference=? AND p.mode_paiement="konnect"');
        $query->execute([$reference]);
        $ligne = $query->fetch();
        if (!$ligne) return false;
        if ($ligne['statut'] === 'payee') return true;
        if ($ligne['statut'] !== 'en_attente') return false;
        $response = self::api($config, '/payments/' . rawurlencode($reference));
        $payment = $response['payment'] ?? [];
        $montant = (int) round((float) $ligne['montant'] * 1000);
        $success = false;
        foreach (($payment['transactions'] ?? []) as $transaction) {
            if (($transaction['status'] ?? '') === 'success') $success = true;
        }
        if (($payment['id'] ?? '') !== $reference || ($payment['status'] ?? '') !== 'completed'
            || ($payment['token'] ?? '') !== 'TND' || (int) ($payment['amount'] ?? -1) !== $montant
            || (int) ($payment['reachedAmount'] ?? -1) < $montant || !$success
            || ($payment['orderId'] ?? '') !== 'ETM-' . $ligne['id_demande'] . '-' . $ligne['id_paiement']) return false;
        $db->beginTransaction();
        try {
            $update = $db->prepare('UPDATE municipalite_paiement SET statut="payee",paye_le=NOW()
                WHERE id_paiement=? AND statut="en_attente" AND reference=?');
            $update->execute([$ligne['id_paiement'], $reference]);
            if ($update->rowCount() === 1) {
                $db->prepare('INSERT INTO municipalite_notification (id_citoyen,id_demande,titre,message) VALUES (?,?,?,?)')
                    ->execute([$ligne['id_citoyen'], $ligne['id_demande'], 'Paiement confirmé', 'Votre paiement municipal a été confirmé.']);
            }
            $db->commit();
        } catch (Throwable $e) {
            if ($db->inTransaction()) $db->rollBack();
            throw $e;
        }
        return true;
    }
}
