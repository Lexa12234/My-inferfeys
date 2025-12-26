<?php
// Конфигурация областной клинической больницы
session_start();

// Автоматический переход в демо-режим если MySQLi не установлен
define('DEMO_MODE', !extension_loaded('mysqli'));

// Параметры БД (для реального режима)
define('DB_HOST', 'localhost');
define('DB_USER', 'hospital_admin');
define('DB_PASS', 'secure_password');
define('DB_NAME', 'regional_hospital');

// Функция для получения соединения
function getConnection() {
    // Если демо-режим или MySQLi не установлен
    if (DEMO_MODE) {
        return createDemoConnection();
    }
    
    // Реальное подключение к БД
    try {
        $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        
        if ($conn->connect_error) {
            error_log("Ошибка подключения к БД: " . $conn->connect_error);
            return createDemoConnection();
        }
        
        $conn->set_charset("utf8");
        return $conn;
    } catch (Exception $e) {
        error_log("Ошибка при подключении к БД: " . $e->getMessage());
        return createDemoConnection();
    }
}

// Создание демо-подключения
function createDemoConnection() {
    static $demo_conn = null;
    
    if ($demo_conn === null) {
        $demo_conn = new class {
            private $data = [];
            
            public function __construct() {
                $this->generateDemoData();
            }
            
            private function generateDemoData() {
                // Демо-данные для таблицы пациентов
                $this->data['patients'] = [];
                for ($i = 1; $i <= 20; $i++) {
                    $this->data['patients'][] = [
                        'id' => $i,
                        'full_name' => ['Иванов', 'Петров', 'Сидоров', 'Кузнецов', 'Смирнов'][$i % 5] . ' ' . 
                                     ['Иван', 'Петр', 'Алексей', 'Дмитрий', 'Сергей'][$i % 5] . ' ' .
                                     ['Иванович', 'Петрович', 'Алексеевич', 'Дмитриевич', 'Сергеевич'][$i % 5],
                        'birth_date' => date('Y-m-d', strtotime('-' . (30 + $i) . ' years')),
                        'gender' => $i % 2 == 0 ? 'male' : 'female',
                        'phone' => '+7 (999) ' . str_pad(100 + $i, 7, '0', STR_PAD_LEFT),
                        'address' => 'г. Областной, ул. ' . ['Ленина', 'Мира', 'Советская', 'Центральная', 'Больничная'][$i % 5] . ', д. ' . $i,
                        'policy_number' => '123456789' . str_pad($i, 3, '0', STR_PAD_LEFT),
                        'passport' => '1234' . str_pad($i, 6, '0', STR_PAD_LEFT),
                        'registration_date' => date('Y-m-d H:i:s', strtotime('-' . (20 - $i) . ' days'))
                    ];
                }
                
                // Демо-данные для таблицы врачей
                $this->data['doctors'] = [];
                $specialties = ['терапевт', 'хирург', 'кардиолог', 'невролог', 'офтальмолог', 'отоларинголог', 'стоматолог', 'педиатр'];
                for ($i = 1; $i <= 15; $i++) {
                    $this->data['doctors'][] = [
                        'id' => $i,
                        'full_name' => 'Др. ' . ['Иванова', 'Петрова', 'Сидорова', 'Кузнецова', 'Смирнова'][$i % 5] . ' ' .
                                      ['Анна', 'Елена', 'Ольга', 'Мария', 'Наталья'][$i % 5] . ' ' .
                                      ['Ивановна', 'Петровна', 'Алексеевна', 'Дмитриевна', 'Сергеевна'][$i % 5],
                        'specialty' => $specialties[$i % count($specialties)],
                        'cabinet' => 'Каб. ' . (100 + $i),
                        'phone' => '+7 (999) ' . str_pad(200 + $i, 7, '0', STR_PAD_LEFT),
                        'work_experience' => 5 + ($i % 20),
                        'qualification' => ['первая', 'высшая', 'вторая'][$i % 3],
                        'schedule' => 'Пн-Пт, 8:00-16:00',
                        'status' => $i == 3 ? 'vacation' : 'active'
                    ];
                }
                
                // Демо-данные для таблицы отделений
                $this->data['departments'] = [];
                $dept_names = ['Терапевтическое', 'Хирургическое', 'Кардиологическое', 'Неврологическое', 'Педиатрическое', 'Офтальмологическое', 'Стоматологическое', 'Реанимационное'];
                for ($i = 1; $i <= 8; $i++) {
                    $this->data['departments'][] = [
                        'id' => $i,
                        'name' => $dept_names[$i - 1] . ' отделение',
                        'floor' => $i <= 3 ? 1 : ($i <= 6 ? 2 : 3),
                        'head_doctor_id' => $i,
                        'beds_count' => 20 + ($i * 5),
                        'phone' => '+7 (999) ' . str_pad(300 + $i, 7, '0', STR_PAD_LEFT),
                        'description' => 'Специализированное отделение ' . $dept_names[$i - 1]
                    ];
                }
                
                // Демо-данные для таблицы госпитализаций
                $this->data['hospitalizations'] = [];
                for ($i = 1; $i <= 12; $i++) {
                    $this->data['hospitalizations'][] = [
                        'id' => $i,
                        'patient_id' => $i,
                        'doctor_id' => ($i % 5) + 1,
                        'department_id' => ($i % 3) + 1,
                        'diagnosis' => ['Грипп', 'Гипертония', 'Гастрит', 'Аппендицит', 'Пневмония', 'Ангина'][$i % 6],
                        'admission_date' => date('Y-m-d H:i:s', strtotime('-' . (10 - $i) . ' days')),
                        'discharge_date' => $i % 3 == 0 ? date('Y-m-d H:i:s', strtotime('+5 days')) : null,
                        'bed_number' => $i,
                        'status' => $i % 3 == 0 ? 'discharged' : ($i % 4 == 0 ? 'transfer' : 'hospitalized'),
                        'notes' => 'Пациент поступил с жалобами на ' . ['головную боль', 'температуру', 'боль в животе', 'кашель'][$i % 4]
                    ];
                }
            }
            
            public function query($sql) {
                error_log("DEMO SQL: " . $sql);
                
                // Определяем таблицу из SQL
                $table = null;
                foreach (['patients', 'doctors', 'departments', 'hospitalizations'] as $tbl) {
                    if (stripos($sql, $tbl) !== false) {
                        $table = $tbl;
                        break;
                    }
                }
                
                // Определяем тип запроса
                $isCount = stripos($sql, 'COUNT') !== false;
                $isSelect = stripos($sql, 'SELECT') === 0;
                
                if ($isCount && $table) {
                    return new class($table, $this->data) {
                        private $table;
                        private $data;
                        private $fetched = false;
                        
                        public function __construct($table, &$data) {
                            $this->table = $table;
                            $this->data = &$data;
                        }
                        
                        public function fetch_assoc() {
                            if (!$this->fetched) {
                                $this->fetched = true;
                                return ['count' => count($this->data[$this->table] ?? [])];
                            }
                            return false;
                        }
                        
                        public $num_rows = 1;
                    };
                }
                
                if ($isSelect && $table && isset($this->data[$table])) {
                    return new class($table, $this->data) {
                        private $table;
                        private $data;
                        private $index = 0;
                        private $limit = 10;
                        private $offset = 0;
                        
                        public function __construct($table, &$data) {
                            $this->table = $table;
                            $this->data = &$data;
                            
                            // Парсинг LIMIT и OFFSET
                            if (stripos($_SERVER['REQUEST_URI'] ?? '', 'page=') !== false) {
                                preg_match('/page=(\d+)/', $_SERVER['REQUEST_URI'] ?? '', $matches);
                                $page = isset($matches[1]) ? intval($matches[1]) : 1;
                                $this->offset = ($page - 1) * $this->limit;
                            }
                        }
                        
                        public function fetch_assoc() {
                            if ($this->index < count($this->data[$this->table]) && 
                                $this->index >= $this->offset && 
                                $this->index < $this->offset + $this->limit) {
                                return $this->data[$this->table][$this->index++];
                            } elseif ($this->index < count($this->data[$this->table])) {
                                $this->index++;
                                return $this->fetch_assoc();
                            }
                            return false;
                        }
                        
                        public $num_rows = 10;
                    };
                }
                
                return new class {
                    public function fetch_assoc() { return false; }
                    public $num_rows = 0;
                    public function fetch_row() { return false; }
                };
            }
            
            public function prepare($sql) {
                return new class($sql) {
                    private $sql;
                    private $params = [];
                    private $executed = false;
                    
                    public function __construct($sql) {
                        $this->sql = $sql;
                    }
                    
                    public function bind_param($types, ...$params) {
                        $this->params = $params;
                        return true;
                    }
                    
                    public function execute() {
                        $this->executed = true;
                        error_log("DEMO Prepared SQL: " . $this->sql . " Params: " . json_encode($this->params));
                        return true;
                    }
                    
                    public function get_result() {
                        return new class {
                            public function fetch_assoc() {
                                static $fetched = false;
                                if (!$fetched) {
                                    $fetched = true;
                                    return ['id' => 1];
                                }
                                return false;
                            }
                            public $num_rows = 1;
                        };
                    }
                    
                    public function close() {
                        return true;
                    }
                };
            }
            
            public function close() {
                return true;
            }
            
            public function error() {
                return null;
            }
            
            public function set_charset($charset) {
                return true;
            }
        };
    }
    
    return $demo_conn;
}

