<?php

namespace App\Controller\Admin\Backup;

use App\Service\Backup\DatabaseBackups;
use App\Service\Security\StorageEncryption;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminRoute;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * The backups of the database (app:backup-database). The download sends the backup
 * decrypted: a .sql.gz file to import with "gunzip < file | mariadb ...".
 */
#[IsGranted('ROLE_ADMIN')]
#[AdminRoute('/backups', name: 'backups')]
final class DatabaseBackupController extends AbstractController
{
    public function __construct(
        private readonly DatabaseBackups $backups,
        private readonly StorageEncryption $encryption,
    ) {
    }

    #[AdminRoute('/', name: 'index')]
    public function index(): Response
    {
        $backups = $this->backups->list();

        return $this->render('admin/backup/index.html.twig', [
            'backups' => $backups,
            'total_size' => array_sum(array_column($backups, 'size')),
            'encryption_enabled' => $this->encryption->isEnabled(),
            'retention_days' => DatabaseBackups::RETENTION_DAYS,
        ]);
    }

    #[AdminRoute('/{filename}', name: 'download', options: ['requirements' => ['filename' => '[A-Za-z0-9_.+-]+\.sql(\.gz)?'], 'methods' => ['GET']])]
    public function download(string $filename): BinaryFileResponse
    {
        $download = $this->backups->prepareDownload($filename) ?? throw $this->createNotFoundException();

        $response = new BinaryFileResponse($download['path']);
        $response->setContentDisposition(ResponseHeaderBag::DISPOSITION_ATTACHMENT, $filename);
        $response->headers->set('Cache-Control', 'private, no-store');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        // The decrypted copy must not stay on the disk.
        $response->deleteFileAfterSend($download['temporary']);

        return $response;
    }
}
