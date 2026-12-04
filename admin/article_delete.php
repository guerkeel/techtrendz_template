<?php
require_once __DIR__ . "/../lib/config.php";
require_once __DIR__ . "/../lib/session.php";
adminOnly();

require_once __DIR__ . "/../lib/pdo.php";
require_once __DIR__ . "/../lib/tools.php";
require_once __DIR__ . "/../lib/article.php";
require_once __DIR__ . "/templates/header.php";

$article = false;
$errors = [];
$messages = [];

// On valide l'id (getArticleById attend un int, "abc" provoquerait une TypeError)
$id = filter_var($_GET["id"] ?? null, FILTER_VALIDATE_INT);
if ($id !== false && $id > 0) {
    $article = getArticleById($pdo, $id);
}
if ($article) {
    if (deleteArticle($pdo, $id)) {
        deleteImageFile($article['image']);   // on supprime aussi l'image du disque
        $messages[] = "L'article a bien été supprimé";
    } else {
        $errors[] = "Une erreur s'est produite lors de la suppression";
    }
} else {
    $errors[] = "L'article n'existe pas";
}
?>
<div class="row text-center my-5">
    <h1>Suppression article</h1>
    <?php foreach ($messages as $message) { ?>
        <div class="alert alert-success" role="alert">
            <?= htmlspecialchars($message); ?>
        </div>
    <?php } ?>
    <?php foreach ($errors as $error) { ?>
        <div class="alert alert-danger" role="alert">
            <?= htmlspecialchars($error); ?>
        </div>
    <?php } ?>
    <p><a href="articles.php" class="btn btn-primary">Retour à la liste</a></p>
</div>

<?php require_once __DIR__ . "/templates/footer.php"; ?>
