<div class="workspace-band" aria-hidden="true"></div>
<aside class="workspace-sidebar" data-module="finances">
    <a class="workspace-crumb" href="index.php?page=home#stop-finances"><?php echo et_icon('arrow-left'); ?> <?php echo e(t('scene.return')); ?></a>
    <div class="workspace-module">
        <span class="workspace-module-icon"><?php echo et_icon('receipt'); ?></span>
        <p class="workspace-module-name">Recette des Finances</p>
    </div>
    <div class="sidebar-person">
        <?php echo et_icon('user'); ?>
        <div>
            <strong><?php echo e($_SESSION['prenom'] . ' ' . $_SESSION['nom']); ?></strong>
            <small>Espace citoyen</small>
        </div>
    </div>
    <nav aria-label="Recette des Finances">
        <a href="index.php?page=declarer-propriete" <?php if ($currentPage == 'declarer-propriete') echo 'aria-current="page"'; ?>>
            <span class="guichet-no" aria-hidden="true">01</span> Déclarer une propriété
        </a>
        <a href="index.php?page=payer-impot" <?php if ($currentPage == 'payer-impot') echo 'aria-current="page"'; ?>>
            <span class="guichet-no" aria-hidden="true">02</span> Payer mes impôts
        </a>
        <a href="index.php?page=mes-recus" <?php if ($currentPage == 'mes-recus') echo 'aria-current="page"'; ?>>
            <span class="guichet-no" aria-hidden="true">03</span> Mes reçus
        </a>
        <a href="index.php?page=mes-paiements-postaux"><span class="guichet-no" aria-hidden="true">04</span> Paiements à la Poste</a>
    </nav>
    <a class="sidebar-logout" href="index.php?page=module&id=finances">
        <?php echo et_icon('arrow-left'); ?> Retour à la Recette des Finances
    </a>
</aside>