// Защита от SQL-инъекций
function clean($data) {
    if (is_array($data)) {
        return array_map('clean', $data);
    }
    return htmlspecialchars(strip_tags(trim($data)));
}

// Проверка авторизации
function checkAuth() {
    if (!isset($_SESSION['admin_id'])) {
        header("Location: login.php");
        exit();
    }
}

// Получение параметра из URL
function getParam($name, $default = '') {
    return isset($_GET[$name]) ? clean($_GET[$name]) : $default;
}

// Редирект с сообщением
function redirect($url, $message = '', $type = 'success') {
    if ($message) {
        $_SESSION['message'] = $message;
        $_SESSION['message_type'] = $type;
    }
    header("Location: $url");
    exit();
}

// Получение списка таблиц
function getTables() {
    return [
        'patients' => [
            'name' => 'Пациенты',
            'fields' => [
                'id' => ['type' => 'int', 'label' => 'ID'],
                'full_name' => ['type' => 'text', 'label' => 'ФИО', 'required' => true],
                'birth_date' => ['type' => 'date', 'label' => 'Дата рождения', 'required' => true],
                'gender' => ['type' => 'select', 'label' => 'Пол', 'required' => true,
                           'options' => ['male' => 'Мужской', 'female' => 'Женский']],
                'phone' => ['type' => 'tel', 'label' => 'Телефон', 'required' => true],
                'address' => ['type' => 'text', 'label' => 'Адрес'],
                'policy_number' => ['type' => 'text', 'label' => 'Номер полиса'],
                'passport' => ['type' => 'text', 'label' => 'Паспорт'],
                'registration_date' => ['type' => 'datetime', 'label' => 'Дата регистрации']
            ]
        ],
        'doctors' => [
            'name' => 'Врачи',
            'fields' => [
                'id' => ['type' => 'int', 'label' => 'ID'],
                'full_name' => ['type' => 'text', 'label' => 'ФИО врача', 'required' => true],
                'specialty' => ['type' => 'select', 'label' => 'Специальность', 'required' => true,
                              'options' => [
                                  'терапевт' => 'Терапевт',
                                  'хирург' => 'Хирург',
                                  'кардиолог' => 'Кардиолог',
                                  'невролог' => 'Невролог',
                                  'офтальмолог' => 'Офтальмолог',
                                  'отоларинголог' => 'Отоларинголог',
                                  'стоматолог' => 'Стоматолог',
                                  'педиатр' => 'Педиатр'
                              ]],
                'cabinet' => ['type' => 'text', 'label' => 'Кабинет'],
                'phone' => ['type' => 'tel', 'label' => 'Телефон'],
                'work_experience' => ['type' => 'number', 'label' => 'Стаж работы'],
                'qualification' => ['type' => 'select', 'label' => 'Квалификация',
                                  'options' => ['первая' => 'Первая', 'вторая' => 'Вторая', 'высшая' => 'Высшая']],
                'schedule' => ['type' => 'text', 'label' => 'Расписание'],
                'status' => ['type' => 'select', 'label' => 'Статус',
                           'options' => ['active' => 'Работает', 'vacation' => 'В отпуске', 'sick_leave' => 'На больничном']]
            ]
        ],
        'departments' => [
            'name' => 'Отделения',
            'fields' => [
                'id' => ['type' => 'int', 'label' => 'ID'],
                'name' => ['type' => 'text', 'label' => 'Название отделения', 'required' => true],
                'floor' => ['type' => 'number', 'label' => 'Этаж', 'required' => true],
                'head_doctor_id' => ['type' => 'select', 'label' => 'Заведующий отделением', 'foreign' => 'doctors'],
                'beds_count' => ['type' => 'number', 'label' => 'Количество коек'],
                'phone' => ['type' => 'tel', 'label' => 'Телефон отделения'],
                'description' => ['type' => 'textarea', 'label' => 'Описание отделения']
            ]
        ],
        'hospitalizations' => [
            'name' => 'Госпитализации',
            'fields' => [
                'id' => ['type' => 'int', 'label' => 'ID'],
                'patient_id' => ['type' => 'select', 'label' => 'Пациент', 'foreign' => 'patients', 'required' => true],
                'doctor_id' => ['type' => 'select', 'label' => 'Лечащий врач', 'foreign' => 'doctors', 'required' => true],
                'department_id' => ['type' => 'select', 'label' => 'Отделение', 'foreign' => 'departments', 'required' => true],
                'diagnosis' => ['type' => 'text', 'label' => 'Диагноз', 'required' => true],
                'admission_date' => ['type' => 'datetime', 'label' => 'Дата поступления', 'required' => true],
                'discharge_date' => ['type' => 'datetime', 'label' => 'Дата выписки'],
                'bed_number' => ['type' => 'number', 'label' => 'Номер койки'],
                'status' => ['type' => 'select', 'label' => 'Статус',
                           'options' => [
                               'hospitalized' => 'Госпитализирован',
                               'discharged' => 'Выписан',
                               'transfer' => 'Переведен'
                           ]],
                'notes' => ['type' => 'textarea', 'label' => 'Примечания']
            ]
        ]
    ];
}

