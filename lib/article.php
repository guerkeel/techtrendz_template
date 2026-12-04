<?php

function getArticleById(PDO $pdo, int $id):array|bool
{
    $query = $pdo->prepare("SELECT * FROM articles WHERE id = :id");
    $query->bindValue(":id", $id, PDO::PARAM_INT);
    $query->execute();
    return $query->fetch(PDO::FETCH_ASSOC);
}

function getArticles(PDO $pdo, ?int $limit = null, ?int $page = null):array|bool
{

    /*
        @todo faire la requête de récupération des articles
        La requête sera différente selon les paramètres passés, commencer déjà juste avec la base en ignrorant les autre params
    */
    $sql = "SELECT * FROM articles ORDER BY id DESC";

    if ($limit !== null) {
        $sql .= " LIMIT :limit";

        if ($page !== null) {
            $sql .= " OFFSET :offset";
        }
    }

    $query = $pdo->prepare($sql);

    if ($limit !== null) {
        $query->bindValue(":limit", $limit, PDO::PARAM_INT);

        if ($page !== null) {
            $page = max(1, $page);
            $query->bindValue(":offset", ($page - 1) * $limit, PDO::PARAM_INT);
        }
    }

    $query->execute(); 
    return $query->fetchAll(PDO::FETCH_ASSOC);
}

function getTotalArticles(PDO $pdo):int|bool
{
    /*
        @todo récupérer le nombre total d'article (avec COUNT)
    */
    $query = $pdo->prepare("SELECT COUNT(*) AS total FROM articles");
    $query->execute();
    $result = $query->fetch(PDO::FETCH_ASSOC);

    return $result ? (int) $result['total'] : false;
}

function saveArticle(PDO $pdo, string $title, string $content, ?string $image, int $category_id, ?int $id = null):bool 
{
    if ($id === null) {
        /*
            @todo si id est null, alors on fait une requête d'insection
        */
        $query = $pdo->prepare(
            "INSERT INTO articles (title, content, image, category_id)
             VALUES (:title, :content, :image, :category_id)"
        );
    } else {
        /*
            @todo sinon, on fait un update
        */
        $query = $pdo->prepare(
            "UPDATE articles
             SET title = :title, content = :content, image = :image, category_id = :category_id
             WHERE id = :id"
        );
        //$query->bindValue(':id', $id, $pdo::PARAM_INT);
        $query->bindValue(':id', $id, PDO::PARAM_INT);      
    }

    // @todo on bind toutes les valeurs communes
    $query->bindValue(':title', $title);
    $query->bindValue(':content', $content);
    $query->bindValue(':image', $image, $image === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
    $query->bindValue(':category_id', $category_id, PDO::PARAM_INT);

    return $query->execute();  
}

function deleteArticle(PDO $pdo, int $id):bool
{
    
    /*
        @todo Faire la requête de suppression
    */
    $query = $pdo->prepare("DELETE FROM articles WHERE id = :id");
    $query->bindValue(':id', $id, PDO::PARAM_INT);
    $query->execute();

    return $query->rowCount() > 0;
}