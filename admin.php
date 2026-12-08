<?php

require("config.php");
session_start();
$action = isset($_GET['action']) ? $_GET['action'] : "";
$username = isset($_SESSION['username']) ? $_SESSION['username'] : "";

if ($action != "login" && $action != "logout" && !$username) {
    login();
    exit;
}

switch ($action) {
    case 'login':
        login();
        break;
    case 'logout':
        logout();
        break;
    case 'newArticle':
        newArticle();
        break;
    case 'editArticle':
        editArticle();
        break;
    case 'deleteArticle':
        deleteArticle();
        break;
    case 'listCategories':
        listCategories();
        break;
    case 'newCategory':
        newCategory();
        break;
    case 'editCategory':
        editCategory();
        break;
    case 'deleteCategory':
        deleteCategory();
        break;
    case 'listSubcategories':
        listSubcategories();
        break;
    case 'newSubcategory':
        newSubcategory();
        break;
    case 'editSubcategory':
        editSubcategory();
        break;
    case 'deleteSubcategory':
        deleteSubcategory();
        break;
    case 'listUsers':
        listUsers();
        break;
    case 'newUser':
        newUser();
        break;
    case 'editUser':
        editUser();
        break;
    case 'deleteUser':
        deleteUser();
        break;
    default:
        listArticles();
}

/**
 * Авторизация пользователя -- установка значения в сессию
 */
function login()
{
    $results = array();
    $results['pageTitle'] = "Admin Login | Widget News";

    if (isset($_POST['login'])) {

        // Пользователь получает форму входа: попытка авторизировать пользователя

        if ($_POST['username'] == CmsConfig::$admin_username
                && $_POST['password'] == CmsConfig::$admin_password) {

            // Вход прошел успешно: создаем сессию и перенаправляем на страницу администратора
            $_SESSION['username'] = CmsConfig::$admin_username;
            header("Location: admin.php");
        } elseif ($active = testMatches($_POST)) {
            if ($active == 'active') {
                $_SESSION['username'] = $_POST['username'];
                header("Location: admin.php");
            } else { 
                $results['errorMessage'] = "Ваша учетная запись не активна "
                  . "обратитесь к администратору.";
                require(CmsConfig::$template_path . "/admin/loginForm.php");
            }
        } else {
            // Ошибка входа: выводим сообщение об ошибке для пользователя
            $results['errorMessage'] = "Неправильный пароль, попробуйте ещё раз.";
            require(CmsConfig::$template_path . "/admin/loginForm.php");
        }
    } else {

        // Пользователь еще не получил форму: выводим форму
        require(CmsConfig::$template_path . "/admin/loginForm.php");
    }
}


function logout()
{
    unset($_SESSION['username']);
    header("Location: admin.php");
}


function newArticle()
{
    $results = array();
    $results['pageTitle'] = "New Article";
    $results['formAction'] = "newArticle";

    if (isset($_POST['saveChanges'])) {
        //            echo "<pre>";
        //            print_r($results);
        //            print_r($_POST);
        //            echo "<pre>";
        //            В $_POST данные о статье сохраняются корректно
        // Пользователь получает форму редактирования статьи: сохраняем новую статью
        $article = new Article();
        $article->storeFormValues($_POST);
        //            echo "<pre>";
        //            print_r($article);
        //            echo "<pre>";
        //            А здесь данные массива $article уже неполные(есть только Число от даты, категория и полный текст статьи)

         if (!Subcategory::belongsToCategory(
            $article->subcategoryId,
            $article->categoryId
        )) {
            $results['errors'][] =
                "Ошибка: Выбранная категория не соответствует подкатегории!";
        }

        if (!empty($results['errors'])) {
            $results = prepareArticleForm($results);
            require(CmsConfig::$template_path . "/admin/editArticle.php");
            return;
        }

        $article->insert();
        header("Location: admin.php?status=changesSaved");
    } elseif (isset($_POST['cancel'])) {

        // Пользователь сбросил результаты редактирования: возвращаемся к списку статей
        header("Location: admin.php");
    } else {

        // Пользователь еще не получил форму редактирования: выводим форму
        $results['article'] = null;
        $results['errors'] = array();

        $results = prepareArticleForm($results);
        require(CmsConfig::$template_path . "/admin/editArticle.php");
    }
}


/**
 * Редактирование статьи
 *
 * @return null
 */
