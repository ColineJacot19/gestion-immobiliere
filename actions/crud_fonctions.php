<?php
// actions/crud_functions.php

function validate_required_fields($required_fields, $data) {
    $errors = [];
    foreach ($required_fields as $field) {
        if (empty($data[$field])) {
            $errors[] = "Le champ $field est obligatoire";
        }
    }
    return $errors;
}

// Préparation des données pour les requêtes SQL
function prepare_data($fields, $post_data) {
    $data = [];
    foreach ($fields as $field) {
        $value = $post_data[$field] ?? null;
        
        // Convertir les chaînes vides en NULL pour éviter les erreurs SQL
        if ($value === '' || $value === null || $value === 'null') {
            $data[":$field"] = null;  // ✅ AVEC le :
        }
        // Convertir "0" en vrai 0 pour les champs numériques
        elseif ($value === '0' || $value === 0) {
            $data[":$field"] = 0;     // ✅ AVEC le :
        }
        // Garder la valeur telle quelle
        else {
            $data[":$field"] = $value; // ✅ AVEC le :
        }
    }
    return $data;
}
// Création d'un nouvel enregistrement (CREATE)
function create_record($pdo, $table, $fields, $data) {
    $fields_list = implode(', ', $fields);
    $placeholders = ':' . implode(', :', $fields);
    
    $sql = "INSERT INTO $table ($fields_list) VALUES ($placeholders)";
    $stmt = $pdo->prepare($sql);
    
    // Préparer les données avec : devant les clés
    if ($stmt->execute($data)) {
        return [
            'success' => true,
            'id' => $pdo->lastInsertId()
        ];
    }

    return ['success' => false];
}

// Mettre à jour un enregistrement (UPDATE)
function update_record($pdo, $table, $fields, $data, $id_field, $id_value) {
    $set_clauses = [];
    foreach ($fields as $field) {
        $set_clauses[] = "$field = :$field";
    }
    $set_string = implode(', ', $set_clauses);
    
    $sql = "UPDATE $table SET $set_string WHERE $id_field = :id";
    $stmt = $pdo->prepare($sql);
    
    // Préparer les données avec : devant les clés
    $data[':id'] = $id_value;
    
    if ($stmt->execute($data)) {
        return [
            'success' => true,
            'affected_rows' => $stmt->rowCount()
        ];
    }
    
    return ['success' => false];
}

function delete_record($pdo, $table, $id_field, $id_value, $display_fields = []) {
    // Vérifier l'ID
    if (empty($id_value) || !is_numeric($id_value)) {
        return [
            'success' => false,
            'error' => 'ID invalide'
        ];
    }

    try {
        $check_fields = empty($display_fields) ? '*' : implode(', ', $display_fields);
        $check_sql = "SELECT $check_fields FROM $table WHERE $id_field = ?";
        $check_stmt = $pdo->prepare($check_sql);
        $check_stmt->execute([$id_value]);
        $record = $check_stmt->fetch();
        
        if (!$record) {
            return [
                'success' => false,
                'error' => 'Enregistrement introuvable'
            ];
        }

        // Supprimer
        $delete_sql = "DELETE FROM $table WHERE $id_field = ?";
        $delete_stmt = $pdo->prepare($delete_sql);

        if ($delete_stmt->execute([$id_value])) {
            return [
                'success' => true,
                'record' => $record,
                'message' => 'Suppression réussie'
            ];
        }

        return [
            'success' => false,
            'error' => 'Erreur lors de la suppression'
        ];
    } catch (PDOException $e) {
        // Gestion des contraintes de clés étrangères
        if (strpos($e->getMessage(), 'foreign key constraint') !== false) {
            return [
                'success' => false,
                'error' => 'Impossible de supprimer : des enregistrements liés existent'
            ];
        }
        
        return [
            'success' => false,
            'error' => 'Erreur technique : ' . $e->getMessage()
        ];
    }
}

// Lire un enregistrement par ID (READ)
function get_record_by_id($pdo, $table, $id_field, $id_value) {
    if (empty($id_value)) {
        return null;
    }
    
    $sql = "SELECT * FROM $table WHERE $id_field = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$id_value]);
    
    return $stmt->fetch();
}

// Lire tous les enregistrements avec options (READ ALL)
function get_all_records($pdo, $table, $options = []) {
    $order_by = $options['order_by'] ?? '';
    $limit = $options['limit'] ?? '';
    $where = $options['where'] ?? '';
    
    $sql = "SELECT * FROM $table";
    
    if ($where) {
        $sql .= " WHERE $where";
    }
    
    if ($order_by) {
        $sql .= " ORDER BY $order_by";
    }
    
    if ($limit) {
        $sql .= " LIMIT $limit";
    }
    
    $stmt = $pdo->query($sql);
    return $stmt->fetchAll();
}

// Vérifier si un enregistrement existe
function record_exists($pdo, $table, $id_field, $id_value) {
    $sql = "SELECT COUNT(*) FROM $table WHERE $id_field = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$id_value]);
    
    return $stmt->fetchColumn() > 0;
}

// Compter les enregistrements
function count_records($pdo, $table, $where = '') {
    $sql = "SELECT COUNT(*) FROM $table";
    
    if ($where) {
        $sql .= " WHERE $where";
    }
    
    $stmt = $pdo->query($sql);
    return $stmt->fetchColumn();
}
?>