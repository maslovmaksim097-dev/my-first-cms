
<?php

/**
 * Класс для обработки подкатегорий
 */
class Subcategory
{
    public $id = null;
    public $name = null;
    public $categoryId = null;

    public function __construct($data = array())
    {
        if (isset($data['id'])) {
            $this->id = (int) $data['id'];
        }

        if (isset($data['name'])) {
            $this->name = $data['name'];
        }

        if (isset($data['categoryId'])) {
            $this->categoryId = (int) $data['categoryId'];
        }
    }

    public function storeFormValues($params)
    {
        $this->__construct($params);
    }

    public static function getById($id)
    {
        $conn = new PDO(
            CmsConfig::$db_dsn,
            CmsConfig::$db_username,
            CmsConfig::$db_password
        );

        $st = $conn->prepare(
            "SELECT * FROM subcategories WHERE id = :id"
        );

        $st->bindValue(":id", $id, PDO::PARAM_INT);
        $st->execute();

        $row = $st->fetch();
        $conn = null;

        if ($row) {
            return new Subcategory($row);
        }

        return false;
    }

    public static function getList($numRows = 1000000)
    {
        $conn = new PDO(
            CmsConfig::$db_dsn,
            CmsConfig::$db_username,
            CmsConfig::$db_password
        );

        $sql = "SELECT * FROM subcategories
                ORDER BY categoryId ASC, name ASC
                LIMIT :numRows";

        $st = $conn->prepare($sql);
        $st->bindValue(":numRows", $numRows, PDO::PARAM_INT);
        $st->execute();

        $list = array();

        while ($row = $st->fetch()) {
            $list[] = new Subcategory($row);
        }

        $totalRows = $conn->query(
            "SELECT COUNT(*) FROM subcategories"
        )->fetchColumn();

        $conn = null;

        return array(
            "results" => $list,
            "totalRows" => $totalRows
        );
    }

    public static function belongsToCategory($subcategoryId, $categoryId)
    {
        $conn = new PDO(
            CmsConfig::$db_dsn,
            CmsConfig::$db_username,
            CmsConfig::$db_password
        );

        $st = $conn->prepare(
            "SELECT id FROM subcategories
             WHERE id = :subcategoryId
             AND categoryId = :categoryId"
        );

        $st->bindValue(":subcategoryId", $subcategoryId, PDO::PARAM_INT);
        $st->bindValue(":categoryId", $categoryId, PDO::PARAM_INT);
        $st->execute();

        $result = $st->fetch();
        $conn = null;

        return (bool) $result;
    }

    public function insert()
    {
        $conn = new PDO(
            CmsConfig::$db_dsn,
            CmsConfig::$db_username,
            CmsConfig::$db_password
        );

        $st = $conn->prepare(
            "INSERT INTO subcategories (name, categoryId)
             VALUES (:name, :categoryId)"
        );

        $st->bindValue(":name", $this->name, PDO::PARAM_STR);
        $st->bindValue(":categoryId", $this->categoryId, PDO::PARAM_INT);
        $st->execute();

        $this->id = $conn->lastInsertId();
        $conn = null;
    }

    public function update()
    {
        $conn = new PDO(
            CmsConfig::$db_dsn,
            CmsConfig::$db_username,
            CmsConfig::$db_password
        );

        $st = $conn->prepare(
            "UPDATE subcategories
             SET name = :name, categoryId = :categoryId
             WHERE id = :id"
        );

        $st->bindValue(":name", $this->name, PDO::PARAM_STR);
        $st->bindValue(":categoryId", $this->categoryId, PDO::PARAM_INT);
        $st->bindValue(":id", $this->id, PDO::PARAM_INT);
        $st->execute();

        $conn = null;
    }

    public function delete()
    {
        $conn = new PDO(
            CmsConfig::$db_dsn,
            CmsConfig::$db_username,
            CmsConfig::$db_password
        );

        $st = $conn->prepare(
            "DELETE FROM subcategories WHERE id = :id LIMIT 1"
        );

        $st->bindValue(":id", $this->id, PDO::PARAM_INT);
        $st->execute();

        $conn = null;
    }
}