function editArticle()
{
    $results = array();
    $results['pageTitle'] = "Edit Article";
    $results['formAction'] = "editArticle";

    if (isset($_POST['saveChanges'])) {

        // Пользователь получил форму редактирования статьи: сохраняем изменения
        if (!$article = Article::getById((int)$_POST['articleId'])) {
            header("Location: admin.php?error=articleNotFound");
            return;
        }

        $article->storeFormValues($_POST);

        $results['article'] = $article;
        $results['errors'] = array();

        if (!Subcategory::belongsToCategory(
            $article->subcategoryId,
            $article->categoryId
        )) {
            $results['errors'][] =
                "Ошибка: Выбранная категория не соответствует подкатегории!";
        }

        if (!empty($results['errors'])) {
            $results = prepareArticleForm($results);
            require(CmsConfig::$template_path . "/admin/editArticle.php");
            return;
        }

        $article->update();
        header("Location: admin.php?status=changesSaved");
    } elseif (isset($_POST['cancel'])) {

        // Пользователь отказался от результатов редактирования: возвращаемся к списку статей
        header("Location: admin.php");
    } else {

        // Пользвоатель еще не получил форму редактирования: выводим форму
        $results['article'] = Article::getById((int)$_GET['articleId']);
        $results['errors'] = array();

        $results = prepareArticleForm($results);

        require(CmsConfig::$template_path . "/admin/editArticle.php");
    }
}


function deleteArticle()
{
    if (!$article = Article::getById((int)$_GET['articleId'])) {
        header("Location: admin.php?error=articleNotFound");
        return;
    }

    $article->delete();
    header("Location: admin.php?status=articleDeleted");
}


function listArticles()
{
    $results = array();

    $data = Article::getList();
    $results['articles'] = $data['results'];
    $results['totalRows'] = $data['totalRows'];

    $data = Category::getList();
    $results['categories'] = array();
    foreach ($data['results'] as $category) {
        $results['categories'][$category->id] = $category;
    }

    $data = Subcategory::getList();
    $results['subcategories'] = array();

    foreach ($data['results'] as $subcategory) {
        $results['subcategories'][$subcategory->id] = $subcategory;
    }

    $results['pageTitle'] = "Все статьи";

    if (isset($_GET['error'])) { // вывод сообщения об ошибке (если есть)
        if ($_GET['error'] == "articleNotFound") {
            $results['errorMessage'] = "Error: Article not found.";
        }
    }

    if (isset($_GET['status'])) { // вывод сообщения (если есть)
        if ($_GET['status'] == "changesSaved") {
            $results['statusMessage'] = "Your changes have been saved.";
        }
        if ($_GET['status'] == "articleDeleted") {
            $results['statusMessage'] = "Article deleted.";
        }
    }

    require(CmsConfig::$template_path . "/admin/listArticles.php");
}

function listCategories()
{
    $results = array();
    $data = Category::getList();
    $results['categories'] = $data['results'];
    $results['totalRows'] = $data['totalRows'];
    $results['pageTitle'] = "Article Categories";

    if (isset($_GET['error'])) {
        if ($_GET['error'] == "categoryNotFound") {
            $results['errorMessage'] = "Error: Category not found.";
        }
        if ($_GET['error'] == "categoryContainsArticles") {
            $results['errorMessage'] = "Error: Category contains articles. "
                . "Delete the articles, or assign them to another category, "
                . "before deleting this category.";
        }
        if ($_GET['error'] == "categoryContainsSubcategories") {
            $results['errorMessage'] = "Error: Category contains subcategories. Delete its subcategories first.";
        }
    }

    if (isset($_GET['status'])) {
        if ($_GET['status'] == "changesSaved") {
            $results['statusMessage'] = "Your changes have been saved.";
        }
        if ($_GET['status'] == "categoryDeleted") {
            $results['statusMessage'] = "Category deleted.";
        }
    }

    require(CmsConfig::$template_path . "/admin/listCategories.php");
}


function newCategory() {
    $results = array();
    $results['pageTitle'] = "New Category";
    $results['formAction'] = "newCategory";
    $results['category'] = new Category;

    if (isset($_POST['saveChanges'])) {
        $category = new Category;
        $category->storeFormValues($_POST);


        try {
            $category->insert();

            $subcategory = new Subcategory;
            $subcategory->name = "Основная";
            $subcategory->categoryId = $category->id;
            $subcategory->insert();

            header("Location: admin.php?action=listCategories&status=changesSaved");
        } catch (Exception $e) {

            error_log($e->getMessage());

            $results['errorMessage'] = "Не удалось создать категорию или подкатегорию";
            $results['category'] = $category;
        }
    } elseif (isset($_POST['cancel'])) {
        header("Location: admin.php?action=listCategories");
    } else {
        require(CmsConfig::$template_path . "/admin/editCategory.php");
    }
}


