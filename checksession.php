<?php
    session_start();
    function checkUser(){
        $_SESSION['URI'] ='';
        
        if($_SESSION['loggedin'] == 1){
            return TRUE;
        }
        else{
            $_SESSION['URI'] ='/'. $_SERVER['REQUEST_URI'];
            header(("Location: login.php"), true, 303);
            exit;
        }
    }

    function loginStatus(){
        $un = $_SESSION['username'];
        if($_SESSION['loggedin'] == 1){
            echo "<H6>Logged in as: $un</H6>";
        }
        else{
            echo "<H6>Logged out.</H6>";
        }
    }

    function login($id, $username){
        if($_SESSION['loggedin'] == 0 and !empty($_SESSION['URI'])){
            $uri = $_SESSION['URI'];
        }
        else {
            $_SESSION['URI'] = 'listbookings.php';
            $uri = $_SESSION['URI'];
        }        
        
        header(('Location: listbookings.php'), true, 303);
        $_SESSION['loggedin'] = 1;
        $_SESSION['userid'] = $id;
        $_SESSION['username'] = $username;
        $_SESSION['URI'] = '';
    }

    function logout(){
        $_SESSION['loggedin'] = 0;
        $_SESSION['userid'] = -1;
        $_SESSION['username'] = '';
        $_SESSION['URI'] = '';

        header(('Location: login.php'), true, 303);
    }

?>