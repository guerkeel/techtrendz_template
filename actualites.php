<?php
require_once __DIR__ . "/lib/config.php";
require_once __DIR__ . "/lib/session.php";
require_once __DIR__ . "/lib/pdo.php";
require_once __DIR__ . "/lib/article.php";
require_once __DIR__ . "/templates/header.php";

// @todo On doit appeler getArticles pour récupérer les articles et faire une boucle pour les afficher
// $articles = getArticles($pdo);


$articles = getArticles($pdo);
?>

<h1>TechTrendz Actualités</h1>
<div class="row text-center">
    <?php if ($articles) { ?>
        <?php foreach ($articles as $article) { ?>
            <?php require __DIR__ . "/templates/article_part.php"; ?>
        <?php } ?>
    <?php } else { ?>
    <div class="alert alert-info" role="alert">
            Aucun article pour le moment.
        </div>
    <?php } ?>
</div>

<?php require_once __DIR__ . "/templates/footer.php"; ?>