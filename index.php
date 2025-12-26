<?php
require_once 'config.php';
checkAuth();

$conn = getConnection();
$tables = getTables();
$current_table = getParam('table', 'patients');
$action = getParam('action');

// Обработка действий
if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array($action, ['add', 'edit', 'delete'])) {
    // В демо-режиме просто показываем сообщение
    if (isDemoMode()) {
        $messages = [
            'add' => '✅ Запись успешно добавлена! (демо)',
            'edit' => '✅ Запись успешно обновлена! (демо)',
            'delete' => '🗑️ Запись успешно удалена! (демо)'
        ];
        redirect("index.php?table=$current_table", $messages[$action] ?? '✅ Операция выполнена! (демо)');
    }
}

// Получение данных для таблицы
$page = max(1, intval(getParam('page', 1)));
$limit = 10;
$offset = ($page - 1) * $limit;

// Получаем данные в зависимости от режима
if (isDemoMode()) {
    // Демо-данные
    $result = new class($current_table) {
        private $table;
        private $data = [];
        private $index = 0;
        
        public function __construct($table) {
            $this->table = $table;
            $this->generateDemoData();
        }
        
        private function generateDemoData() {
            for ($i = 1; $i <= 10; $i++) {
                switch($this->table) {
                    case 'patients':
                        $this->data[] = [
                            'id' => $i,
                            'full_name' => "Пациент $i",
                            'birth_date' => date('Y-m-d', strtotime("-".(30+$i)." years")),
                            'gender' => $i % 2 == 0 ? 'male' : 'female',
                            'phone' => '+7 (999) 123-45-' . sprintf('%02d', $i),
                            'address' => "г. Областной, ул. Примерная, д. $i",
                            'policy_number' => '123456789' . $i,
                            'passport' => '1234' . sprintf('%06d', $i),
                            'registration_date' => date('Y-m-d H:i:s', strtotime("-$i days"))
                        ];
                        break;
                    case 'doctors':
                        $this->data[] = [
                            'id' => $i,
                            'full_name' => "Доктор $i",
                            'specialty' => ['терапевт', 'хирург', 'кардиолог', 'невролог'][$i % 4],
                            'cabinet' => "Каб. " . (100 + $i),
                            'phone' => '+7 (999) 987-65-' . sprintf('%02d', $i),
                            'work_experience' => 5 + $i,
                            'qualification' => ['первая', 'вторая', 'высшая'][$i % 3],
                            'schedule' => 'Пн-Пт, 8:00-16:00',
                            'status' => $i % 5 == 0 ? 'vacation' : 'active'
                        ];
                        break;
                    case 'departments':
                        $this->data[] = [
                            'id' => $i,
                            'name' => "Отделение $i",
                            'floor' => $i <= 3 ? 1 : ($i <= 6 ? 2 : 3),
                            'head_doctor_id' => $i,
                            'beds_count' => 20 + ($i * 3),
                            'phone' => '+7 (999) 555-' . sprintf('%04d', $i),
                            'description' => "Специализированное отделение №$i"
                        ];
                        break;
                    case 'hospitalizations':
                        $this->data[] = [
                            'id' => $i,
                            'patient_id' => $i,
                            'doctor_id' => ($i % 3) + 1,
                            'department_id' => ($i % 2) + 1,
                            'diagnosis' => "Диагноз $i",
                            'admission_date' => date('Y-m-d H:i:s', strtotime("-$i days")),
                            'discharge_date' => $i % 3 == 0 ? date('Y-m-d H:i:s') : null,
                            'bed_number' => $i,
                            'status' => $i % 3 == 0 ? 'discharged' : 'hospitalized',
                            'notes' => "Примечания к госпитализации $i"
                        ];
                        break;
                }
            }
        }
        
        public function fetch_assoc() {
            if ($this->index < count($this->data)) {
                return $this->data[$this->index++];
            }
            return false;
        }
        
        public $num_rows = 10;
    };
    
    $total = 50;
} else {
    // Реальные данные из БД
    $result = $conn->query("SELECT * FROM $current_table ORDER BY id DESC LIMIT $limit OFFSET $offset");
    
    // Получаем общее количество
    $total_result = $conn->query("SELECT COUNT(*) as total FROM $current_table");
    if ($total_result) {
        $total_row = $total_result->fetch_assoc();
        $total = $total_row['total'] ?? 0;
    } else {
        $total = 0;
    }
}

