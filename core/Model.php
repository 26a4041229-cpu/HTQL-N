<?php
/**
 * Model - Base class for all models
 */
abstract class Model {
    protected Database $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }
}
