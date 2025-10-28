<?php

namespace App\Command;

use App\Service\ProductImporterService;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Contracts\Cache\CacheInterface;

/**
 * Importa productos desde el JSON de Amazon a MongoDB
 */
class ImportProductsCommand extends Command
{
    protected static $defaultName = 'app:import-products';

    private $productImporter;
    private $cache;
    private $projectDir;

    public function __construct(
        ProductImporterService $productImporter,
        CacheInterface $cache,
        string $projectDir
    ) {
        parent::__construct();
        $this->productImporter = $productImporter;
        $this->cache = $cache;
        $this->projectDir = $projectDir;
    }

    protected function configure(): void
    {
        $this
            ->setDescription('Importar productos desde JSON')
            ->addArgument(
                'json-file',
                InputArgument::OPTIONAL,
                'Ruta al archivo JSON',
                'amazon.json'
            )
            ->addOption(
                'clear',
                'c',
                InputOption::VALUE_NONE,
                'Borrar productos existentes antes de importar'
            );
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        // Obtener la ruta del archivo JSON
        $jsonFile = $input->getArgument('json-file');
        $jsonFilePath = $this->projectDir . '/' . $jsonFile;

        // Comprobar si el archivo existe
        if (!file_exists($jsonFilePath)) {
            $io->error("Archivo JSON no encontrado: {$jsonFilePath}");
            return 1; // ERROR
        }

        $clearExisting = $input->getOption('clear');

        $io->title('Importador de productos de Amazon');
        $io->section('Configuración');
        $io->listing([
            "Archivo JSON: {$jsonFile}",
            "Borrar existentes: " . ($clearExisting ? 'Sí' : 'No'),
        ]);

        if ($clearExisting) {
            $io->warning('Todos los productos existentes serán eliminados!');
            if (!$io->confirm('¿Estás seguro de que quieres continuar?', false)) {
                $io->note('Continuar con la importación');
                return 0; // ÉXITO
            } else {
                $io->warning('Importación cancelada');
                return 0; // ÉXITO
            }
        }

        // Iniciar la importación
        $io->section('Importando productos...');
        $io->progressStart();

        try {
            $stats = $this->productImporter->importFromJson($jsonFilePath, $clearExisting);

            $io->progressFinish();
            $io->newLine(2);

            // Mostrar los resultados
            $io->section('Resultados de la importación');
            $io->table(
                ['Métrica', 'Cantidad'],
                [
                    ['Total de productos', $stats['total']],
                    ['Importados correctamente', $stats['success']],
                    ['Fallidos', $stats['failed']],
                ]
            );

            // Limpiar la caché
            $this->cache->delete('products_list');
            $io->success('Cache de productos limpiada');

            if ($stats['failed'] === 0) {
                $io->success('Todos los productos importados correctamente!');
                return 0; // ÉXITO
            } else {
                $io->warning("Importación completada con {$stats['failed']} errores. Revisa los logs para más detalles.");
                return 0; // ÉXITO
            }
        } catch (\Exception $e) {
            $io->error('Importación fallida: ' . $e->getMessage());
            return 1; // FALLO
        }
    }
}
