<?php
// MODELO DE PRODUCTOS: solo hace consultas a la tabla items

function obtenerProductosUsuario($pdo, $userId) {
    $sql = $pdo->prepare("SELECT id, title, text FROM items WHERE user_id = ?");
    $sql->execute([$userId]);
    return $sql->fetchAll();
}

function buscarProductoPorId($pdo, $id) {
    $sql = $pdo->prepare("SELECT * FROM items WHERE id = ?");
    $sql->execute([$id]);
    return $sql->fetch();
}

function crearProducto($pdo, $userId, $title, $text) {
    $sql = $pdo->prepare("INSERT INTO items (user_id, title, text) VALUES (?, ?, ?)");
    $sql->execute([$userId, $title, $text]);
    return $pdo->lastInsertId();
}

function editarProducto($pdo, $id, $title, $text) {
    $sql = $pdo->prepare("UPDATE items SET title = ?, text = ? WHERE id = ?");
    $sql->execute([$title, $text, $id]);
}

function borrarProducto($pdo, $id) {
    $sql = $pdo->prepare("DELETE FROM items WHERE id = ?");
    $sql->execute([$id]);
}