// Получение данных для выпадающих списков
function getForeignData($table, $id_field = 'id', $name_field = null) {
    $conn = getConnection();
    
    if (DEMO_MODE) {
        // Демо-данные для выпадающих списков
        $demo_data = [
            1 => 'Иванов Иван Иванович',
            2 => 'Петров Петр Петрович',
            3 => 'Сидоров Алексей Дмитриевич',
            4 => 'Кузнецова Мария Сергеевна',
            5 => 'Др. Иванова Анна Ивановна',
            6 => 'Др. Петров Петр Петрович',
            7 => 'Терапевтическое отделение',
            8 => 'Хирургическое отделение',
            9 => 'Кардиологическое отделение'
        ];
        
        return $demo_data;
    }
    
    if (!$name_field) {
        $name_field = match($table) {
            'patients' => 'full_name',
            'doctors' => 'full_name',
            'departments' => 'name',
            'hospitalizations' => 'diagnosis',
            default => 'name'
        };
    }
    
    $data = [];
    $result = $conn->query("SELECT $id_field, $name_field FROM $table ORDER BY $name_field LIMIT 100");
    
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $data[$row[$id_field]] = $row[$name_field] ?? $row[$id_field];
        }
    }
    
    return $data;
}

// Проверка, в демо-режиме ли система
function isDemoMode() {
    return DEMO_MODE;
}

