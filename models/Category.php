<?php
/**
 * Model de Categorias
 * Kylin Prime - Sistema de Controle de Gastos
 */

require_once __DIR__ . '/BaseModel.php';

class Category extends BaseModel {
    protected static $table = 'categories';
    protected static $fillable = [
        'name', 'description', 'icon', 'color', 'is_active'
    ];

    /**
     * Busca categorias ativas
     */
    public static function getActive() {
        return self::where('is_active', 1);
    }

    /**
     * Cria categoria
     */
    public static function createCategory($data) {
        $data['is_active'] = $data['is_active'] ?? true;
        $data['created_at'] = date('Y-m-d H:i:s');
        return self::create($data);
    }

    /**
     * Cria múltiplas categorias (bulk)
     */
    public static function createBulk($categories) {
        self::init();
        
        $success = 0;
        $errors = [];

        self::$db->beginTransaction();

        try {
            foreach ($categories as $category) {
                if (empty($category['name'])) {
                    $errors[] = "Nome da categoria não pode estar vazio";
                    continue;
                }

                // Verifica duplicidade
                if (self::exists('name', $category['name'])) {
                    $errors[] = "Categoria '{$category['name']}' já existe";
                    continue;
                }

                self::createCategory($category);
                $success++;
            }

            self::$db->commit();
        } catch (Exception $e) {
            self::$db->rollback();
            throw $e;
        }

        return [
            'success' => $success,
            'errors' => $errors
        ];
    }

    /**
     * Ativa/Desativa categoria
     */
    public static function toggleActive($categoryId) {
        self::init();
        $sql = "UPDATE categories SET is_active = NOT is_active, updated_at = NOW() WHERE id = ?";
        self::$db->query($sql, [$categoryId]);
        return true;
    }

    /**
     * Verifica se categoria está em uso
     */
    public static function isInUse($categoryId) {
        self::init();
        $sql = "SELECT COUNT(*) FROM expenses WHERE category_id = ?";
        $stmt = self::$db->query($sql, [$categoryId]);
        return $stmt->fetchColumn() > 0;
    }

    /**
     * Estatísticas da categoria
     */
    public static function getStats($categoryId) {
        self::init();
        
        $sql = "SELECT 
                    COUNT(*) as total_expenses,
                    SUM(CASE WHEN status = 'approved' THEN amount_brl ELSE 0 END) as total_amount,
                    AVG(CASE WHEN status = 'approved' THEN amount_brl ELSE NULL END) as avg_amount
                FROM expenses
                WHERE category_id = ?";

        return self::$db->fetchOne($sql, [$categoryId]);
    }

    /**
     * Lista com estatísticas
     */
    public static function listWithStats() {
        self::init();
        
        $sql = "SELECT c.*,
                       COUNT(e.id) as expense_count,
                       SUM(CASE WHEN e.status = 'approved' THEN e.amount_brl ELSE 0 END) as total_amount
                FROM categories c
                LEFT JOIN expenses e ON c.id = e.category_id
                GROUP BY c.id
                ORDER BY c.name ASC";

        return self::$db->fetchAll($sql);
    }
}