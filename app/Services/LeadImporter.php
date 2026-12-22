<?php
declare(strict_types=1);

namespace App\Services;

use App\Repositories\CompanyRepository;
use InvalidArgumentException;
use PDO;
use Throwable;

final class LeadImporter
{
    public function __construct(private PDO $db, private CompanyRepository $repo) {}

    public function save(array $values, int $actor): array
    {
        // A pre-check alone cannot prevent simultaneous uploads from inserting duplicates.
        $index = $this->db->query("SHOW INDEX FROM company_emails WHERE Non_unique = 0")->fetchAll(PDO::FETCH_ASSOC);
        $keys = [];
        foreach ($index as $column) $keys[$column['Key_name']][] = $column['Column_name'];
        if (!in_array(['email'], $keys, true)) {
            throw new InvalidArgumentException('Run the unique lead email database migration before importing.');
        }
        $stats = ['total'=>count($values), 'added'=>0, 'companies'=>0, 'duplicates'=>0, 'invalid'=>0, 'personal'=>0, 'unmatched'=>0];
        $seen = $domains = $groups = [];
        foreach ($values as $value) {
            $email = strtolower(trim($value));
            if (strlen($email) > 150 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $stats['invalid']++;
                continue;
            }
            if (isset($seen[$email])) {
                $stats['duplicates']++;
                continue;
            }
            $seen[$email] = true;
            $domains[substr(strrchr($email, '@'), 1)] = true;
        }
        $this->db->beginTransaction();
        try {
            $matches = $positions = $eligible = [];
            $existing = $this->db->query('SELECT company_id,email,sort_order FROM company_emails');
            while ($row = $existing->fetch(PDO::FETCH_ASSOC)) {
                $email = strtolower(trim($row['email']));
                if (isset($seen[$email])) {
                    unset($seen[$email]);
                    $stats['duplicates']++;
                }
                $host = substr(strrchr($email, '@') ?: '@', 1);
                $id = (int)$row['company_id'];
                if (isset($domains[$host])) $matches[$host][$id] = true;
                $positions[$id] = max($positions[$id] ?? 0, 1 + (int)$row['sort_order']);
            }
            $companies = $this->db->query('SELECT id,company_name,website,contact_role FROM companies');
            while ($row = $companies->fetch(PDO::FETCH_ASSOC)) {
                $url = strtolower(trim((string)$row['website']));
                $host = preg_replace('~^www\.~', '', (string)parse_url(str_contains($url, '://') ? $url : 'https://' . $url, PHP_URL_HOST));
                $id = (int)$row['id'];
                foreach ([$host, strtolower(trim($row['company_name']))] as $key) {
                    if (isset($domains[$key])) $matches[$key][$id] = true;
                }
                if ($row['contact_role'] === 'Client' && isset($domains[$host])) $eligible[$id] = $host;
            }
            foreach ($seen as $email => $_) {
                $domain = substr(strrchr($email, '@'), 1);
                if (preg_match('/^(gmail|googlemail|yahoo|hotmail|outlook|live|aol|icloud|me|msn|ymail|rediffmail|protonmail|mail)\.(com|in|co\.in|co\.uk|ru)$/D', $domain)) {
                    $stats['personal']++;
                    continue;
                }
                $groups[$domain][] = $email;
            }
            $insert = $this->db->prepare('INSERT INTO company_emails(company_id,email,sort_order) VALUES (?,?,?)');
            foreach ($groups as $domain => $emails) {
                $ids = $matches[$domain] ?? [];
                $id = array_key_first($ids);
                if (count($ids) > 1 || ($id && ($eligible[$id] ?? '') !== $domain)) {
                    $stats['unmatched'] += count($emails);
                    continue;
                }
                $position = $positions[$id] ?? 0;
                if ($position >= CompanyService::MAX_EMAILS) {
                    $stats['unmatched'] += count($emails);
                    continue;
                }
                if (!$id) {
                    $id = $this->repo->insertCompany([
                        'contact_role'=>'Client', 'also_vendor'=>0, 'company_name'=>$domain,
                        'country'=>'Unknown', 'website'=>'https://' . $domain, 'industry'=>null,
                        'contact_person'=>null, 'phone'=>null, 'notes'=>null, 'outreach_result'=>'Email sent',
                        'created_by_account_id'=>$actor, 'handled_by_account_id'=>$actor,
                    ]);
                    $stats['companies']++;
                }
                foreach ($emails as $email) {
                    if ($position >= CompanyService::MAX_EMAILS) {
                        $stats['unmatched']++;
                        continue;
                    }
                    $insert->execute([$id, $email, $position++]);
                    $stats['added']++;
                }
                $this->repo->insertActivity('company_update', $id, null, $actor, 'Lead emails imported.');
            }
            $this->db->commit();
            return $stats;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $e;
        }
    }
}
