<?php

function isAuthenticated(): bool
{
    return isset($_SESSION["loggedin"]) && $_SESSION["loggedin"] === true;
}

function authenticate(): void
{
    session_start();
    if (!isAuthenticated()) {
        header("Location: login.php");
        exit;
    }
}
