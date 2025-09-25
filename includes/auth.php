<?php
class Auth {

    public static function id() {
        $u = self::user();
        return $u && isset($u['id']) ? (int)$u['id'] : null;
    }

    public static function attempt($email, $password) {
        $pdo = DB::conn();
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email=? LIMIT 1");
        $stmt->execute([$email]);
        $u = $stmt->fetch();
        if (!$u) return false;

        global $CONFIG;
        $algo = $CONFIG['auth']['hash_algo'] ?? 'PASSWORD_DEFAULT';
        if ($algo === 'SHA1') {
            $ok = (sha1($password) === $u['password_hash']);
        } else {
            $ok = password_verify($password, $u['password_hash']);
        }
        if ($ok) {
            $_SESSION['uid'] = $u['id'];
            $_SESSION['uname'] = $u['name'];
            $_SESSION['uemail'] = $u['email'];
            return true;
        }
        return false;
    }
    public static function check() { return !empty($_SESSION['uid']); }
    public static function user() { return ['id'=>$_SESSION['uid']??null, 'name'=>$_SESSION['uname']??'Usuario', 'email'=>$_SESSION['uemail']??null]; }
    public static function logout(){
        $_SESSION = [];
        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params["path"], $params["domain"], $params["secure"], $params["httponly"]);
        }
        session_destroy();
    }
}
