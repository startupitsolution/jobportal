<?php

require __DIR__ . '/../vendor/autoload.php';

use Illuminate\Support\Str;

$pdo = new PDO('mysql:host=127.0.0.1;port=3306;dbname=jobportal', 'root', '');

$modelsDir = __DIR__ . '/../app/Models';
$updated = 0;

foreach (glob($modelsDir . '/*.php') as $file) {
    $class = basename($file, '.php');
    if ($class === 'User') continue; // hand-written

    $table = Str::snake(Str::pluralStudly($class));
    $exists = $pdo->query("SHOW TABLES LIKE " . $pdo->quote($table))->fetchColumn();
    if (!$exists) {
        echo "SKIP $class (table '$table' not found)\n";
        continue;
    }

    $cols = $pdo->query("SHOW FULL COLUMNS FROM `$table`")->fetchAll(PDO::FETCH_ASSOC);
    $fillable = [];
    $casts = [];
    $hasSoftDelete = false;

    foreach ($cols as $c) {
        $name = $c['Field'];
        $type = strtolower($c['Type']);
        if ($name === 'id' || in_array($name, ['created_at', 'updated_at'])) continue;
        if ($name === 'deleted_at') { $hasSoftDelete = true; continue; }
        $fillable[] = $name;
        if (str_starts_with($type, 'json')) {
            $casts[$name] = 'array';
        } elseif (str_starts_with($type, 'decimal')) {
            preg_match('/\((\d+),(\d+)\)/', $type, $m);
            $casts[$name] = 'decimal:' . ($m[2] ?? 2);
        } elseif ($type === 'tinyint(1)') {
            $casts[$name] = 'boolean';
        } elseif (str_starts_with($type, 'date') || str_starts_with($type, 'timestamp')) {
            $casts[$name] = str_starts_with($type, 'datetime') || str_starts_with($type, 'timestamp') ? 'datetime' : 'date';
        }
    }

    $uses = ["Illuminate\\Database\\Eloquent\\Factories\\HasFactory", "Illuminate\\Database\\Eloquent\\Model"];
    if ($hasSoftDelete) $uses[] = "Illuminate\\Database\\Eloquent\\SoftDeletes";
    sort($uses);
    $useBlock = implode("\n", array_map(fn($u) => "use $u;", $uses));

    $traits = "HasFactory" . ($hasSoftDelete ? ", SoftDeletes" : "");
    $fillableStr = implode(", ", array_map(fn($f) => "'$f'", $fillable));
    $castsStr = '';
    if ($casts) {
        $lines = array_map(fn($k, $v) => "            '$k' => '$v',", array_keys($casts), $casts);
        $castsStr = "\n    protected function casts(): array\n    {\n        return [\n" . implode("\n", $lines) . "\n        ];\n    }\n";
    }

    $content = <<<PHP
<?php

namespace App\\Models;

$useBlock

class $class extends Model
{
    use $traits;

    protected \$table = '$table';

    protected \$fillable = [
        $fillableStr,
    ];
$castsStr}
PHP;

    file_put_contents($file, $content);
    $updated++;
}

echo "Updated $updated models\n";
