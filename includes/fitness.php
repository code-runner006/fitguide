<?php
// Fitness helpers: exercises, weight tracking and profile validation.

// ---------- Exercises ----------

// All muscle groups, A-Z
function exercise_groups(mysqli $conn) {
    $result = $conn->query("SELECT DISTINCT muscle_group FROM exercises ORDER BY muscle_group");
    return array_column($result->fetch_all(MYSQLI_ASSOC), "muscle_group");
}

// Search exercises by name, muscle group and difficulty
function search_exercises(mysqli $conn, $q = "", $group = "", $level = "") {
    $sql = "SELECT id, name, muscle_group, difficulty, equipment, description, instructions
            FROM exercises WHERE 1 = 1";
    $types = "";
    $params = [];

    if ($q !== "") {
        $sql .= " AND name LIKE ?";
        $types .= "s";
        $params[] = "%" . addcslashes($q, "%_\\") . "%";
    }
    if ($group !== "") {
        $sql .= " AND muscle_group = ?";
        $types .= "s";
        $params[] = $group;
    }
    if ($level !== "") {
        $sql .= " AND difficulty = ?";
        $types .= "s";
        $params[] = $level;
    }
    $sql .= " ORDER BY muscle_group, FIELD(difficulty, 'beginner', 'intermediate', 'advanced'), name LIMIT 200";

    $stmt = $conn->prepare($sql);
    if ($params) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    return $rows;
}