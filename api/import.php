<?php
require_once 'db.php';

// Helper to load JSON and report errors
function loadJson($filename) {
    $path = __DIR__ . '/../json_data/' . $filename;
    if (!file_exists($path)) {
        echo "<span style='color:orange'>Warning: File not found: $filename</span><br>";
        return false;
    }
    $content = file_get_contents($path);
    $data = json_decode($content, true);
    if (json_last_error() !== JSON_ERROR_NONE) {
        echo "<span style='color:red'>JSON Error in <b>$filename</b>: " . json_last_error_msg() . "</span><br>";
        return false;
    }
    return $data;
}

// Helper to convert dates to ISO (YYYY-MM-DD)
function toIsoDate($dateStr) {
    if (!$dateStr) return '';
    // Try to parse using strtotime
    $ts = strtotime($dateStr);
    if ($ts === false) return $dateStr; // Return original if parse fails
    return date('Y-m-d', $ts);
}

try {
    $pdo->beginTransaction();

    // 1. Import Persons
    $persons = loadJson('persons.json');
    if ($persons) {
        $stmt = $pdo->prepare("INSERT OR REPLACE INTO persons (person_id, given_name, surname, sex, birth_date, birth_date_type, deceased, death_date, birth_place_id, active_spouse_id, jyotisha_gothra, jyotisha_nakshatra, jyotisha_rashi, custom_json, divorces_json, archived) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        
        foreach ($persons as $p) {
            $jyotisha = $p['jyotisha'] ?? [];
            
            // Convert dates to ISO
            $bDate = toIsoDate($p['birth_date'] ?? '');
            $dDate = toIsoDate($p['death_date'] ?? '');

            $stmt->execute([
                $p['person_id'],
                $p['given_name'] ?? '',
                $p['surname'] ?? '',
                $p['sex'] ?? '',
                $bDate,
                $p['birth_date_type'] ?? '',
                ($p['deceased'] ?? false) ? 1 : 0,
                $dDate,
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
        echo "Imported " . count($persons) . " persons.<br>";
    }

    // 2. Import Families
    $families = loadJson('families.json');
    if ($families) {
        $stmt = $pdo->prepare("INSERT OR REPLACE INTO families (family_id, husband_id, wife_id, marriage_date, marriage_place_id, children_json) VALUES (?, ?, ?, ?, ?, ?)");
        foreach ($families as $f) {
            $mDate = toIsoDate($f['marriage_date'] ?? '');
            
            $stmt->execute([
                $f['family_id'],
                $f['husband_id'] ?? '',
                $f['wife_id'] ?? '',
                $mDate,
                $f['marriage_place_id'] ?? '',
                json_encode($f['children'] ?? [])
            ]);
        }
        echo "Imported " . count($families) . " families.<br>";
    }

    // 3. Import Places
    $places = loadJson('places.json');
    if ($places) {
        $stmt = $pdo->prepare("INSERT OR REPLACE INTO places (place_id, place_name, district, state, country, pincode, notes) VALUES (?, ?, ?, ?, ?, ?, ?)");
        foreach ($places as $id => $data) {
            $stmt->execute([
                $id,
                $data['place'] ?? '',
                $data['district'] ?? '',
                $data['state'] ?? '',
                $data['country'] ?? '',
                $data['pincode'] ?? '',
                $data['notes'] ?? ''
            ]);
        }
        echo "Imported places.<br>";
    }

    // 4. Import Contacts
    $contacts = loadJson('contacts.json');
    if ($contacts) {
        $stmt = $pdo->prepare("INSERT OR REPLACE INTO contacts (person_id, email, phone, note) VALUES (?, ?, ?, ?)");
        foreach ($contacts as $c) {
            $stmt->execute([
                $c['person_id'],
                $c['email'] ?? '',
                $c['phone'] ?? '',
                $c['note'] ?? ''
            ]);
        }
        echo "Imported contacts.<br>";
    }

    // 5. Import Photos
    $photos = loadJson('photos.json');
    if ($photos) {
        $stmt = $pdo->prepare("INSERT OR REPLACE INTO photos (person_id, url) VALUES (?, ?)");
        foreach ($photos as $id => $url) {
            $stmt->execute([$id, $url]);
        }
        echo "Imported photos.<br>";
    }

    // 6. Updates & Welcome
    // Clear old entries first to avoid duplicates on re-import
    $pdo->exec("DELETE FROM updates");
    $pdo->exec("DELETE FROM welcome");

    $updates = loadJson('updates.json');
    if ($updates) {
        $stmt = $pdo->prepare("INSERT INTO updates (date, message, expiry, url) VALUES (?, ?, ?, ?)");
        // Handle if single object or array
        $u_arr = (array_keys($updates) !== range(0, count($updates) - 1)) ? [$updates] : $updates;
        foreach ($u_arr as $u) {
            $stmt->execute([
                toIsoDate($u['date'] ?? ''), 
                $u['message'] ?? '', 
                toIsoDate($u['expiry'] ?? ''),
                $u['url'] ?? ''
            ]);
        }
        echo "✅ Imported updates.<br>";
    }
    
    $welcome = loadJson('welcome.json');
    if ($welcome) {
        $stmt = $pdo->prepare("INSERT INTO welcome (message, start_date, expiry) VALUES (?, ?, ?)");
        // Handle if single object or array
        $w_arr = (array_keys($welcome) !== range(0, count($welcome) - 1)) ? [$welcome] : $welcome;
        foreach ($w_arr as $w) {
            $stmt->execute([
                $w['Message'] ?? $w['message'] ?? '', 
                toIsoDate($w['Date'] ?? $w['start_date'] ?? ''), 
                toIsoDate($w['Expiry'] ?? $w['expiry'] ?? '')
            ]);
        }
        echo "✅ Imported welcome message.<br>";
    }

    $pdo->commit();
    echo "<b>Data Import Complete!</b>";

} catch (Exception $e) {
    $pdo->rollBack();
    die("Import failed: " . $e->getMessage());
}
?>
