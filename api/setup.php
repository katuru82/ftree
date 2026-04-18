<?php
require_once 'db.php';

try {
    // 1. Persons Table
    $pdo->exec("CREATE TABLE IF NOT EXISTS persons (
        person_id TEXT PRIMARY KEY,
        given_name TEXT,
        surname TEXT,
        sex TEXT,
        birth_date TEXT,
        birth_date_type TEXT,
        deceased INTEGER DEFAULT 0,
        death_date TEXT,
        birth_place_id TEXT,
        active_spouse_id TEXT,
        jyotisha_gothra TEXT,
        jyotisha_nakshatra TEXT,
        jyotisha_rashi TEXT,
        custom_json TEXT,
        divorces_json TEXT,
        archived INTEGER DEFAULT 0
    )");

    // 2. Families Table
    $pdo->exec("CREATE TABLE IF NOT EXISTS families (
        family_id TEXT PRIMARY KEY,
        husband_id TEXT,
        wife_id TEXT,
        marriage_date TEXT,
        marriage_place_id TEXT,
        children_json TEXT
    )");

    // 3. Places Table
    $pdo->exec("CREATE TABLE IF NOT EXISTS places (
        place_id TEXT PRIMARY KEY,
        place_name TEXT,
        district TEXT,
        state TEXT,
        country TEXT,
        pincode TEXT,
        notes TEXT
    )");

    // 4. Contacts Table
    $pdo->exec("CREATE TABLE IF NOT EXISTS contacts (
        person_id TEXT PRIMARY KEY,
        email TEXT,
        phone TEXT,
        note TEXT
    )");

    // 5. Photos Table
    $pdo->exec("CREATE TABLE IF NOT EXISTS photos (
        person_id TEXT PRIMARY KEY,
        url TEXT
    )");

    // 6. Updates & Welcome
    $pdo->exec("CREATE TABLE IF NOT EXISTS updates (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        date TEXT,
        message TEXT,
        expiry TEXT,
        url TEXT
    )");

    $pdo->exec("CREATE TABLE IF NOT EXISTS welcome (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        message TEXT,
        start_date TEXT,
        expiry TEXT
    )");

    // Migration: Add 'url' column to updates table if it doesn't exist
    try {
        $pdo->exec("ALTER TABLE updates ADD COLUMN url TEXT");
    } catch (PDOException $e) {
        // Ignore error if column already exists
    }

    echo "Database tables created successfully in data/family_tree.db";

} catch (PDOException $e) {
    die("Setup failed: " . $e->getMessage());
}
?>