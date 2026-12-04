<?php
require_once __DIR__ . "/lib/config.php";
require_once __DIR__ . "/lib/session.php";
require_once __DIR__ . "/lib/pdo.php";
require_once __DIR__ . "/lib/article.php";

//@todo On doit récupérer l'id en paramètre d'url et appeler la fonction getArticleById récupérer l'article
$article = false;

if (isset($_GET['id'])) {
    $id = filter_var($_GET['id'], FILTER_VALIDATE_INT);

    if ($id !== false && $id > 0) {
        $article = getArticleById($pdo, $id);
    }
}

if (!$article ) {
    http_response_code(404);
}

require_once __DIR__ . "/templates/header.php";
?>

<?php if ($article) { ?>
    <?php
    $imagePath = !empty($article['image'])
        ? "/uploads/articles/" .$article['image']
        : "/assets/images/default-article.jpg";
    ?>
    <div class="row flex-lg-row-reverse align-items-center g-5 py-5">
        <div class="col-10 col-sm-8 col-lg-6">
            <img src="<?= htmlspecialchars($imagePath) ?>"
                 class="d-block mx-lg-auto img-fluid"
                 alt="<?= htmlspecialchars($article['title']) ?>"
                 width="700" height="500" loading="lazy">
        </div>
        <div class="col-lg-6">
            <h1 class="display-5 fw-bold text-body-emphasis lh-1 mb-3">
                <?= htmlspecialchars($article['title']) ?>
            </h1>
            <p class="lead"><?= nl2br(htmlspecialchars($article['content'])) ?></p>
        </div>
    </div>
<?php } else { ?>
    <div class="alert alert-danger" role="alert">
        Article introuvable
    </div>
<?php } ?>

<?php require_once __DIR__ . "/templates/footer.php"; ?>