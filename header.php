<nav>
    <ul>
        <li><a href="index.php">ACCUEIL</a></li>
        <li><a href="agences.php">NOS AGENCES</a></li>
        <li><a href="client/login.php">CLIENT</a></li>
        <?php if(isset($_SESSION['client_id'])): ?>
            <li><a href="client/dashboard.php">MON COMPTE</a></li>
            <li><a href="client/logout.php">DÉCONNEXION</a></li>
        <?php else: ?>
            <li><a href="client/login.php">SE CONNECTER</a></li>
            <li><a href="client/inscription.php">S'INSCRIRE</a></li>
        <?php endif; ?>
        <li><a href="admin/login.php">ADMIN</a></li>
    </ul>
</nav>