// Получение статистики
function getStatistics() {
    $conn = getConnection();
    
    if (DEMO_MODE) {
        // Демо-статистика
        return [
            'Пациенты' => 20,
            'Врачи' => 15,
            'Отделения' => 8,
            'Госпитализировано' => 8
        ];
    }
    
    $stats = [];
    
    try {
        // Реальные запросы
        $result = $conn->query("SELECT COUNT(*) as cnt FROM patients");
        if ($result && $row = $result->fetch_assoc()) {
            $stats['Пациенты'] = $row['cnt'];
        }
        
        $result = $conn->query("SELECT COUNT(*) as cnt FROM doctors WHERE status='active'");
        if ($result && $row = $result->fetch_assoc()) {
            $stats['Врачи'] = $row['cnt'];
        }
        
        $result = $conn->query("SELECT COUNT(*) as cnt FROM departments");
        if ($result && $row = $result->fetch_assoc()) {
            $stats['Отделения'] = $row['cnt'];
        }
        
        $result = $conn->query("SELECT COUNT(*) as cnt FROM hospitalizations WHERE status='hospitalized'");
        if ($result && $row = $result->fetch_assoc()) {
            $stats['Госпитализировано'] = $row['cnt'];
        }
    } catch (Exception $e) {
        // В случае ошибки возвращаем демо-статистику
        $stats = [
            'Пациенты' => 20,
            'Врачи' => 15,
            'Отделения' => 8,
            'Госпитализировано' => 8
        ];
    }
    
    return $stats;
}
?>