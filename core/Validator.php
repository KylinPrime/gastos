<?php
/**
 * Classe de Validação de Dados
 * Kylin Prime - Sistema de Controle de Gastos
 */

class Validator {
    private $errors = [];
    private $data = [];

    public function __construct($data) {
        $this->data = $data;
    }

    /**
     * Valida campo obrigatório
     */
    public function required($field, $message = null) {
        if (!isset($this->data[$field]) || trim($this->data[$field]) === '') {
            $this->errors[$field][] = $message ?? "O campo $field é obrigatório";
        }
        return $this;
    }

    /**
     * Valida email
     */
    public function email($field, $message = null) {
        if (isset($this->data[$field]) && !filter_var($this->data[$field], FILTER_VALIDATE_EMAIL)) {
            $this->errors[$field][] = $message ?? "Email inválido";
        }
        return $this;
    }

    /**
     * Valida tamanho mínimo
     */
    public function min($field, $length, $message = null) {
        if (isset($this->data[$field]) && strlen($this->data[$field]) < $length) {
            $this->errors[$field][] = $message ?? "Mínimo de $length caracteres";
        }
        return $this;
    }

    /**
     * Valida tamanho máximo
     */
    public function max($field, $length, $message = null) {
        if (isset($this->data[$field]) && strlen($this->data[$field]) > $length) {
            $this->errors[$field][] = $message ?? "Máximo de $length caracteres";
        }
        return $this;
    }

    /**
     * Valida número
     */
    public function numeric($field, $message = null) {
        if (isset($this->data[$field]) && !is_numeric($this->data[$field])) {
            $this->errors[$field][] = $message ?? "Deve ser um número";
        }
        return $this;
    }

    /**
     * Valida número positivo
     */
    public function positive($field, $message = null) {
        if (isset($this->data[$field]) && $this->data[$field] <= 0) {
            $this->errors[$field][] = $message ?? "Deve ser um número positivo";
        }
        return $this;
    }

    /**
     * Valida data
     */
    public function date($field, $format = 'Y-m-d', $message = null) {
        if (isset($this->data[$field])) {
            $d = DateTime::createFromFormat($format, $this->data[$field]);
            if (!$d || $d->format($format) !== $this->data[$field]) {
                $this->errors[$field][] = $message ?? "Data inválida";
            }
        }
        return $this;
    }

    /**
     * Valida que valor está em array
     */
    public function in($field, $values, $message = null) {
        if (isset($this->data[$field]) && !in_array($this->data[$field], $values)) {
            $this->errors[$field][] = $message ?? "Valor inválido";
        }
        return $this;
    }

    /**
     * Valida unicidade no banco
     */
    public function unique($field, $table, $column = null, $except = null, $message = null) {
        $column = $column ?? $field;
        if (isset($this->data[$field])) {
            $db = Database::getInstance();
            $sql = "SELECT COUNT(*) FROM $table WHERE $column = ?";
            $params = [$this->data[$field]];

            if ($except) {
                $sql .= " AND id != ?";
                $params[] = $except;
            }

            $stmt = $db->query($sql, $params);
            if ($stmt->fetchColumn() > 0) {
                $this->errors[$field][] = $message ?? "Este $field já está em uso";
            }
        }
        return $this;
    }

    /**
     * Valida arquivo
     */
    public function file($field, $maxSize = null, $extensions = [], $message = null) {
        if (isset($_FILES[$field]) && $_FILES[$field]['error'] !== UPLOAD_ERR_NO_FILE) {
            $file = $_FILES[$field];

            // Verifica erro de upload
            if ($file['error'] !== UPLOAD_ERR_OK) {
                $this->errors[$field][] = "Erro ao fazer upload do arquivo";
                return $this;
            }

            // Verifica tamanho
            if ($maxSize && $file['size'] > $maxSize) {
                $sizeMB = round($maxSize / 1048576, 2);
                $this->errors[$field][] = $message ?? "Arquivo deve ter no máximo {$sizeMB}MB";
            }

            // Verifica extensão
            if (!empty($extensions)) {
                $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
                if (!in_array($ext, $extensions)) {
                    $extsStr = implode(', ', $extensions);
                    $this->errors[$field][] = "Extensões permitidas: $extsStr";
                }
            }
        }
        return $this;
    }

    /**
     * Valida senha forte
     */
    public function strongPassword($field, $message = null) {
        if (isset($this->data[$field])) {
            $password = $this->data[$field];
            $hasUpper = preg_match('/[A-Z]/', $password);
            $hasLower = preg_match('/[a-z]/', $password);
            $hasNumber = preg_match('/[0-9]/', $password);
            $hasSpecial = preg_match('/[^A-Za-z0-9]/', $password);

            if (!($hasUpper && $hasLower && $hasNumber && $hasSpecial)) {
                $this->errors[$field][] = $message ?? 
                    "Senha deve conter maiúsculas, minúsculas, números e caracteres especiais";
            }
        }
        return $this;
    }

    /**
     * Valida confirmação de senha
     */
    public function confirmed($field, $message = null) {
        $confirmField = $field . '_confirmation';
        if (isset($this->data[$field]) && isset($this->data[$confirmField])) {
            if ($this->data[$field] !== $this->data[$confirmField]) {
                $this->errors[$field][] = $message ?? "As senhas não conferem";
            }
        }
        return $this;
    }

    /**
     * Validação customizada
     */
    public function custom($field, callable $callback, $message) {
        if (isset($this->data[$field])) {
            if (!$callback($this->data[$field])) {
                $this->errors[$field][] = $message;
            }
        }
        return $this;
    }

    /**
     * Verifica se há erros
     */
    public function fails() {
        return !empty($this->errors);
    }

    /**
     * Verifica se passou
     */
    public function passes() {
        return empty($this->errors);
    }

    /**
     * Retorna erros
     */
    public function errors() {
        return $this->errors;
    }

    /**
     * Retorna primeiro erro de um campo
     */
    public function firstError($field) {
        return $this->errors[$field][0] ?? null;
    }

    /**
     * Sanitiza dados
     */
    public static function sanitize($data) {
        if (is_array($data)) {
            return array_map([self::class, 'sanitize'], $data);
        }
        return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
    }

    /**
     * Limpa HTML
     */
    public static function cleanHTML($data) {
        return strip_tags($data);
    }
}