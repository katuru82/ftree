<?php
session_start();
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
require_once 'db.php';

$dataset = $_GET['dataset'] ?? $_GET['type'] ?? 'persons';

// --- HANDLE SAVING DATA (POST) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Security Check
    if (empty($_SESSION['admin_logged_in'])) {
        echo json_encode(['success' => false, 'error' => 'Unauthorized: Please login first.']);
        exit;
    }

    $input = json_decode(file_get_contents('php://input'), true);
    if (!is_array($input)) {
        echo json_encode(['success' => false, 'error' => 'Invalid JSON input']);
        exit;
    }

    try {
        $pdo->beginTransaction();

        if ($dataset === 'persons') {
            $pdo->exec("DELETE FROM persons");
            $stmt = $pdo->prepare("INSERT INTO persons (person_id, given_name, surname, sex, birth_date, birth_date_type, deceased, death_date, birth_place_id, active_spouse_id, jyotisha_gothra, jyotisha_nakshatra, jyotisha_rashi, custom_json, divorces_json, archived) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            
            foreach ($input as $p) {
                $jyotisha = $p['jyotisha'] ?? [];
                $stmt->execute([
                    $p['person_id'],
                    $p['given_name'] ?? '',
                    $p['surname'] ?? '',
                    $p['sex'] ?? '',
                    $p['birth_date'] ?? '',
                    $p['birth_date_type'] ?? '',
                    ($p['deceased'] ?? false) ? 1 : 0,
                    $p['death_date'] ?? '',
                    $p['birth_place_id'] ?? '',
                    $p['active_spouse_id'] ?? '',
                    $jyotisha['gothra'] ?? '',
                    $jyotisha['nakshatra'] ?? '',
                    $jyotisha['rashi'] ?? '',
                    json_encode($p['custom'] ?? new stdClass()),
                    json_encode($p['divorces'] ?? []),
                    ($p['archived'] ?? false) ? 1 : 0
                ]);
            }
        }
        elseif ($dataset === 'families') {
            $pdo->exec("DELETE FROM families");
            $stmt = $pdo->prepare("INSERT INTO families (family_id, husband_id, wife_id, marriage_date, marriage_place_id, children_json) VALUES (?, ?, ?, ?, ?, ?)");
            foreach ($input as $f) {
                $stmt->execute([
                    $f['family_id'],
                    $f['husband_id'] ?? '',
                    $f['wife_id'] ?? '',
                    $f['marriage_date'] ?? '',
                    $f['marriage_place_id'] ?? '',
                    json_encode($f['children'] ?? [])
                ]);
            }
        }
        elseif ($dataset === 'places') {
            $pdo->exec("DELETE FROM places");
            $stmt = $pdo->prepare("INSERT INTO places (place_id, place_name, district, state, country, pincode, notes) VALUES (?, ?, ?, ?, ?, ?, ?)");
            foreach ($input as $p) {
                // Admin panel sends array of objects with 'id' or 'place_id'
                $id = $p['place_id'] ?? $p['id']; 
                $stmt->execute([
                    $id,
                    $p['place'] ?? $p['place_name'] ?? '',
                    $p['district'] ?? '',
                    $p['state'] ?? '',
                    $p['country'] ?? '',
                    $p['pincode'] ?? '',
                    $p['notes'] ?? ''
                ]);
            }
        }
        elseif ($dataset === 'contacts') {
            $pdo->exec("DELETE FROM contacts");
            $stmt = $pdo->prepare("INSERT INTO contacts (person_id, email, phone, note) VALUES (?, ?, ?, ?)");
            foreach ($input as $c) {
                $stmt->execute([
                    $c['person_id'],
                    $c['email'] ?? '',
                    $c['phone'] ?? '',
                    $c['note'] ?? ''
                ]);
            }
        }
        elseif ($dataset === 'photos') {
            $pdo->exec("DELETE FROM photos");
            $stmt = $pdo->prepare("INSERT INTO photos (person_id, url) VALUES (?, ?)");
            foreach ($input as $ph) {
                // Admin panel sends array: [{id: "I001", url: "..."}]
                $stmt->execute([$ph['id'], $ph['url']]);
            }
        }
        elseif ($dataset === 'updates') {
            $pdo->exec("DELETE FROM updates");
            $stmt = $pdo->prepare("INSERT INTO updates (date, message, expiry, url) VALUES (?, ?, ?, ?)");
            foreach ($input as $u) {
                $stmt->execute([$u['date'], $u['message'], $u['expiry'], $u['url'] ?? '']);
            }
        }
        elseif ($dataset === 'welcome') {
            $pdo->exec("DELETE FROM welcome");
            $stmt = $pdo->prepare("INSERT INTO welcome (message, start_date, expiry) VALUES (?, ?, ?)");
            foreach ($input as $w) {
                $stmt->execute([$w['message'], $w['start_date'], $w['expiry']]);
            }
        }
        elseif ($dataset === 'config') {
            $configFile = __DIR__ . '/../config.json';
            if (!file_put_contents($configFile, json_encode($input, JSON_PRETTY_PRINT))) {
                throw new Exception("Failed to write config.json");
            }
            // No database changes for config, but we commit the empty transaction to keep flow consistent
        }

        $pdo->commit();
        echo json_encode(['success' => true]);
    } catch (Exception $e) {
        $pdo->rollBack();
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
    exit;
}

// --- HANDLE READING DATA (GET) ---
try {
    if ($dataset === 'persons' || $dataset === 'contacts') { 
        if ($dataset === 'contacts') {
             $stmt = $pdo->query("SELECT * FROM contacts");
             echo json_encode($stmt->fetchAll());
        } else {
            $stmt = $pdo->query("SELECT * FROM persons");
            $rows = $stmt->fetchAll();
            $output = [];
            foreach ($rows as $row) {
                $row['deceased'] = (bool)$row['deceased'];
                $row['archived'] = (bool)$row['archived'];
                $row['custom'] = json_decode($row['custom_json'] ?? '{}');
                $row['divorces'] = json_decode($row['divorces_json'] ?? '[]');
                $row['jyotisha'] = [
                    'gothra' => $row['jyotisha_gothra'],
                    'nakshatra' => $row['jyotisha_nakshatra'],
                    'rashi' => $row['jyotisha_rashi']
                ];
                unset($row['custom_json'], $row['divorces_json'], $row['jyotisha_gothra'], $row['jyotisha_nakshatra'], $row['jyotisha_rashi']);
                $output[] = $row;
            }
            echo json_encode($output);
        }
    }
    elseif ($dataset === 'families') {
        $stmt = $pdo->query("SELECT * FROM families");
        $rows = $stmt->fetchAll();
        $output = [];
        foreach ($rows as $row) {
            $row['children'] = json_decode($row['children_json'] ?? '[]');
            unset($row['children_json']);
            $output[] = $row;
        }
        echo json_encode($output);
    }
    elseif ($dataset === 'places') {
        $stmt = $pdo->query("SELECT * FROM places");
        $rows = $stmt->fetchAll();
        $output = [];
        foreach ($rows as $row) {
            $id = $row['place_id'];
            unset($row['place_id']);
            $row['place'] = $row['place_name'];
            unset($row['place_name']);
            $output[$id] = $row;
        }
        echo json_encode($output);
    }
    elseif ($dataset === 'photos') {
        $stmt = $pdo->query("SELECT * FROM photos");
        $rows = $stmt->fetchAll();
        $output = [];
        foreach ($rows as $row) {
            $output[$row['person_id']] = $row['url'];
        }
        echo json_encode($output);
    }
    elseif ($dataset === 'updates') {
        $stmt = $pdo->query("SELECT date, message, expiry, url FROM updates");
        echo json_encode($stmt->fetchAll());
    }
    elseif ($dataset === 'welcome') {
        $stmt = $pdo->query("SELECT message, start_date, expiry FROM welcome");
        echo json_encode($stmt->fetchAll());
    }
    else {
        echo json_encode(['error' => 'Invalid dataset']);
    }

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
?>