function editCategory()
{
    $results = array();
    $results['pageTitle'] = "Edit Article Category";
    $results['formAction'] = "editCategory";

    if (isset($_POST['saveChanges'])) {

        // User has posted the category edit form: save the category changes

        if (!$category = Category::getById((int)$_POST['categoryId'])) {
            header("Location: admin.php?action=listCategories&error=categoryNotFound");
            return;
        }

        $category->storeFormValues($_POST);
        $category->update();
        header("Location: admin.php?action=listCategories&status=changesSaved");
    } elseif (isset($_POST['cancel'])) {

        // User has cancelled their edits: return to the category list
        header("Location: admin.php?action=listCategories");
    } else {

        // User has not posted the category edit form yet: display the form
        $results['category'] = Category::getById((int)$_GET['categoryId']);
        require(CmsConfig::$template_path . "/admin/editCategory.php");
    }
}


function deleteCategory()
{
    if (!$category = Category::getById((int)$_GET['categoryId'])) {
        header("Location: admin.php?action=listCategories&error=categoryNotFound");
        return;
    }

    $subcategories = Subcategory::getList();

    foreach ($subcategories['results'] as $subcategory) {
        if ($subcategory->categoryId == $category->id) {
            header("Location: admin.php?action=listCategories&error=categoryContainsSubcategories");
            return;
        }
    }

    $articles = Article::getList(1000000, $category->id);

    if ($articles['totalRows'] > 0) {
        header("Location: admin.php?action=listCategories&error=categoryContainsArticles");
        return;
    }

    $category->delete();
    header("Location: admin.php?action=listCategories&status=categoryDeleted");
}

/*
 * Работа с пользователями
 */
  
/** 
* Список всех пользователей
*/ 
function listUsers()
{
    $results = array();
    $data = User::getList();
    $results['users'] = $data['results'];
    $results['totalRows'] = $data['totalRows'];
    $results['pageTitle'] = "Users";

    if (isset($_GET['error'])) {
        if ($_GET['error'] == "userNotFound") 
                            $results['errorMessage'] = "Error: User not found.";
        }

    if (isset($_GET['status'])) {
        if ($_GET['status'] == "changesSaved") 
                    $results['statusMessage'] = "Your changes have been saved.";
        if ($_GET['status'] == "userDeleted") 
                                    $results['statusMessage'] = "User deleted.";
    }

    require(CmsConfig::$template_path . "/admin/listUsers.php");  
}

/** 
* Функция создания нового пользователя
*/
function newUser()
{
    $results = array();
    $results['pageTitle'] = "New User";
    $results['formAction'] = "newUser";

    if (isset($_POST['saveChanges'])) {
        
        $user = new User($_POST);
                 
        //если логин существует - пишем об этом, если нет - сохраняем
        if ($user->insert($_POST)) {
            header("Location: admin.php?action=newUser&error=loginExists");
        } else {
            header("Location: admin.php?action=listUsers&status=changesSaved");
        }
    } elseif (isset($_POST['cancel'])) {
        header("Location: admin.php?action=listUsers");
    } else {
        if (isset($_GET['error'])) {
            if ($_GET['error'] == 'loginExists') {
                $results['errorMessage'] = 'Логин занят';
            }
        }
        $results['user'] = new User;
        require(CmsConfig::$template_path . "/admin/editUser.php");
    }
}

/** 
* Функция изменения свойств пользователя
*/
function editUser()
{
    $results = array();
    $results['pageTitle'] = "Edit User";
    $results['formAction'] = "editUser";

    if (isset( $_POST['saveChanges'])) {

        $user = new User($_POST);
        
// если пользователь меняет логин на занятый выводим форму вновь, если логин 
// не занят - сохраняем
        if ($user->update($_POST)) {
           header("Location: admin.php?action=editUser&error=loginExists&"
                   . "userLogin=" . $_POST['userLogin']); 
        } else {
           header("Location: admin.php?action=listUsers&status=changesSaved");
        }
    } elseif (isset($_POST['cancel'])) {

        header("Location: admin.php?action=listUsers");
    } else {
        if (isset($_GET['error'])) {
            if ($_GET['error'] == 'loginExists') {
                $results['errorMessage'] = 'Логин занят';
            }
        }
        $results['user'] = User::getByLogin($_GET['userLogin']);
        require(CmsConfig::$template_path . "/admin/editUser.php");
    }
}

/** 
* Функция удаления пользователя
*/
function deleteUser()
{
    if (!$user = User::getByLogin($_GET['userLogin'])) {
        header("Location: admin.php?action=listUsers&error=userNotFound");
        return;
    }

    $user->delete();
    header("Location: admin.php?action=listUsers&status=userDeleted"); 
}


