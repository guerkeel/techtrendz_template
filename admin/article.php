<?php
require_once __DIR__ . "/../lib/config.php";
require_once __DIR__ . "/../lib/session.php";
adminOnly();

require_once __DIR__ . "/../lib/pdo.php";
require_once __DIR__ . "/../lib/tools.php";
require_once __DIR__ . "/../lib/article.php";
require_once __DIR__ . "/../lib/category.php";
require_once __DIR__ . "/templates/header.php";


$errors = [];
$messages = [];
$id = null;            // null = ajout, entier = modification
$currentImage = null;  // image actuellement enregistrée en base (jamais lue depuis le formulaire)
$article = [
    'title' => '',
    'content' => '',
    'category_id' => '',
    'image' => null
];

$categories = getCategories($pdo);

if (isset($_GET['id'])) {
    //requête pour récupérer les données de l'article en cas de modification
    $id = filter_var($_GET['id'], FILTER_VALIDATE_INT);
    $existing = ($id !== false && $id > 0) ? getArticleById($pdo, $id) : false;

    if ($existing === false) {
        $errors[] = "L'article n'existe pas";
        $article = false;
    } else {
        $article = $existing;
        $currentImage = $existing['image'];
    }
    $pageTitle = "Formulaire modification article";
} else {
    $pageTitle = "Formulaire ajout article";
}

if (isset($_POST['saveArticle']) && $article !== false) {

    //@todo Amélioration : gérer la gestion des erreurs sur les champs (champ vide etc.)
    $title       = trim($_POST['title'] ?? '');
    $content     = trim($_POST['content'] ?? '');
    $category_id = (int) ($_POST['category_id'] ?? 0);

    if ($title === '') {
        $errors[] = "Le titre est obligatoire";
    }
    if ($content === '') {
        $errors[] = "Le contenu est obligatoire";
    }
    if (!in_array($category_id, array_map('intval', array_column($categories, 'id')), true)) {
        $errors[] = "La catégorie n'est pas valide";
    }

    $fileName = $currentImage;   // par défaut on garde l'image actuelle
    $newFile = null;             // nouveau fichier uploadé (pour le retirer si la sauvegarde échoue)
    $imageToDelete = null;       // ancienne image à supprimer une fois l'article sauvegardé

    // On ne touche aux fichiers que si les champs sont valides
    if (!$errors) {
        // Si un fichier est envoyé
        if (isset($_FILES["file"]["tmp_name"]) && $_FILES["file"]["tmp_name"] != '') {
            $extensions = [
                'image/jpeg' => 'jpg',
                'image/png'  => 'png',
                'image/gif'  => 'gif',
                'image/webp' => 'webp',
            ];
            $checkImage = @getimagesize($_FILES["file"]["tmp_name"]);

            if ($checkImage !== false && isset($extensions[$checkImage['mime']])) {
                // slugify enlève le point : on le reconstruit avec l'extension réelle du fichier
                $baseName = slugify(pathinfo($_FILES["file"]["name"], PATHINFO_FILENAME));
                $newFile = uniqid() . '-' . $baseName . '.' . $extensions[$checkImage['mime']];

                /* On déplace le fichier uploadé dans notre dossier upload, dirname(__DIR__)
                    permet de cibler le dossier parent car on se trouve dans admin
                */
                if (move_uploaded_file($_FILES["file"]["tmp_name"], dirname(__DIR__) . _ARTICLES_IMAGES_FOLDER_ . $newFile)) {
                    $fileName = $newFile;
                    // On supprimera l'ancienne image si on a posté une nouvelle (après la sauvegarde)
                    $imageToDelete = $currentImage;
                } else {
                    $newFile = null;
                    $errors[] = 'Le fichier n\'a pas été uploadé';
                }
            } else {
                $errors[] = 'Le fichier doit être une image (jpg, png, gif ou webp)';
            }
        } elseif ($id !== null && isset($_POST['delete_image'])) {
            // Si on a coché la case de suppression d'image, on supprime l'image
            $fileName = null;
            $imageToDelete = $currentImage;
        }
    }

    /* On stocke toutes les données envoyés dans un tableau pour pouvoir afficher
       les informations dans les champs. C'est utile pas exemple si on upload un mauvais
       fichier et qu'on ne souhaite pas perdre les données qu'on avait saisit.
    */
    $article = [
        'title' => $title,
        'content' => $content,
        'category_id' => $category_id,
        'image' => $fileName
    ];
    // Si il n'y a pas d'erreur on peut faire la sauvegarde
    if (!$errors) {
        // On passe toutes les données à la fonction saveArticle ($id est déjà un int ou null)
        $res = saveArticle($pdo, $title, $content, $fileName, $category_id, $id);

        if ($res) {
            $messages[] = "L'article a bien été sauvegardé";
            deleteImageFile($imageToDelete);
            $currentImage = $fileName;
            //On vide le tableau article pour avoir les champs de formulaire vides
            if ($id === null) {
                $article = [
                    'title' => '',
                    'content' => '',
                    'category_id' => '',
                    'image' => null
                ];
            }
        } else {
            $errors[] = "L'article n'a pas été sauvegardé";
            deleteImageFile($newFile);   // on retire le fichier uploadé inutilement
        }
    } else {
        deleteImageFile($newFile);
    }
}

?>
<h1><?= htmlspecialchars($pageTitle); ?></h1>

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
<?php if ($article !== false) { ?>
    <form method="POST" enctype="multipart/form-data">
        <div class="mb-3">
            <label for="title" class="form-label">Titre</label>
            <input type="text" class="form-control" id="title" name="title" value="<?= htmlspecialchars($article['title']); ?>">
        </div>
        <div class="mb-3">
            <label for="content" class="form-label">Contenu</label>
            <textarea class="form-control" id="content" name="content" rows="8"><?= htmlspecialchars($article['content']); ?></textarea>
        </div>
        <div class="mb-3">
            <label for="category" class="form-label">Catégorie</label>
            <select name="category_id" id="category" class="form-select">
                <?php foreach ($categories as $category) { ?>
                    <option value="<?= (int) $category['id'] ?>" <?php if (isset($article['category_id']) && $article['category_id'] == $category['id']) { ?>selected="selected" <?php }; ?>><?= htmlspecialchars($category['name']) ?></option>
                <?php } ?>
            </select>
        </div>

        <?php if ($id !== null && !empty($article['image'])) { ?>
            <p>
                <img src="<?= htmlspecialchars(_ARTICLES_IMAGES_FOLDER_ . $article['image']) ?>" alt="<?= htmlspecialchars($article['title']) ?>" width="100">
                <label for="delete_image">Supprimer l'image</label>
                <input type="checkbox" name="delete_image" id="delete_image">
            </p>
        <?php } ?>
        <p>
            <input type="file" name="file" id="file" accept="image/*">
        </p>

        <input type="submit" name="saveArticle" class="btn btn-primary" value="Enregistrer">

    </form>

<?php } ?>



<?php require_once __DIR__ . "/templates/footer.php"; ?>
