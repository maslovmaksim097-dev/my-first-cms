<?php

function debug($param)
{
    echo "<br><pre>";
    var_dump($param);
    echo "<pre><br>";
}

/** 
* Функция для провеки паролей
*/
function testMatches($param)
{
    $conn = new PDO(CmsConfig::$db_dsn, CmsConfig::$db_username, CmsConfig::$db_password);
// по указанному логину выбираем из базы пароль и актив
    $sql = "SELECT password, active FROM users WHERE login = :login";
    $st = $conn->prepare($sql);
    $st->bindValue(":login", $param['username'], PDO::PARAM_STR);
    $st->execute();

    $row = $st->fetch();
    $conn = null;
// сравниваем пароль из базы с введенным паролем
// если пароль совпадает, то возвращаем значение активности
    if ($param['password'] === $row['password']){
        if ($row['active'] == 1) {
            return 'active';
        } else {
            return 'noActive';
        }
        
    }
// если пароль не совпадает возвращаем false
    return false;
}