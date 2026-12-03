<?php

function obtenerProductosUsuario($pdo, $userId) {
    $stmt = $pdo->prepare('SELECT * FROM items WHERE user_id = :user_id');
    $stmt->execute([':user_id' => $userId]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function crearProducto($pdo, $userId, $titulo, $texto) {
    $stmt = $pdo->prepare('INSERT INTO items (user_id, title, text) VALUES (:user_id, :title, :text)');
    $stmt->execute([
        ':user_id' => $userId,
        ':title'   => $titulo,
        ':text'    => $texto,
    ]);
    return $pdo->lastInsertId();
}

function buscarProductoPorId($pdo, $id) {
    $stmt = $pdo->prepare('SELECT * FROM items WHERE id = :id');
    $stmt->execute([':id' => $id]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

function editarProducto($pdo, $id, $titulo, $texto) {
    $stmt = $pdo->prepare('UPDATE items SET title = :title, text = :text WHERE id = :id');
    $stmt->execute([
        ':title' => $titulo,
        ':text'  => $texto,
        ':id'    => $id,
    ]);
}

function borrarProducto($pdo, $id) {
    $stmt = $pdo->prepare('DELETE FROM items WHERE id = :id');
    $stmt->execute([':id' => $id]);
}