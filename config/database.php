<?php
class Database {
    private $conn = null;

    public function getConnection() {
        $host = getenv('MOVEEXPENSE_DB_HOST') ?: '127.0.0.1';
        $name = getenv('MOVEEXPENSE_DB_NAME') ?: 'gestion_frais_deplacement';
        $user = getenv('MOVEEXPENSE_DB_USER') ?: 'moveexpense';
        $password = getenv('MOVEEXPENSE_DB_PASSWORD');
        if ($password === false || $password === '') {
            die('Configure MOVEEXPENSE_DB_PASSWORD.');
        }
        try {
            $this->conn = new PDO(
                'mysql:host=' . $host . ';dbname=' . $name . ';charset=utf8mb4',
                $user, $password,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false
                ]
            );
        } catch (PDOException $e) {
            error_log('MoveExpense database connection failed.');
            die('Erreur de connexion à la base de données.');
        }
        return $this->conn;
    }
}
