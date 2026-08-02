<?php

class prak100
{
    public $dbs;

    public function __construct($user, $pass, $host, $db)
    {
        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ];

        $dsn = "mysql:host={$host};dbname={$db};charset=utf8mb4";

        try {
            $this->dbs = new PDO($dsn, $user, $pass, $options);
            $GLOBALS['info'] = 'Связь установлена';
        } catch (PDOException $e) {
            $GLOBALS['info'] = 'Связь с базой данных не установлена';
            throw $e;
        }
    }

    public function replaceParam($param, $type)
    {
        switch ($type) {
            case 'atr':
                return trim((string)$param);
            case 'search':
                return '%' . mb_strtolower(trim((string)$param), 'UTF-8') . '%';
            case 'md5':
                
                
                return md5(trim((string)$param));
            default:
                return $param;
        }
    }

    private function assertIdentifier(string $identifier): void
    {
        if (!preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $identifier)) {
            throw new InvalidArgumentException('Недопустимое имя таблицы или поля.');
        }
    }

    public function actionTable($action, $param, $table)
    {
        if (!is_array($param)) {
            return false;
        }

        $this->assertIdentifier((string)$table);
        foreach (array_keys($param) as $key) {
            $this->assertIdentifier((string)$key);
        }

        if ($action === 'edit') {
            if (!isset($param['id'])) {
                return false;
            }

            $id = (int)$param['id'];
            unset($param['id']);
            if (!$param || $id <= 0) {
                return false;
            }

            $sets = [];
            $values = ['id' => $id];
            foreach ($param as $key => $value) {
                if (in_array($key, ['password', 'pasw', 'pass', 'pas', 'passw'], true)) {
                    if ($value === '' || $value === null) {
                        continue;
                    }
                    $value = password_hash((string)$value, PASSWORD_DEFAULT);
                    $key = 'password';
                }
                $sets[] = "`{$key}` = :{$key}";
                $values[$key] = $value;
            }

            if (!$sets) {
                return false;
            }

            $sql = "UPDATE `{$table}` SET " . implode(', ', $sets) . ' WHERE id = :id';
            return $this->dbs->prepare($sql)->execute($values);
        }

        if ($action === 'del') {
            $id = (int)$param;
            if ($id <= 0) {
                return false;
            }
            return $this->dbs->prepare("DELETE FROM `{$table}` WHERE id = :id")
                ->execute(['id' => $id]);
        }

        if ($action === 'add') {
            if (!$param) {
                return false;
            }

            $columns = [];
            $placeholders = [];
            $values = [];

            foreach ($param as $key => $value) {
                if (in_array($key, ['password', 'pasw', 'pass', 'pas', 'passw'], true)) {
                    $key = 'password';
                    $value = password_hash((string)$value, PASSWORD_DEFAULT);
                }
                $columns[] = "`{$key}`";
                $placeholders[] = ":{$key}";
                $values[$key] = $value;
            }

            $sql = "INSERT INTO `{$table}` (" . implode(', ', $columns) . ') VALUES (' . implode(', ', $placeholders) . ')';
            return $this->dbs->prepare($sql)->execute($values);
        }

        return false;
    }

    public function translit($str)
    {
        $converter = [
            'а'=>'a','б'=>'b','в'=>'v','г'=>'g','д'=>'d','е'=>'e','ё'=>'e','ж'=>'zh','з'=>'z','и'=>'i','й'=>'y','к'=>'k','л'=>'l','м'=>'m','н'=>'n','о'=>'o','п'=>'p','р'=>'r','с'=>'s','т'=>'t','у'=>'u','ф'=>'f','х'=>'h','ц'=>'c','ч'=>'ch','ш'=>'sh','щ'=>'sch','ь'=>'','ы'=>'y','ъ'=>'','э'=>'e','ю'=>'yu','я'=>'ya',
            'А'=>'A','Б'=>'B','В'=>'V','Г'=>'G','Д'=>'D','Е'=>'E','Ё'=>'E','Ж'=>'Zh','З'=>'Z','И'=>'I','Й'=>'Y','К'=>'K','Л'=>'L','М'=>'M','Н'=>'N','О'=>'O','П'=>'P','Р'=>'R','С'=>'S','Т'=>'T','У'=>'U','Ф'=>'F','Х'=>'H','Ц'=>'C','Ч'=>'Ch','Ш'=>'Sh','Щ'=>'Sch','Ь'=>'','Ы'=>'Y','Ъ'=>'','Э'=>'E','Ю'=>'Yu','Я'=>'Ya'
        ];
        return strtr($str, $converter);
    }

    public function uploading($input = 'files', $path = '/images/')
    {
        $result = [];
        $uploadDir = __DIR__ . $path;
        $allowed = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
        ];
        $maxSize = 5 * 1024 * 1024;

        $this->lastUploadError = null;

        if (!isset($_FILES[$input])) {
            $this->lastUploadError = 'Файл не был выбран.';
            $GLOBALS['upload_error'] = $this->lastUploadError;
            return [];
        }

        if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true) && !is_dir($uploadDir)) {
            $this->lastUploadError = 'Не удалось создать директорию для изображений.';
            $GLOBALS['upload_error'] = $this->lastUploadError;
            return [];
        }

        $files = $_FILES[$input];
        if (!is_array($files['name'])) {
            $files = [
                'name' => [$files['name']],
                'type' => [$files['type']],
                'tmp_name' => [$files['tmp_name']],
                'error' => [$files['error']],
                'size' => [$files['size']],
            ];
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);

        foreach ($files['tmp_name'] as $index => $tmpName) {
            $error = (int)($files['error'][$index] ?? UPLOAD_ERR_NO_FILE);
            $size = (int)($files['size'][$index] ?? 0);

            if ($error !== UPLOAD_ERR_OK) {
                $this->lastUploadError = 'Ошибка загрузки файла №' . ($index + 1) . '.';
                continue;
            }
            if ($size <= 0 || $size > $maxSize) {
                $this->lastUploadError = 'Изображение должно быть не больше 5 МБ.';
                continue;
            }
            if (!is_uploaded_file($tmpName)) {
                $this->lastUploadError = 'Недопустимый загруженный файл.';
                continue;
            }

            $mime = $finfo->file($tmpName);
            if (!isset($allowed[$mime])) {
                $this->lastUploadError = 'Разрешены только JPG, PNG и WebP.';
                continue;
            }

            
            if (@getimagesize($tmpName) === false) {
                $this->lastUploadError = 'Файл не является корректным изображением.';
                continue;
            }

            $extension = $allowed[$mime];
            $filename = bin2hex(random_bytes(16)) . '.' . $extension;
            $target = $uploadDir . DIRECTORY_SEPARATOR . $filename;

            if (!move_uploaded_file($tmpName, $target)) {
                $this->lastUploadError = 'Не удалось сохранить изображение.';
                continue;
            }

            $result[] = 'classes/images/' . $filename;
        }

        if (!$result && !$this->lastUploadError) {
            $this->lastUploadError = 'Не удалось загрузить изображение.';
        }
        $GLOBALS['upload_error'] = $this->lastUploadError;

        return $result;
    }

    public function message($text)
    {
        $monthList = [1=>'января',2=>'февраля',3=>'марта',4=>'апреля',5=>'мая',6=>'июня',7=>'июля',8=>'августа',9=>'сентября',10=>'октября',11=>'ноября',12=>'декабря'];
        $safeText = htmlspecialchars((string)$text, ENT_QUOTES, 'UTF-8');
        $date = date('d') . ' ' . $monthList[(int)date('n')] . ' ' . date('Y') . ' ' . date('H:i:s');
        return '<div class="toast show" role="alert" aria-live="assertive" aria-atomic="true">'
            . '<div class="toast-header bg-primary text-white">'
            . '<strong class="me-auto">&nbsp;Сообщение</strong>'
            . '<small>' . htmlspecialchars($date, ENT_QUOTES, 'UTF-8') . '</small>'
            . '<button type="button" class="btn-close" data-bs-dismiss="toast" aria-label="Закрыть"></button>'
            . '</div><div class="toast-body">'   . $safeText . '</div></div>';
    }

    public $lastUploadError = null;
}