$total_pages = ceil($total / $limit);

// Получаем статистику
$stats_data = getStatistics();
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Панель управления - Областная клиническая больница</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="style.css">
    <style>
        .hospital-header {
            background: linear-gradient(135deg, #2c3e50 0%, #3498db 100%);
            color: white;
            padding: 20px 0;
            margin-bottom: 20px;
        }
        .demo-mode-badge, .real-mode-badge {
            position: fixed;
            top: 10px;
            right: 10px;
            z-index: 1000;
            padding: 5px 10px;
            border-radius: 5px;
            font-size: 12px;
            font-weight: bold;
        }
        .demo-mode-badge {
            background: #e74c3c;
            color: white;
        }
        .real-mode-badge {
            background: #27ae60;
            color: white;
        }
        .table th {
            background-color: #3498db;
            color: white;
        }
        .btn-success {
            background: linear-gradient(135deg, #27ae60 0%, #2ecc71 100%);
            border: none;
        }
        .btn-primary {
            background: linear-gradient(135deg, #2980b9 0%, #3498db 100%);
            border: none;
        }
        .demo-data {
            background-color: #f8f9fa !important;
        }
        .emergency {
            color: #e74c3c;
            font-weight: bold;
        }
    </style>
</head>
<body>
    <!-- Режим работы -->
    <?php if (isDemoMode()): ?>
        <div class="demo-mode-badge">
            <i class="fas fa-exclamation-triangle me-1"></i> Демо-режим
        </div>
    <?php else: ?>
        <div class="real-mode-badge">
            <i class="fas fa-database me-1"></i> Режим БД
        </div>
    <?php endif; ?>

    <!-- Заголовок больницы -->
    <div class="hospital-header">
        <div class="container">
            <h1><i class="fas fa-hospital me-2"></i>Областная клиническая больница</h1>
            <p class="mb-0">Панель управления медицинскими данными</p>
        </div>
    </div>

    <div class="container-fluid mt-3">
        <div class="row">
            <!-- Боковое меню -->
            <div class="col-md-3">
                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0"><i class="fas fa-bars me-2"></i>Навигация</h5>
                    </div>
                    <div class="list-group list-group-flush">
                        <?php foreach ($tables as $key => $table): ?>
                            <a href="index.php?table=<?php echo $key; ?>" 
                               class="list-group-item list-group-item-action d-flex align-items-center <?php echo ($key === $current_table) ? 'active' : ''; ?>">
                                <i class="fas fa-<?php 
                                    echo match($key) {
                                        'patients' => 'user-injured',
                                        'doctors' => 'user-md',
                                        'departments' => 'procedures',
                                        'hospitalizations' => 'bed',
                                        default => 'table'
                                    };
                                ?> me-3"></i>
                                <div>
                                    <div class="fw-bold"><?php echo $table['name']; ?></div>
                                    <small class="text-muted"><?php echo count($table['fields']); ?> полей</small>
                                </div>
                            </a>
                        <?php endforeach; ?>
                    </div>
                    
                    <div class="card-header bg-info text-white mt-3">
                        <h6 class="mb-0"><i class="fas fa-chart-bar me-2"></i>Статистика больницы</h6>
                    </div>
                    <div class="card-body">
                        <?php foreach ($stats_data as $name => $count): ?>
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span><?php echo $name; ?></span>
                                <span class="badge bg-primary rounded-pill"><?php echo $count; ?></span>
                            </div>
                        <?php endforeach; ?>
                        
                        <!-- Экстренная информация -->
                        <?php if ($stats_data['Госпитализировано'] > 10): ?>
                            <div class="alert alert-warning mt-3 p-2">
                                <small><i class="fas fa-exclamation-triangle me-1"></i> Высокая загрузка стационара</small>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Быстрые действия -->
                <div class="card mt-3">
                    <div class="card-header bg-warning">
                        <h6 class="mb-0"><i class="fas fa-bolt me-2"></i>Быстрые действия</h6>
                    </div>
                    <div class="card-body">
                        <a href="index.php?table=patients&action=add" class="btn btn-sm btn-success w-100 mb-2">
                            <i class="fas fa-user-plus me-1"></i>Новый пациент
                        </a>
                        <a href="index.php?table=hospitalizations&action=add" class="btn btn-sm btn-primary w-100 mb-2">
                            <i class="fas fa-procedures me-1"></i>Новая госпитализация
                        </a>
                        <a href="#" class="btn btn-sm btn-danger w-100" data-bs-toggle="modal" data-bs-target="#emergencyModal">
                            <i class="fas fa-ambulance me-1"></i>Экстренный вызов
                        </a>
                    </div>
                </div>
            </div>

            <!-- Основной контент -->
            <div class="col-md-9">
                <!-- Сообщения -->
                <?php if (isset($_SESSION['message'])): ?>
                    <div class="alert alert-<?php echo $_SESSION['message_type']; ?> alert-dismissible fade show shadow">
                        <i class="fas <?php echo $_SESSION['message_type'] == 'success' ? 'fa-check-circle' : 'fa-exclamation-circle'; ?> me-2"></i>
                        <?php echo $_SESSION['message']; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                    <?php unset($_SESSION['message'], $_SESSION['message_type']); ?>
                <?php endif; ?>

                <!-- Информация о режиме -->
                <?php if (isDemoMode()): ?>
                    <div class="alert alert-warning">
                        <i class="fas fa-info-circle me-2"></i>
                        <strong>Демо-режим:</strong> Система работает без подключения к базе данных. Все операции выполняются в демонстрационных целях.
                    </div>
                <?php endif; ?>

                <!-- Заголовок и кнопка добавления -->
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <h2 class="mb-0">
                            <i class="fas fa-<?php 
                                echo match($current_table) {
                                    'patients' => 'user-injured',
                                    'doctors' => 'user-md',
                                    'departments' => 'procedures',
                                    'hospitalizations' => 'bed',
                                    default => 'table'
                                };
                            ?> me-2"></i>
                            <?php echo $tables[$current_table]['name']; ?>
                            <?php if (isDemoMode()): ?>
                                <small class="text-muted">(демо-данные)</small>
                            <?php endif; ?>
                        </h2>
                        <small class="text-muted">Всего записей: <?php echo $total; ?></small>
                    </div>
                    <div>
                        <a href="index.php?table=<?php echo $current_table; ?>&action=add" 
                           class="btn btn-success">
                            <i class="fas fa-plus me-1"></i> 
                            <?php echo isDemoMode() ? 'Добавить (демо)' : 'Добавить запись'; ?>
                        </a>
                    </div>
                </div>

                <!-- Форма добавления/редактирования -->
                <?php if (in_array($action, ['add', 'edit'])): 
                    $id = getParam('id', 0);
                    $row = [];
                    
                    if ($action === 'edit' && $id > 0) {
                        if (isDemoMode()) {
                            // Демо-данные для редактирования
                            $row = [
                                'id' => $id,
                                'full_name' => "Пациент $id (редактирование)",
                                'birth_date' => date('Y-m-d', strtotime('-30 years')),
                                'gender' => 'male',
                                'phone' => '+7 (999) 111-22-33',
                                'address' => 'г. Областной',
                                'policy_number' => '123456789',
                                'passport' => '1234567890',
                                'specialty' => 'терапевт',
                                'cabinet' => 'Каб. 101',
                                'work_experience' => 10,
                                'qualification' => 'высшая',
                                'schedule' => 'Пн-Пт 8:00-16:00',
                                'name' => "Отделение $id",
                                'floor' => 1,
                                'head_doctor_id' => 1,
                                'beds_count' => 20,
                                'diagnosis' => "ОРВИ",
                                'admission_date' => date('Y-m-d H:i:s'),
                                'bed_number' => $id,
                                'notes' => 'Примечания'
                            ];
                        } else {
                            // Реальные данные
                            try {
                                $stmt = $conn->prepare("SELECT * FROM $current_table WHERE id = ?");
                                if ($stmt) {
                                    $stmt->bind_param("i", $id);
                                    $stmt->execute();
                                    $result = $stmt->get_result();
                                    $row = $result->fetch_assoc() ?? [];
                                }
                            } catch (Exception $e) {
                                $row = [];
                            }
                        }
                    }
                    ?>
                    
                    <div class="card shadow">
                        <div class="card-header bg-primary text-white">
                            <h5 class="mb-0">
                                <i class="fas fa-<?php echo $action === 'add' ? 'plus' : 'edit'; ?> me-2"></i>
                                <?php echo $action === 'add' ? 'Добавление записи' : 'Редактирование записи #' . $id; ?>
                                <?php if (isDemoMode()): ?>
                                    <span class="badge bg-warning float-end">демо</span>
                                <?php endif; ?>
                            </h5>
                        </div>
                        <div class="card-body">
                            <form method="POST" action="index.php?table=<?php echo $current_table; ?>&action=<?php echo $action; ?><?php echo $id ? "&id=$id" : ''; ?>">
                                <input type="hidden" name="table" value="<?php echo $current_table; ?>">
                                
                                <div class="row">
                                    <?php foreach ($tables[$current_table]['fields'] as $field => $config): 
                                        if ($field === 'id') continue;
                                        
                                        $value = $row[$field] ?? '';
                                        $required = isset($config['required']) ? 'required' : '';
                                        $field_id = "field_" . $field;
                                    ?>
                                        <div class="col-md-6 mb-3">
                                            <label for="<?php echo $field_id; ?>" class="form-label">
                                                <?php echo $config['label']; ?>
                                                <?php if (isset($config['required'])): ?>
                                                    <span class="text-danger">*</span>
                                                <?php endif; ?>
                                            </label>
                                            
                                            <?php if ($config['type'] === 'text' || $config['type'] === 'email' || $config['type'] === 'tel'): ?>
                                                <input type="<?php echo $config['type']; ?>" 
                                                       id="<?php echo $field_id; ?>"
                                                       name="<?php echo $field; ?>" 
                                                       class="form-control" 
                                                       value="<?php echo htmlspecialchars($value); ?>"
                                                       <?php echo $required; ?>>
                                                       
                                            <?php elseif ($config['type'] === 'number'): ?>
                                                <input type="number" 
                                                       id="<?php echo $field_id; ?>"
                                                       name="<?php echo $field; ?>" 
                                                       class="form-control" 
                                                       value="<?php echo htmlspecialchars($value); ?>"
                                                       <?php echo $required; ?>>
                                                       
                                            <?php elseif ($config['type'] === 'textarea'): ?>
                                                <textarea id="<?php echo $field_id; ?>"
                                                          name="<?php echo $field; ?>" 
                                                          class="form-control" 
                                                          rows="3" 
                                                          <?php echo $required; ?>><?php echo htmlspecialchars($value); ?></textarea>
                                                          
                                            <?php elseif ($config['type'] === 'select'): ?>
                                                <select id="<?php echo $field_id; ?>"
                                                        name="<?php echo $field; ?>" 
                                                        class="form-select" 
                                                        <?php echo $required; ?>>
                                                    <option value="">-- Выберите --</option>
                                                    <?php if (isset($config['foreign'])): 
                                                        $foreign_data = getForeignData($config['foreign']);
                                                        foreach ($foreign_data as $fk => $fv): ?>
                                                            <option value="<?php echo $fk; ?>" <?php echo ($fk == $value) ? 'selected' : ''; ?>>
                                                                <?php echo htmlspecialchars($fv); ?>
                                                            </option>
                                                        <?php endforeach; ?>
                                                    <?php elseif (isset($config['options'])): 
                                                        foreach ($config['options'] as $opt_val => $opt_label): ?>
                                                            <option value="<?php echo $opt_val; ?>" <?php echo ($opt_val == $value) ? 'selected' : ''; ?>>
                                                                <?php echo $opt_label; ?>
                                                            </option>
                                                        <?php endforeach; ?>
                                                    <?php endif; ?>
                                                </select>
                                                
                                            <?php elseif ($config['type'] === 'date' || $config['type'] === 'datetime'): ?>
                                                <input type="<?php echo $config['type'] === 'datetime' ? 'datetime-local' : 'date'; ?>" 
                                                       id="<?php echo $field_id; ?>"
                                                       name="<?php echo $field; ?>" 
                                                       class="form-control" 
                                                       value="<?php echo $value ?: ($config['type'] === 'datetime' ? date('Y-m-d\TH:i') : date('Y-m-d')); ?>"
                                                       <?php echo $required; ?>>
                                            <?php endif; ?>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                                
                                <div class="d-flex justify-content-between mt-4 pt-3 border-top">
                                    <a href="index.php?table=<?php echo $current_table; ?>" class="btn btn-secondary">
                                        <i class="fas fa-times me-1"></i>Отмена
                                    </a>
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-save me-1"></i>
                                        <?php echo $action === 'add' ? 'Добавить' : 'Сохранить изменения'; ?>
                                        <?php if (isDemoMode()): ?>
                                            <span class="badge bg-warning">демо</span>
                                        <?php endif; ?>
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                    
                <!-- Таблица с данными -->
                <?php else: ?>
                    <div class="card shadow">
                        <div class="card-body">
                            <?php if ($result && $result->num_rows > 0): ?>
                                <div class="table-responsive">
                                    <table class="table table-striped table-hover">
                                        <thead>
                                            <tr>
                                                <?php foreach ($tables[$current_table]['fields'] as $field => $config): ?>
                                                    <th><?php echo $config['label']; ?></th>
                                                <?php endforeach; ?>
                                                <th class="text-center">Действия</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php while ($row = $result->fetch_assoc()): ?>
                                                <tr class="<?php echo isDemoMode() ? 'demo-data' : ''; ?>">
                                                    <?php foreach ($tables[$current_table]['fields'] as $field => $config): ?>
                                                        <td>
                                                            <?php 
                                                            $value = $row[$field] ?? '';
                                                            
                                                            // Форматирование значений
                                                            if ($config['type'] === 'select' && isset($config['options']) && isset($config['options'][$value])) {
                                                                $value = $config['options'][$value];
                                                            } elseif ($config['type'] === 'select' && isset($config['foreign'])) {
                                                                $foreign_table = $config['foreign'];
                                                                $foreign_id = $value;
                                                                if ($foreign_id) {
                                                                    try {
                                                                        if (isDemoMode()) {
                                                                            $value = "ID: $foreign_id";
                                                                        } else {
                                                                            $name_field = match($foreign_table) {
                                                                                'patients' => 'full_name',
                                                                                'doctors' => 'full_name',
                                                                                'departments' => 'name',
                                                                                default => 'name'
                                                                            };
                                                                            $stmt = $conn->prepare("SELECT $name_field FROM $foreign_table WHERE id = ?");
                                                                            if ($stmt) {
                                                                                $stmt->bind_param("i", $foreign_id);
                                                                                $stmt->execute();
                                                                                $foreign_result = $stmt->get_result();
                                                                                if ($foreign_row = $foreign_result->fetch_assoc()) {
                                                                                    $value = $foreign_row[$name_field];
                                                                                }
                                                                            }
                                                                        }
                                                                    } catch (Exception $e) {
                                                                        $value = "ID: $foreign_id";
                                                                    }
                                                                }
                                                            } elseif ($field === 'status' && $value === 'hospitalized') {
                                                                echo '<span class="badge bg-danger">Госпитализирован</span>';
                                                                continue;
                                                            } elseif ($field === 'gender') {
                                                                $value = $value === 'male' ? 'Мужской' : 'Женский';
                                                            }
                                                            
                                                            echo htmlspecialchars(substr(strval($value), 0, 50));
                                                            if (strlen(strval($value)) > 50) echo '...';
                                                            ?>
                                                        </td>
                                                    <?php endforeach; ?>
                                                    <td class="text-center">
                                                        <div class="btn-group">
                                                            <a href="index.php?table=<?php echo $current_table; ?>&action=edit&id=<?php echo $row['id']; ?>" 
                                                               class="btn btn-sm btn-warning" 
                                                               title="Редактировать<?php echo isDemoMode() ? ' (демо)' : ''; ?>">
                                                                <i class="fas fa-edit"></i>
                                                            </a>
                                                            <a href="index.php?table=<?php echo $current_table; ?>&action=delete&id=<?php echo $row['id']; ?>" 
                                                               class="btn btn-sm btn-danger" 
                                                               onclick="return confirm('Вы уверены, что хотите удалить эту запись?<?php echo isDemoMode() ? '\n(в демо-режиме операция только имитируется)' : ''; ?>')"
                                                               title="Удалить<?php echo isDemoMode() ? ' (демо)' : ''; ?>">
                                                                <i class="fas fa-trash"></i>
                                                            </a>
                                                        </div>
                                                    </td>
                                                </tr>
                                            <?php endwhile; ?>
                                        </tbody>
                                    </table>
                                </div>
                                
                                <!-- Пагинация -->
                                <?php if ($total_pages > 1): ?>
                                    <nav aria-label="Навигация по страницам" class="mt-4">
                                        <ul class="pagination justify-content-center">
                                            <li class="page-item <?php echo ($page <= 1) ? 'disabled' : ''; ?>">
                                                <a class="page-link" 
                                                   href="index.php?table=<?php echo $current_table; ?>&page=<?php echo $page-1; ?>">
                                                    <i class="fas fa-chevron-left"></i>
                                                </a>
                                            </li>
                                            
                                            <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                                                <li class="page-item <?php echo ($i == $page) ? 'active' : ''; ?>">
                                                    <a class="page-link" 
                                                       href="index.php?table=<?php echo $current_table; ?>&page=<?php echo $i; ?>">
                                                        <?php echo $i; ?>
                                                    </a>
                                                </li>
                                            <?php endfor; ?>
                                            
                                            <li class="page-item <?php echo ($page >= $total_pages) ? 'disabled' : ''; ?>">
                                                <a class="page-link" 
                                                   href="index.php?table=<?php echo $current_table; ?>&page=<?php echo $page+1; ?>">
                                                    <i class="fas fa-chevron-right"></i>
                                                </a>
                                            </li>
                                        </ul>
                                    </nav>
                                <?php endif; ?>
                                
                            <?php else: ?>
                                <div class="text-center py-5">
                                    <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                                    <h5 class="text-muted">Данные не найдены</h5>
                                    <p class="text-muted"><?php echo isDemoMode() ? 'В демо-режиме показаны тестовые данные' : 'В этой таблице пока нет записей'; ?></p>
                                    <a href="index.php?table=<?php echo $current_table; ?>&action=add" 
                                       class="btn btn-primary">
                                        <i class="fas fa-plus me-1"></i>Добавить первую запись
                                    </a>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Модальное окно экстренного вызова -->
    <div class="modal fade" id="emergencyModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title"><i class="fas fa-ambulance me-2"></i>Экстренный вызов</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        <strong>Внимание!</strong> Только для реальных экстренных ситуаций.
                    </div>
                    <form id="emergencyForm">
                        <div class="mb-3">
                            <label class="form-label">Тип вызова</label>
                            <select class="form-select" required>
                                <option value="">-- Выберите --</option>
                                <option value="cardiac">Остановка сердца</option>
                                <option value="trauma">Тяжелая травма</option>
                                <option value="stroke">Инсульт</option>
                                <option value="bleeding">Сильное кровотечение</option>
                                <option value="other">Другое</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Местонахождение</label>
                            <input type="text" class="form-control" placeholder="Например: Главный корпус, 3 этаж" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Дополнительная информация</label>
                            <textarea class="form-control" rows="3" placeholder="Опишите ситуацию..."></textarea>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Отмена</button>
                    <button type="button" class="btn btn-danger" onclick="sendEmergency()">
                        <i class="fas fa-phone me-1"></i>Вызвать реанимацию
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Футер -->
    <footer class="bg-dark text-white py-4 mt-5">
        <div class="container">
            <div class="row">
                <div class="col-md-6">
                    <h5><i class="fas fa-hospital me-2"></i>Областная клиническая больница</h5>
                    <p class="text-muted">
                        Система управления медицинскими данными
                        <?php if (isDemoMode()): ?>
                            <span class="badge bg-warning ms-2">демо-режим</span>
                        <?php endif; ?>
                    </p>
                </div>
                <div class="col-md-6 text-end">
                    <small class="text-muted">
                        &copy; <?php echo date('Y'); ?> Областная клиническая больница<br>
                        Телефон регистратуры: +7 (XXX) XXX-XX-XX<br>
                        Версия 1.0.0
                        <?php echo isDemoMode() ? ' (без БД)' : ' (с БД)'; ?>
                    </small>
                </div>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Автоматическое скрытие alert через 5 секунд
        setTimeout(() => {
            document.querySelectorAll('.alert').forEach(alert => {
                const bsAlert = new bootstrap.Alert(alert);
                bsAlert.close();
            });
        }, 5000);
        
        function sendEmergency() {
            alert('Экстренный вызов отправлен! Реанимационная бригада выехала.');
            bootstrap.Modal.getInstance(document.getElementById('emergencyModal')).hide();
        }
    </script>
</body>
</html>
<?php 
// Закрываем соединение
if (method_exists($conn, 'close')) {
    @$conn->close();
}
?>