function prepareArticleForm($results)
{
    $data = Category::getList();
    $results['categories'] = $data['results'];

    $data = Subcategory::getList();
    $results['subcategories'] = array();

    foreach ($data['results'] as $subcategory) {
        $results['subcategories'][$subcategory->categoryId][] = $subcategory;
    }

    return $results;
}


function listSubcategories()
{
    $results = array();

    $data = Subcategory::getList();
    $results['subcategories'] = $data['results'];
    $results['totalRows'] = $data['totalRows'];

    $data = Category::getList();
    $results['categories'] = array();

    foreach ($data['results'] as $category) {
        $results['categories'][$category->id] = $category;
    }

    $results['pageTitle'] = "Subcategories";

    if (isset($_GET['error']) && $_GET['error'] == "subcategoryContainsArticles") {
        $results['errorMessage'] = "Подкатегория содержит статьи. Сначала перенесите или удалите их.";
    }

    if (isset($_GET['status']) && $_GET['status'] == "changesSaved") {
        $results['statusMessage'] = "Изменения сохранены.";
    }

    if (isset($_GET['status']) && $_GET['status'] == "subcategoryDeleted") {
        $results['statusMessage'] = "Подкатегория удалена.";
    }

    require(CmsConfig::$template_path . "/admin/listSubcategories.php");
}


function newSubcategory()
{
    $results = array();
    $results['pageTitle'] = "New Subcategory";
    $results['formAction'] = "newSubcategory";

    if (isset($_POST['saveChanges'])) {
        $subcategory = new Subcategory();
        $subcategory->storeFormValues($_POST);
        $subcategory->insert();

        header("Location: admin.php?action=listSubcategories&status=changesSaved");
    } elseif (isset($_POST['cancel'])) {
        header("Location: admin.php?action=listSubcategories");
    } else {
        $results['subcategory'] = new Subcategory();

        $data = Category::getList();
        $results['categories'] = $data['results'];

        require(CmsConfig::$template_path . "/admin/editSubcategory.php");
    }
}


function editSubcategory()
{
    $results = array();
    $results['pageTitle'] = "Edit Subcategory";
    $results['formAction'] = "editSubcategory";

    if (isset($_POST['saveChanges'])) {
        if (!$subcategory = Subcategory::getById((int)$_POST['subcategoryId'])) {
            header("Location: admin.php?action=listSubcategories");
            return;
        }

        $subcategory->storeFormValues($_POST);
        $subcategory->update();

        header("Location: admin.php?action=listSubcategories&status=changesSaved");
    } elseif (isset($_POST['cancel'])) {
        header("Location: admin.php?action=listSubcategories");
    } else {
        $results['subcategory'] = Subcategory::getById((int)$_GET['subcategoryId']);

        $data = Category::getList();
        $results['categories'] = $data['results'];

        require(CmsConfig::$template_path . "/admin/editSubcategory.php");
    }
}


function deleteSubcategory() {
    $results = array();

    $subcategory = Subcategory::getById((int)$_GET['id']);

    if (!$subcategory) {
        header("Location: admin.php?action=listSubcategories&error=missingSubcategory");
        return;
    }

    // Находим подкатегорию по умолчанию для той же категории.
    $defaultSubcategory = null;
    $subcategories = Subcategory::getList();

    foreach ($subcategories['results'] as $item) {
        if (
            $item->categoryId == $subcategory->categoryId &&
            $item->id != $subcategory->id
        ) {
            $defaultSubcategory = $item;
            break;
        }
    }

    // Если другой подкатегории в этой категории нет,
    // удаление невозможно без нарушения связи.
    if (!$defaultSubcategory) {
        header("Location: admin.php?action=listSubcategories&error=noDefaultSubcategory");
        return;
    }

    // Переносим статьи на подкатегорию по умолчанию.
    $conn = new PDO(
            CmsConfig::$db_dsn,
            CmsConfig::$db_username,
            CmsConfig::$db_password);
    $sql = "UPDATE articles
            SET subcategoryId = :defaultSubcategoryId
            WHERE subcategoryId = :subcategoryId";

    $st = $conn->prepare($sql);
    $st->bindValue(":defaultSubcategoryId", $defaultSubcategory->id, PDO::PARAM_INT);
    $st->bindValue(":subcategoryId", $subcategory->id, PDO::PARAM_INT);
    $st->execute();

    // Теперь внешний ключ больше не мешает удалению.
    $subcategory->delete();

    header("Location: admin.php?action=listSubcategories&status=subcategoryDeleted");
}
