<?php
declare(strict_types=1);
namespace App\Service;

use GalacticShrine\Ender\Storage\JsonStore;
use GalacticShrine\Ender\Storage\SqliteStore;
use GalacticShrine\Ender\StorageMigration\DocumentMigrator;
use PDO;
use stdClass;
use RuntimeException;

final readonly class Demonstration
{
    public function __construct(private string $ProjectDirectory) {}
    public function Run(): string
    {
        ob_start();
        try {
            
            // Isolated demonstration data only; no application storage is modified.
            $Directory = sys_get_temp_dir() . '/ender-migration-demo-' . bin2hex(random_bytes(8));
            mkdir($Directory, 0700);
            try {
                $Source = new JsonStore($Directory);
                $Target = new SqliteStore(new PDO('sqlite::memory:'));
                $Target->InitializeSchema();
                $Source->Save('app.settings', 0, ['locale' => 'fr', 'ratio' => 1.0, 'plugins' => ['theme']]);
                $Migration = new DocumentMigrator($Source, $Target);
                $Preview = $Migration->Preview('app.settings');
                echo json_encode(['preview' => $Preview], JSON_THROW_ON_ERROR), "\n";
                $Receipt = $Migration->Copy('app.settings', $Preview->SourceRevision);
                if (!$Migration->Verify($Receipt)) { throw new RuntimeException('Copied snapshot could not be verified.'); }
                echo "JSON -> SQLite: verified; source preserved; target revision {$Receipt->TargetRevision}.\n";
            } finally {
                foreach (glob($Directory . '/*') ?: [] as $File) { unlink($File); }
                rmdir($Directory);
            }
            
            return (string) ob_get_contents();
        } finally { ob_end_clean(); }
    }
}
