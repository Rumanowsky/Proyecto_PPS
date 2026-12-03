<?php
// MODELO DE USUARIOS: solo hace consultas a la tabla users

function buscarUsuario($pdo, $username) {
    $sql = $pdo->prepare("SELECT * FROM users WHERE username = ?");
    $sql->execute([$username]);
    return $sql->fetch();
}

function crearUsuario($pdo, $username, $password) {
    $claveSegura = password_hash($password, PASSWORD_DEFAULT);
    $sql = $pdo->prepare("INSERT INTO users (username, password) VALUES (?, ?)");
    $sql->execute([$username, $claveSegura]);
}
