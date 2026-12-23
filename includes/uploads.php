<?php

const IMAGE_MAX_BYTES = 5 * 1024 * 1024;

// Kthen vlerat si "2M" ose "40M" nga php.ini në bajt.
function ini_bytes(string $value): int
{
    $value = trim($value);
    $number = (int) $value;
    $unit = strtolower(substr($value, -1));
    $powers = ['k' => 1, 'm' => 2, 'g' => 3];

    return isset($powers[$unit]) ? $number * 1024 ** $powers[$unit] : $number;
}

function image_dir(): string
{
    return APP_ROOT . '/uploads/restaurants';
}

function is_image_name($name): bool
{
    return is_string($name) && preg_match('/^[a-z0-9-]{1,64}\.(jpg|png)$/D', $name) === 1;
}

function image_url(?string $name): string
{
    if (!is_image_name($name)) {
        return '';
    }
    if (is_hosted() && !is_file(image_dir() . '/' . $name)) {
        return url('image.php?f=' . rawurlencode($name));
    }

    return url('uploads/restaurants/' . $name);
}

// Kthen skedarin e zgjedhur te fusha, ose null kur nuk u zgjodh asnjë.
function uploaded_file(string $field): ?array
{
    $file = $_FILES[$field] ?? null;
    if (!is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    return $file;
}

// Ruan foton (vetëm JPG/PNG deri në 5 MB) me emër të rastësishëm.
// Lloji kontrollohet nga përmbajtja e skedarit, jo nga emri që dërgon shfletuesi.
function save_image(array $file, ?string &$error): ?string
{
    $code = $file['error'] ?? null;
    $tmp = $file['tmp_name'] ?? null;
    $size = $file['size'] ?? null;

    if (!is_int($code) || !is_string($tmp) || !is_int($size)) {
        $error = 'Ngarko vetëm një foto.';
        return null;
    }
    if ($code === UPLOAD_ERR_INI_SIZE && ini_bytes((string) ini_get('upload_max_filesize')) < IMAGE_MAX_BYTES) {
        $error = 'Fotoja kalon kufirin e serverit (' . ini_get('upload_max_filesize') . '). '
            . 'Vendos upload_max_filesize = 6M te php.ini dhe rinis Apache-n, ose zgjidh një foto më të vogël.';
        return null;
    }
    if ($code === UPLOAD_ERR_INI_SIZE || $code === UPLOAD_ERR_FORM_SIZE || $size > IMAGE_MAX_BYTES) {
        $error = 'Fotoja mund të jetë më së shumti 5 MB.';
        return null;
    }
    if ($code !== UPLOAD_ERR_OK || !is_uploaded_file($tmp)) {
        $error = 'Fotoja nuk u ngarkua. Provo përsëri.';
        return null;
    }

    $types = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png'];
    $info = @getimagesize($tmp);
    if ($info === false || !isset($types[$info[2]])) {
        $error = 'Fotoja duhet të jetë JPG ose PNG.';
        return null;
    }

    $name = bin2hex(random_bytes(16)) . '.' . $types[$info[2]];

    if (is_hosted()) {
        $statement = db()->prepare('INSERT INTO images (name, data) VALUES (?, ?)');
        $statement->bindValue(1, $name);
        $statement->bindValue(2, (string) file_get_contents($tmp), PDO::PARAM_LOB);
        $statement->execute();

        return $name;
    }

    $dir = image_dir();
    if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
        error_log('Dosja e fotove nuk u krijua: ' . $dir);
        $error = 'Fotoja nuk u ruajt. Kontrollo që dosja uploads/restaurants të lejojë shkrimin.';
        return null;
    }

    if (!move_uploaded_file($tmp, $dir . '/' . $name)) {
        error_log('Fotoja nuk u zhvendos te: ' . $dir);
        $error = 'Fotoja nuk u ruajt. Kontrollo që dosja uploads/restaurants të lejojë shkrimin.';
        return null;
    }

    return $name;
}

function delete_image(?string $name): void
{
    if (is_image_name($name)) {
        if (is_hosted()) {
            db_run('DELETE FROM images WHERE name = ?', [$name]);
            return;
        }
        $path = image_dir() . '/' . $name;
        if (is_file($path)) {
            unlink($path);
        }
    }
}
