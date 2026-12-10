<?php
session_start();

// The forms on this website only send text values. Remove any value sent as a list
// (for example a hand-edited address like products.php?q[]=1), so it cannot cause an error.
foreach ($_GET as $key => $value) {
    if (is_array($value)) {
        unset($_GET[$key]);
    }
}
foreach ($_POST as $key => $value) {
    if (is_array($value)) {
        unset($_POST[$key]);
    }
}

// Returns true if no user is logged in.
function isGuest()
{
    return !isset($_SESSION['user']);
}

// Returns true only if the current user's role is 'customer'.
function isCustomer()
{
    return isset($_SESSION['user']) && $_SESSION['user']['role'] === 'customer';
}

// Returns true only if the current user's role is 'admin'.
function isAdmin()
{
    return isset($_SESSION['user']) && $_SESSION['user']['role'] === 'admin';
}

// Returns true only if the current user's role is 'pharmacist'.
function isPharmacist()
{
    return isset($_SESSION['user']) && $_SESSION['user']['role'] === 'pharmacist';
}

// Returns true only if the current user's role is 'storekeeper'.
function isStorekeeper()
{
    return isset($_SESSION['user']) && $_SESSION['user']['role'] === 'storekeeper';
}
