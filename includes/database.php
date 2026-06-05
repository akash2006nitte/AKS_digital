<?php
/**
 * AKS Digital - Database Connection Class
 */

class Database {
    private static $instance = null;
    private $connection;
    private $host = DB_HOST;
    private $username = DB_USERNAME;
    private $password = DB_PASSWORD;
    private $database = DB_NAME;

    private function __construct() {
        try {
            $dsn = "mysql:host={$this->host};dbname={$this->database};charset=utf8mb4";
            $options = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ];
            $this->connection = new PDO($dsn, $this->username, $this->password, $options);
        } catch (PDOException $e) {
            error_log("Database Connection Error: " . $e->getMessage());
            die("Database connection failed. Please try again later.");
        }
    }

    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function getConnection() {
        return $this->connection;
    }

    // Prevent cloning and unserialization
    private function __clone() {}
    public function __wakeup() {
        throw new Exception("Cannot unserialize singleton");
    }
}

// Helper function to get database connection
function db() {
    return Database::getInstance()->getConnection();
}

// Helper function for prepared queries
function query($sql, $params = []) {
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt;
}

// Fetch single row
function fetchOne($sql, $params = []) {
    $stmt = query($sql, $params);
    return $stmt->fetch();
}

// Fetch all rows
function fetchAll($sql, $params = []) {
    $stmt = query($sql, $params);
    return $stmt->fetchAll();
}

// Insert and get last ID
function insert($sql, $params = []) {
    query($sql, $params);
    return db()->lastInsertId();
}

// Update rows
function update($sql, $params = []) {
    $stmt = query($sql, $params);
    return $stmt->rowCount();
}

// Delete rows
function delete($sql, $params = []) {
    $stmt = query($sql, $params);
    return $stmt->rowCount();
}

// Begin transaction
function beginTransaction() {
    return db()->beginTransaction();
}

// Commit transaction
function commit() {
    return db()->commit();
}

// Rollback transaction
function rollback() {
    return db()->rollBack();
}
